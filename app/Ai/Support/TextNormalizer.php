<?php

declare(strict_types=1);

namespace App\Ai\Support;

use Illuminate\Support\Str;

final class TextNormalizer
{
    /**
     * Forme de comparaison : espaces (dont insécables) réduits à un seul, apostrophes et guillemets
     * typographiques ramenés à leur forme simple. Conserve les accents et la casse.
     */
    public static function normalize(string $text): string
    {
        $text = strtr($text, [
            "\u{2019}" => "'", "\u{2018}" => "'", "\u{02BC}" => "'", "\u{00B4}" => "'",
            "\u{201C}" => '"', "\u{201D}" => '"', "\u{00AB}" => '"', "\u{00BB}" => '"', "\u{201E}" => '"',
            "\u{2010}" => '-', "\u{2011}" => '-', "\u{2012}" => '-', "\u{2013}" => '-', "\u{2014}" => '-',
        ]);

        return trim((string) preg_replace('/[\s\x{00A0}\x{202F}\x{2009}]+/u', ' ', $text));
    }

    /**
     * Forme de recherche : normalisée, sans accent, en minuscules, tirets remplacés par des espaces
     * (pour que « avocat-specialiste » d'un slug soit lisible comme du texte).
     */
    public static function fold(string $text): string
    {
        return str_replace('-', ' ', Str::lower(Str::ascii(self::normalize($text))));
    }

    /**
     * Découpe un texte en phrases et indique pour chacune si elle porte un repère [[CLAIMxxx]].
     * Le repère suit l'affirmation (« Texte. [[CLAIM001]] ») : il est rattaché à la phrase qui précède.
     * Heuristique : les abréviations usuelles (art., Cass., L. 1234-1) ne terminent pas une phrase.
     * Les retours à la ligne (paragraphes, éléments de liste) séparent aussi les phrases.
     *
     * @return list<array{text: string, covered: bool}>
     */
    public static function sentences(string $text): array
    {
        $sentences = [];

        foreach (preg_split('/\R+/u', $text) ?: [] as $chunk) {
            $chunk = self::normalize($chunk);

            if ($chunk === '') {
                continue;
            }

            $chunk = (string) preg_replace('/\b(art|al|alin|cf|cass|civ|soc|crim|com|ch|ass|plen|plén|pp?)\.(?=\s)/iu', "$1\u{E000}", $chunk);
            $chunk = (string) preg_replace('/\b([LRD])\.(?=\s?\d)/u', "$1\u{E000}", $chunk);
            // Le repère passe avant la ponctuation qui le précède, pour rester dans sa phrase.
            $chunk = (string) preg_replace('/([.!?…])\s*((?:\[\[[A-Z0-9_]+\]\]\s*)+)/u', ' $2$1 ', $chunk);

            foreach (preg_split('/(?<=[.!?…])\s+(?=\S)/u', $chunk) ?: [] as $part) {
                $covered = preg_match('/\[\[[A-Z0-9_]+\]\]/', $part) === 1;
                $clean = self::normalize((string) preg_replace('/\[\[[A-Z0-9_]+\]\]/', '', str_replace("\u{E000}", '.', $part)));

                if ($clean !== '') {
                    $sentences[] = ['text' => $clean, 'covered' => $covered];
                }
            }
        }

        return $sentences;
    }
}
