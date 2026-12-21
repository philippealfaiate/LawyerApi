<?php

declare(strict_types=1);

namespace App\Ai\Services;

/**
 * Résout les sources juridiques (SRC) autorisées pour un périmètre de matières, une juridiction
 * et une langue, dans l'environnement courant.
 */
final class LegalSourceResolver
{
    /**
     * @param  list<string>  $domains  Codes DOM du périmètre (principal et connexes).
     * @return list<string> Codes SRC.
     */
    public function allowedFor(array $domains, string $jurisdiction, string $language): array
    {
        /** @var array<string, array{jurisdiction: string, language: string, domains: list<string>, environments: list<string>}> $sources */
        $sources = config('legal_sources', []);

        $allowed = [];

        foreach ($sources as $code => $source) {
            if ($source['jurisdiction'] !== $jurisdiction || $source['language'] !== $language) {
                continue;
            }

            if (! app()->environment($source['environments'])) {
                continue;
            }

            if ($source['domains'] !== [] && array_intersect($source['domains'], $domains) === []) {
                continue;
            }

            $allowed[] = $code;
        }

        return $allowed;
    }
}
