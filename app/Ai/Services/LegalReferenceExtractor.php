<?php

declare(strict_types=1);

namespace App\Ai\Services;

use App\Ai\Support\TextNormalizer;

/**
 * Repère dans un texte les références juridiques : articles, lois, décrets, ordonnances, arrêtés,
 * numéros de pourvoi et ECLI. Chaque référence est ramenée à une clé normalisée « type:valeur ».
 * Détection par expressions régulières : elle ne prétend pas être exhaustive.
 */
final class LegalReferenceExtractor
{
    private const ARTICLE_NUMBER = '(?:[LRD]\.?\s?)?(?:[A-Z]{2,}-)?\d[\w\-]*';

    /**
     * @return list<string>
     */
    public function extract(string $text): array
    {
        $text = TextNormalizer::normalize($text);
        $references = [];

        // « article L. 1234-1 », « articles 12 et 13 », « art. TEST-1 »
        $number = self::ARTICLE_NUMBER;
        preg_match_all('/\bart(?:icles?|\.)\s*('.$number.'(?:\s*(?:,|et|ou|à)\s*'.$number.')*)/iu', $text, $matches);

        foreach ($matches[1] as $list) {
            foreach (preg_split('/\s*(?:,|\bet\b|\bou\b|\bà\b)\s*/iu', $list) ?: [] as $item) {
                $references[] = 'article:'.$this->compact($item);
            }
        }

        // Numéros de code seuls : « L. 1234-1 », « R1234-2 »
        preg_match_all('/\b([LRD])\.?\s?(\d{1,4}(?:-\d+)+)\b/u', $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $references[] = 'article:'.$match[1].$match[2];
        }

        // « loi n° 2016-1088 », « décret n° 2017-1387 »
        preg_match_all('/\b(loi|d[ée]cret|ordonnance|arr[êe]t[ée])\s+(?:n[°o]\.?\s*)?(\d{2,4}-\d+)\b/iu', $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $references[] = $this->textKind($match[1]).':'.$match[2];
        }

        // « loi du 8 août 2016 »
        preg_match_all('/\b(loi|d[ée]cret|ordonnance|arr[êe]t[ée])\s+du\s+(\d{1,2})(?:er)?\s+(\p{L}+)\s+(\d{4})\b/iu', $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $references[] = $this->textKind($match[1]).':du '.$match[2].' '.TextNormalizer::fold($match[3]).' '.$match[4];
        }

        // « pourvoi n° 21-12.345 », ou numéro de pourvoi précédé de « n° »
        preg_match_all('/\bpourvoi\s+(?:n[°o]\.?\s*)?([A-Z]?\s?\d{2}-\d{2}[.\s]?\d{3})\b/iu', $text, $matches);

        foreach ($matches[1] as $appeal) {
            $references[] = 'pourvoi:'.$this->compact($appeal);
        }

        preg_match_all('/\bn[°o]\.?\s*([A-Z]?\d{2}-\d{2}\.\d{3})\b/u', $text, $matches);

        foreach ($matches[1] as $appeal) {
            $references[] = 'pourvoi:'.$this->compact($appeal);
        }

        // « ECLI:FR:CCASS:2020:SO00123 »
        preg_match_all('/\bECLI:[A-Z]{2}:[A-Z0-9]+:\d{4}:[A-Z0-9.]+/u', $text, $matches);

        foreach ($matches[0] as $ecli) {
            $references[] = 'ecli:'.$ecli;
        }

        return array_values(array_unique($references));
    }

    private function compact(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s.]+/', '', $value));
    }

    private function textKind(string $word): string
    {
        return match (true) {
            str_starts_with(strtolower($word), 'loi') => 'loi',
            str_starts_with(strtolower($word), 'ordonn') => 'ordonnance',
            str_starts_with(strtolower($word), 'arr') => 'arrete',
            default => 'decret',
        };
    }
}
