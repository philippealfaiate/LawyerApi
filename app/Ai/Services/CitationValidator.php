<?php

declare(strict_types=1);

namespace App\Ai\Services;

use App\Ai\DTOs\ArticleDraft;
use App\Ai\DTOs\BriefFinding;
use App\Ai\DTOs\LegalClaim;
use App\Ai\DTOs\ValidationIssue;
use App\Ai\DTOs\ValidationReport;
use App\Ai\Enums\IssueSeverity;
use App\Ai\Support\TextNormalizer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Contrôles déterministes sur les repères, les constats et les références citées.
 * Il ne prétend pas vérifier qu'une source soutient sémantiquement une affirmation :
 * ce contrôle revient à la revue et à l'avocat.
 */
final class CitationValidator
{
    /** Champs qui ne portent jamais de repère [[CLAIMxxx]]. */
    private const NON_BODY_FIELDS = ['title', 'slug', 'meta_title', 'meta_description', 'heading', 'faq_question'];

    private const MONTHS = [
        'janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
        'juillet' => 7, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12,
    ];

    private const NUMBER_WORDS = 'un|une|deux|trois|quatre|cinq|six|sept|huit|neuf|dix|onze|douze|quinze|vingt|trente|quarante|soixante|cent';

    public function __construct(private readonly LegalReferenceExtractor $references) {}

    /**
     * @param  list<BriefFinding>  $findings  Constats du brief : seul dossier dont l'article peut se prévaloir.
     */
    public function validate(ArticleDraft $draft, array $findings, CarbonInterface $referenceDate): ValidationReport
    {
        $issues = [
            ...$this->checkClaims($draft, $findings),
            ...$this->checkText($draft, $this->dossierReferences($findings), $referenceDate),
        ];

        return new ValidationReport($issues);
    }

    /**
     * @param  list<BriefFinding>  $findings
     * @return list<ValidationIssue>
     */
    private function checkClaims(ArticleDraft $draft, array $findings): array
    {
        $issues = [];
        $findingsById = [];

        foreach ($findings as $finding) {
            $findingsById[$finding->id] = $finding;
        }

        $locations = ['INTRO', 'CONCLUSION'];

        foreach ([...$draft->sections, ...$draft->faq] as $part) {
            $locations[] = $part->id;
        }

        $claims = [];

        foreach ($draft->legalClaims as $claim) {
            if (isset($claims[$claim->id])) {
                $issues[] = $this->major('duplicate_claim_id', $claim->locationId, "Identifiant d’affirmation en double : {$claim->id}.", $claim);

                continue;
            }

            $claims[$claim->id] = $claim;

            if (! in_array($claim->locationId, $locations, true)) {
                $issues[] = $this->major('claim_unknown_location', $claim->locationId, "L’affirmation {$claim->id} désigne un emplacement inexistant.", $claim);
            }

            if ($claim->findingIds === []) {
                $issues[] = $this->major('claim_without_finding', $claim->locationId, "L’affirmation {$claim->id} ne renvoie à aucun constat.", $claim);
            }

            foreach ($claim->findingIds as $findingId) {
                if (! isset($findingsById[$findingId])) {
                    $issues[] = $this->major('unknown_finding', $claim->locationId, "L’affirmation {$claim->id} cite un constat absent du brief : {$findingId}.", $claim);
                } elseif ($findingsById[$findingId]->sources === []) {
                    $issues[] = $this->major('finding_without_source', $claim->locationId, "Le constat {$findingId} n’a aucune source dans le dossier.", $claim);
                }
            }
        }

        $marked = [];

        foreach ($draft->textFields() as $field) {
            preg_match_all('/\[\[([A-Z0-9_]+)\]\]/', $field['text'], $matches);

            foreach ($matches[1] as $claimId) {
                $marked[$claimId] = true;

                if (in_array($field['field'], self::NON_BODY_FIELDS, true)) {
                    $issues[] = $this->major('marker_in_non_body_field', $field['location'], "Repère {$claimId} dans un champ qui n’en porte pas ({$field['field']}).");
                } elseif (! isset($claims[$claimId])) {
                    $issues[] = $this->major('orphan_marker', $field['location'], "Le repère {$claimId} ne correspond à aucune affirmation déclarée.");
                } elseif ($claims[$claimId]->locationId !== $field['location']) {
                    $issues[] = $this->major('claim_location_mismatch', $field['location'], "Le repère {$claimId} figure ailleurs que dans l’emplacement déclaré ({$claims[$claimId]->locationId}).", $claims[$claimId]);
                }
            }
        }

        foreach ($claims as $claim) {
            if (! isset($marked[$claim->id])) {
                $issues[] = $this->major('claim_without_marker', $claim->locationId, "L’affirmation {$claim->id} n’a aucun repère dans le texte.", $claim);
            }
        }

        return $issues;
    }

