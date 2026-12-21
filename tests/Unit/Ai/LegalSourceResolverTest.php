<?php

use App\Ai\Services\LegalSourceResolver;

it('keeps only the sources of the jurisdiction and language', function () {
    expect(app(LegalSourceResolver::class)->allowedFor(['DOM002'], 'BE', 'fr'))->toBe([])
        ->and(app(LegalSourceResolver::class)->allowedFor(['DOM002'], 'FR', 'en'))->toBe([]);
});

it('keeps only the sources that cover the domains of the scope', function () {
    config(['legal_sources.SRC900.domains' => ['DOM005']]);

    $resolver = app(LegalSourceResolver::class);

    expect($resolver->allowedFor(['DOM002'], 'FR', 'fr'))->toBe([])
        ->and($resolver->allowedFor(['DOM002', 'DOM005'], 'FR', 'fr'))->toBe(['SRC900']);
});
