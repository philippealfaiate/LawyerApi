<?php

declare(strict_types=1);

namespace App\Ai\Services;

use App\Ai\DTOs\ArticleDraft;
use App\Ai\DTOs\LawyerProfile;
use App\Ai\DTOs\ValidationIssue;
use App\Ai\DTOs\ValidationReport;
use App\Ai\Enums\IssueSeverity;
use App\Ai\Support\TextNormalizer;

/**
 * Applique `config/professional_rules.php` à tous les champs textuels de l'article.
 *
 * Heuristique volontairement stricte : un terme réservé est présumé s'adresser à l'avocat dès que la
 * phrase mentionne un avocat, un cabinet ou « nous », ou que le champ est promotionnel (titre, metas,
 * slug). Sans désignation de l'avocat, le même mot est un avertissement (sens neutre).
 */
final class ProfessionalClaimsValidator
{
    public function validate(ArticleDraft $draft, LawyerProfile $lawyer): ValidationReport
    {
        /** @var array<string, array<string, mixed>> $rules */
        $rules = config('professional_rules.rules', []);
        $promotional = config('professional_rules.promotional_fields', []);

        $issues = [];

        foreach ($draft->textFields() as $field) {
            foreach (TextNormalizer::sentences($field['text']) as $sentence) {
                $folded = TextNormalizer::fold($sentence['text']);
                $excerpt = mb_strimwidth($sentence['text'], 0, 160, '…');
                $location = $field['location'];

                if ($this->enabled($rules, 'RIN-10-2-RESERVED-TERMS')) {
                    $isPromotional = in_array($field['field'], $promotional, true);

                    foreach ($this->reservedTerms($folded, $rules['RIN-10-2-RESERVED-TERMS']['reserved_terms']) as $term) {
                        $issues = [...$issues, ...$this->checkReservedTerm($term, $folded, $isPromotional, $lawyer, $rules, $location, $excerpt)];
                    }
                }

                if ($this->enabled($rules, 'RIN-10-2-NO-MISLEADING')) {
                    foreach ($rules['RIN-10-2-NO-MISLEADING']['patterns'] as $name => $pattern) {
                        if ($this->matches($pattern['regex'], $folded)) {
                            $issues[] = new ValidationIssue(
                                "misleading_{$name}",
                                IssueSeverity::from($pattern['severity']),
                                $location,
                                'Formulation potentiellement trompeuse, comparative ou garantissant un résultat (RIN-10-2-NO-MISLEADING).',
                                $excerpt,
                            );
                        }
                    }
                }
            }
        }

        return new ValidationReport($issues);
    }

    /**
     * @param  array<string, array<string, mixed>>  $rules
     * @return list<ValidationIssue>
     */
    private function checkReservedTerm(string $term, string $folded, bool $isPromotional, LawyerProfile $lawyer, array $rules, string $location, string $excerpt): array
    {
        $appliedToLawyer = $isPromotional || $this->matchesAny(config('professional_rules.lawyer_markers', []), $folded);

        if (! $appliedToLawyer) {
            return [new ValidationIssue('reserved_term_neutral', IssueSeverity::Warning, $location, "Terme réservé « {$term} » employé dans un sens apparemment neutre : à vérifier.", $excerpt)];
        }

        if ($this->enabled($rules, 'RIN-10-2-NATURAL-PERSON') && $this->matchesAny($rules['RIN-10-2-NATURAL-PERSON']['firm_patterns'], $folded)) {
            return [new ValidationIssue('reserved_term_attributed_to_firm', IssueSeverity::Major, $location, "Terme réservé « {$term} » attribué au cabinet ou à l’équipe : la mention se rapporte à une personne physique (RIN-10-2-NATURAL-PERSON).", $excerpt)];
        }

        $matters = $this->certifiedMatters($lawyer);

        if ($matters === []) {
            return [new ValidationIssue('reserved_term_without_certification', IssueSeverity::Major, $location, "Terme réservé « {$term} » appliqué à l’avocat sans certification valide (RIN-10-2-RESERVED-TERMS).", $excerpt)];
        }

        foreach ($matters as $matter) {
            if (str_contains($folded, $matter)) {
                return [];
            }
        }

        if (preg_match('/\bdroits?\b/', $folded) === 1) {
            return [new ValidationIssue('reserved_term_other_matter', IssueSeverity::Major, $location, "Terme réservé « {$term} » employé pour une matière qui n’est pas celle du certificat (RIN-10-2-RESERVED-TERMS).", $excerpt)];
        }

        return [new ValidationIssue('reserved_term_matter_unspecified', IssueSeverity::Warning, $location, "Terme réservé « {$term} » sans matière précisée : il doit viser la matière du certificat.", $excerpt)];
    }

    /**
     * Intitulés (repliés) des spécialisations et qualifications valides de l'avocat.
     *
     * @return list<string>
     */
    private function certifiedMatters(LawyerProfile $lawyer): array
    {
        $matters = [];

        foreach ($lawyer->specialisations as $code) {
            $matters[] = TextNormalizer::fold((string) config("specialisations.{$code}.name", ''));
        }

        foreach ($lawyer->qualifications as $code) {
            $matters[] = TextNormalizer::fold((string) config("qualifications.{$code}.name", ''));
        }

        return array_values(array_filter($matters));
    }

    /**
     * @param  list<string>  $stems
     * @return list<string> Mots du texte commençant par un radical réservé.
     */
    private function reservedTerms(string $folded, array $stems): array
    {
        $alternatives = implode('|', array_map(fn (string $stem): string => preg_quote($stem, '/'), $stems));

        preg_match_all('/\b(?:'.$alternatives.')\w*/', $folded, $matches);

        return $matches[0];
    }

    /**
     * @param  array<string, array<string, mixed>>  $rules
     */
    private function enabled(array $rules, string $id): bool
    {
        return (bool) ($rules[$id]['enabled'] ?? false);
    }

    /**
     * @param  list<string>  $patterns
     */
    private function matchesAny(array $patterns, string $folded): bool
    {
        foreach ($patterns as $pattern) {
            if ($this->matches($pattern, $folded)) {
                return true;
            }
        }

        return false;
    }

    private function matches(string $pattern, string $folded): bool
    {
        return preg_match('/'.str_replace('/', '\/', $pattern).'/u', $folded) === 1;
    }
}
