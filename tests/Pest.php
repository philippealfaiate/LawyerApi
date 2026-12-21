<?php

use App\Ai\DTOs\ArticleDraft;
use App\Ai\DTOs\BriefFinding;
use App\Ai\DTOs\DraftSection;
use App\Ai\DTOs\FindingSource;
use App\Ai\DTOs\LegalClaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Tests unitaires du système d'articles : pas de base de données, mais la configuration (référentiels).
pest()->extend(TestCase::class)->in('Unit/Ai');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Fixtures du système d'articles juridiques
|--------------------------------------------------------------------------
|
| Références visiblement fictives (« Article TEST-1 ») : elles ne peuvent pas passer pour du droit réel.
*/

function fixtureFinding(string $id = 'FIND001', string $reference = 'Article TEST-1', string $quote = 'Règle fictive de test applicable aux contrats fictifs.'): BriefFinding
{
    return new BriefFinding(
        id: $id,
        statement: 'Une règle fictive s’applique aux contrats fictifs.',
        conditions: [],
        exceptions: [],
        sources: [new FindingSource('DOC000001', $reference, 'Texte fictif', 'https://example.test/doc', 'Autorité fictive', $quote)],
    );
}

/**
 * Brouillon valide : une affirmation CLAIM001 dans SEC001, appuyée par FIND001.
 *
 * @param  array<string, mixed>  $overrides  Arguments nommés du constructeur d'ArticleDraft.
 */
function fixtureDraft(array $overrides = []): ArticleDraft
{
    return new ArticleDraft(...array_merge([
        'title' => 'Licenciement pour faute grave : les règles',
        'slug' => 'licenciement-faute-grave',
        'metaTitle' => 'Licenciement pour faute grave : ce qu’il faut savoir',
        'metaDescription' => 'Comprendre le cadre du licenciement pour faute grave.',
        'introduction' => 'Le licenciement pour faute grave est un sujet qui suscite de nombreuses questions.',
        'sections' => [
            new DraftSection('SEC001', null, 2, 'Le cadre applicable', 'La règle fictive est posée par l’article TEST-1. [[CLAIM001]]'),
        ],
        'conclusion' => 'Un avocat peut vous aider à analyser votre situation.',
        'faq' => [],
        'legalClaims' => [
            new LegalClaim('CLAIM001', 'SEC001', 'La règle fictive est posée par l’article TEST-1.', ['FIND001']),
        ],
    ], $overrides));
}
