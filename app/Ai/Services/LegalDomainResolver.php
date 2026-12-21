<?php

declare(strict_types=1);

namespace App\Ai\Services;

use App\Ai\Exceptions\CircularDomainReferenceException;
use App\Ai\Exceptions\UnknownReferentialCodeException;

/**
 * Lit le référentiel des matières (DOM) : valide les codes, détecte les références circulaires
 * et détermine les matières connexes utiles à la recherche documentaire.
 */
final class LegalDomainResolver
{
    /**
     * @return array<string, array{name: string, parent: ?string, related: list<string>}>
     */
    private function domains(): array
    {
        /** @var array<string, array{name: string, parent: ?string, related: list<string>}> */
        return config('legal_domains', []);
    }

    public function assertKnown(string $code): void
    {
        if (! array_key_exists($code, $this->domains())) {
            throw new UnknownReferentialCodeException('legal_domains', $code);
        }
    }

    /**
     * Matières connexes à $primary : matière parente, matières filles, matières déclarées connexes
     * et matières complémentaires demandées. Dédupliquées, sans $primary.
     *
     * @param  list<string>  $requested
     * @return list<string>
     */
    public function relatedTo(string $primary, array $requested = []): array
    {
        $this->assertConsistent();
        $this->assertKnown($primary);

        foreach ($requested as $code) {
            $this->assertKnown($code);
        }

        $domains = $this->domains();
        $children = array_keys(array_filter($domains, fn (array $domain): bool => ($domain['parent'] ?? null) === $primary));

        $related = [
            ...array_filter([$domains[$primary]['parent'] ?? null]),
            ...$children,
            ...$domains[$primary]['related'],
            ...$requested,
        ];

        return array_values(array_unique(array_filter($related, fn (string $code): bool => $code !== $primary)));
    }

    /**
     * Vérifie tout le référentiel : codes parents et connexes connus, chaînes de parenté sans cycle.
     */
    private function assertConsistent(): void
    {
        $domains = $this->domains();

        foreach ($domains as $code => $domain) {
            foreach ([...array_filter([$domain['parent'] ?? null]), ...$domain['related']] as $reference) {
                $this->assertKnown($reference);
            }

            $chain = [$code];
            $current = $domain['parent'] ?? null;

            while ($current !== null) {
                if (in_array($current, $chain, true)) {
                    throw new CircularDomainReferenceException([...$chain, $current]);
                }

                $chain[] = $current;
                $current = $domains[$current]['parent'] ?? null;
            }
        }
    }
}
