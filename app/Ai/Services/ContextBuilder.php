<?php

declare(strict_types=1);

namespace App\Ai\Services;

use App\Ai\DTOs\ArticleContext;
use App\Ai\DTOs\ArticleRequest;
use App\Ai\DTOs\EditorialContext;
use App\Ai\DTOs\LawyerProfile;
use App\Ai\DTOs\ResearchScope;
use App\Ai\Enums\CertificationType;
use App\Ai\Exceptions\InvalidArticleContextException;
use App\Ai\Exceptions\TopicOutOfScopeException;
use App\Ai\Exceptions\UnknownReferentialCodeException;
use App\Models\Firm;
use App\Models\Lawyer;
use Carbon\CarbonImmutable;

/**
 * Service déterministe, sans appel LLM. Les certifications, activités dominantes et domaines confirmés
 * sont lus en base, jamais acceptés depuis la requête. N'étend jamais les compétences de l'avocat.
 */
final class ContextBuilder
{
    public function __construct(
        private readonly LegalDomainResolver $domains,
        private readonly LegalSourceResolver $sources,
    ) {}

    /**
     * @throws InvalidArticleContextException Donnée invalide (le workflow passe à `failed`).
     * @throws UnknownReferentialCodeException Identifiant inconnu.
     * @throws TopicOutOfScopeException Domaine principal non confirmé (le workflow attend une décision humaine).
     */
    public function build(ArticleRequest $request): ArticleContext
    {
        $referenceDate = ($request->legalReferenceDate ?? CarbonImmutable::today())->startOfDay();

        $this->assertSupportedScope($request);

        $lawyer = $this->lawyerOfFirm($request->firmId, $request->lawyerId);

        $topic = $this->topic($request->topicCode);

        $primary = $request->primaryDomainCode;
        $related = $this->domains->relatedTo($primary, $request->relatedDomainCodes);

        if ($topic['domain'] !== $primary && ! in_array($topic['domain'], $related, true)) {
            throw new InvalidArticleContextException(
                'topic_domain_mismatch',
                "Le sujet {$request->topicCode} relève de {$topic['domain']}, sans lien avec le domaine principal {$primary}."
            );
        }

        $profile = $this->lawyerProfile($lawyer, $referenceDate);

        if (! in_array($primary, $profile->confirmedDomains, true)) {
            throw new TopicOutOfScopeException($primary);
        }

        $allowedSources = $this->sources->allowedFor([$primary, ...$related], $request->jurisdiction, $request->language);

        if ($allowedSources === []) {
            throw new InvalidArticleContextException('no_allowed_sources', 'Aucune source juridique autorisée pour ce périmètre.');
        }

        return new ArticleContext(
            jurisdiction: $request->jurisdiction,
            language: $request->language,
            legalReferenceDate: $referenceDate,
            topicCode: $request->topicCode,
            topic: $topic['name'],
            mandatoryQuestions: $topic['mandatory_questions'],
            lawyer: $profile,
            researchScope: new ResearchScope(
                primaryDomain: $primary,
                relatedDomains: $related,
                allowedSources: $allowedSources,
                allowCrossDomainResearch: $related !== [],
            ),
            editorialContext: new EditorialContext(
                audience: $request->audience,
                requestedSearchIntent: $request->requestedSearchIntent,
                geographicTarget: $request->geographicTarget,
                tone: 'professional_accessible',
                editorialConstraints: $request->editorialConstraints,
                lawyerInput: $request->lawyerInput,
            ),
            referentialVersions: config('referentials.versions', []),
        );
    }

    private function assertSupportedScope(ArticleRequest $request): void
    {
        if (! in_array($request->jurisdiction, config('referentials.supported_jurisdictions', []), true)) {
            throw new InvalidArticleContextException('unsupported_jurisdiction', "Juridiction non prise en charge : {$request->jurisdiction}.");
        }

        if (! in_array($request->language, config('referentials.supported_languages', []), true)) {
            throw new InvalidArticleContextException('unsupported_language', "Langue non prise en charge : {$request->language}.");
        }
    }