    /**
     * Références présentes dans le dossier : celles des constats et des extraits de leurs sources.
     *
     * @param  list<BriefFinding>  $findings
     * @return list<string>
     */
    private function dossierReferences(array $findings): array
    {
        $texts = [];

        foreach ($findings as $finding) {
            $texts = [...$texts, $finding->statement, ...$finding->conditions, ...$finding->exceptions];

            foreach ($finding->sources as $source) {
                $texts = [...$texts, $source->reference, $source->title, $source->quote];
            }
        }

        return $this->references->extract(implode("\n", $texts));
    }

    /**
     * @param  list<string>  $dossier
     * @return list<ValidationIssue>
     */
    private function checkText(ArticleDraft $draft, array $dossier, CarbonInterface $referenceDate): array
    {
        $issues = [];
        $reference = CarbonImmutable::instance($referenceDate)->startOfDay();

        foreach ($draft->textFields() as $field) {
            foreach (TextNormalizer::sentences($field['text']) as $sentence) {
                $text = $sentence['text'];
                $excerpt = mb_strimwidth($text, 0, 160, '…');
                $location = $field['location'];

                foreach ($this->references->extract($text) as $found) {
                    if (! in_array($found, $dossier, true)) {
                        $issues[] = new ValidationIssue('reference_not_in_dossier', IssueSeverity::Major, $location, "Référence absente du dossier : {$found}.", $excerpt);
                    } elseif (! $sentence['covered']) {
                        $issues[] = new ValidationIssue('reference_without_claim', IssueSeverity::Warning, $location, "Référence {$found} dans une phrase sans repère d’affirmation.", $excerpt);
                    }
                }

                foreach ($this->datesAfter($text, $reference) as $date) {
                    $issues[] = new ValidationIssue('date_after_reference', IssueSeverity::Major, $location, "Date postérieure à la date de référence juridique ({$reference->toDateString()}) : {$date}.", $excerpt);
                }

                if (! $sentence['covered']) {
                    foreach ($this->unmarkedFigures($text) as $code => $message) {
                        $issues[] = new ValidationIssue($code, IssueSeverity::Warning, $location, $message, $excerpt);
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * @return list<string> Dates complètes du texte situées après la date de référence.
     */
    private function datesAfter(string $text, CarbonImmutable $reference): array
    {
        $found = [];
        $months = implode('|', array_keys(self::MONTHS));

        preg_match_all('/\b(\d{1,2})(?:er)?\s+('.$months.')\s+(\d{4})\b/', TextNormalizer::fold($text), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $found[] = [$match[0], (int) $match[3], self::MONTHS[$match[2]], (int) $match[1]];
        }

        preg_match_all('/\b(\d{1,2})\/(\d{1,2})\/(\d{4})\b/', $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $found[] = [$match[0], (int) $match[3], (int) $match[2], (int) $match[1]];
        }

        $after = [];

        foreach ($found as [$label, $year, $month, $day]) {
            if (checkdate($month, $day, $year) && CarbonImmutable::create($year, $month, $day)->startOfDay()->greaterThan($reference)) {
                $after[] = $label;
            }
        }

        return $after;
    }

    /**
     * Délais, montants et pourcentages situés dans une phrase sans repère : avertissements pour la revue.
     *
     * @return array<string, string>
     */
    private function unmarkedFigures(string $text): array
    {
        $figures = [];
        $folded = TextNormalizer::fold($text);

        if (preg_match('/\b(?:\d+|'.self::NUMBER_WORDS.')\s+(?:jours?|semaines?|mois|ans?|annees?|heures?)\b/', $folded) === 1) {
            $figures['delay_without_claim'] = 'Délai chiffré dans une phrase sans repère d’affirmation.';
        }

        if (preg_match('/\d[\d\s.,]*\s?(?:€|euros?\b)/iu', $text) === 1) {
            $figures['amount_without_claim'] = 'Montant dans une phrase sans repère d’affirmation.';
        }

        if (preg_match('/\d+(?:[.,]\d+)?\s?%|\bpour\s?cent\b/iu', $text) === 1) {
            $figures['percentage_without_claim'] = 'Pourcentage dans une phrase sans repère d’affirmation.';
        }

        return $figures;
    }

    private function major(string $code, string $location, string $message, ?LegalClaim $claim = null): ValidationIssue
    {
        return new ValidationIssue($code, IssueSeverity::Major, $location, $message, null, $claim?->id);
    }
}