    private function lawyerOfFirm(int $firmId, int $lawyerId): Lawyer
    {
        $firm = Firm::query()->find($firmId);
        $lawyer = Lawyer::query()->find($lawyerId);

        if ($firm === null || $lawyer === null) {
            throw new InvalidArticleContextException('unknown_firm_or_lawyer', 'Cabinet ou avocat introuvable.');
        }

        if (! $firm->lawyers()->whereKey($lawyer->getKey())->exists()) {
            throw new InvalidArticleContextException('lawyer_not_in_firm', 'L’avocat n’appartient pas à ce cabinet.');
        }

        return $lawyer;
    }

    /**
     * @return array{name: string, domain: string, mandatory_questions: list<string>}
     */
    private function topic(string $code): array
    {
        /** @var array<string, array{name: string, domain: string, mandatory_questions?: list<string>}> $topics */
        $topics = config('legal_topics', []);

        if (! array_key_exists($code, $topics)) {
            throw new UnknownReferentialCodeException('legal_topics', $code);
        }

        $this->domains->assertKnown($topics[$code]['domain']);

        return [
            'name' => $topics[$code]['name'],
            'domain' => $topics[$code]['domain'],
            'mandatory_questions' => $topics[$code]['mandatory_questions'] ?? [],
        ];
    }

    private function lawyerProfile(Lawyer $lawyer, CarbonImmutable $referenceDate): LawyerProfile
    {
        $specialisations = [];
        $qualifications = [];

        foreach ($lawyer->certifications()->get() as $certification) {
            if ($certification->type === CertificationType::Specialisation) {
                $this->assertKnown('specialisations', $certification->code);
            } else {
                $this->assertQualification($certification->code, $certification->specialisation_code);
            }

            // Une certification expirée ou invalidée est traitée comme absente.
            if (! $certification->isValidAt($referenceDate)) {
                continue;
            }

            if ($certification->type === CertificationType::Specialisation) {
                $specialisations[] = $certification->code;
            } else {
                $qualifications[] = $certification->code;
            }
        }

        $activities = $this->codes($lawyer->dominantActivities()->pluck('code')->all());

        foreach ($activities as $code) {
            $this->assertKnown('dominant_activities', $code);
        }

        $maxActivities = config('professional_rules.rules.RIN-10-2-MAX-ACTIVITIES');

        if (($maxActivities['enabled'] ?? false) && count($activities) > $maxActivities['max']) {
            throw new InvalidArticleContextException(
                'too_many_dominant_activities',
                'Plus de '.$maxActivities['max'].' activités dominantes déclarées (RIN, art. 10.2).'
            );
        }

        $confirmed = $this->codes($lawyer->confirmedDomains()->pluck('code')->all());

        foreach ($confirmed as $code) {
            $this->domains->assertKnown($code);
        }

        return new LawyerProfile(
            specialisations: $this->sorted($specialisations),
            qualifications: $this->sorted($qualifications),
            dominantActivities: $this->sorted($activities),
            confirmedDomains: $this->sorted($confirmed),
        );
    }

    /**
     * Une qualification s'obtient dans une spécialisation : le couple doit exister au référentiel.
     * Détenir une spécialisation ne confère jamais ses qualifications.
     */
    private function assertQualification(string $qualification, ?string $specialisation): void
    {
        $this->assertKnown('qualifications', $qualification);

        if ($specialisation === null) {
            throw new InvalidArticleContextException('incompatible_qualification', "La qualification {$qualification} n’indique pas sa spécialisation.");
        }

        $this->assertKnown('specialisations', $specialisation);

        /** @var list<string> $allowed */
        $allowed = config("specialisations.{$specialisation}.qualifications", []);

        if (! in_array($qualification, $allowed, true)) {
            throw new InvalidArticleContextException('incompatible_qualification', "La qualification {$qualification} ne relève pas de la spécialisation {$specialisation}.");
        }
    }

    private function assertKnown(string $referential, string $code): void
    {
        if (! array_key_exists($code, config($referential, []))) {
            throw new UnknownReferentialCodeException($referential, $code);
        }
    }

    /**
     * @param  array<int, mixed>  $codes
     * @return list<string>
     */
    private function codes(array $codes): array
    {
        return array_values(array_unique(array_map(strval(...), $codes)));
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function sorted(array $codes): array
    {
        $codes = array_values(array_unique($codes));
        sort($codes);

        return $codes;
    }
}
