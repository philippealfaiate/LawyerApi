<?php

use App\Ai\DTOs\DraftSection;
use App\Ai\DTOs\FaqItem;
use App\Ai\DTOs\LawyerProfile;
use App\Ai\DTOs\ValidationReport;
use App\Ai\Services\ProfessionalClaimsValidator;

function lawyerProfile(array $specialisations = [], array $qualifications = []): LawyerProfile
{
    return new LawyerProfile($specialisations, $qualifications, [], []);
}

function validateClaims(array $draftOverrides, ?LawyerProfile $profile = null): ValidationReport
{
    return app(ProfessionalClaimsValidator::class)->validate(fixtureDraft($draftOverrides), $profile ?? lawyerProfile());
}

it('accepts a neutral article without reserved terms', function () {
    expect(validateClaims([])->issues)->toBe([]);
});

it('rejects "spécialiste" applied to the lawyer without any certificate', function () {
    $report = validateClaims(['introduction' => 'Notre avocat est spécialiste en droit du travail.']);

    expect($report->hasCode('reserved_term_without_certification'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeTrue();
});

it('accepts "spécialiste" in the matter of a valid certificate', function () {
    // SPE028 : Droit du travail
    $report = validateClaims(['introduction' => 'Notre avocat est spécialiste en droit du travail.'], lawyerProfile(['SPE028']));

    expect($report->issues)->toBe([]);
});

it('rejects "spécialiste" in another matter than the certificate', function () {
    // SPE028 : Droit du travail ; la phrase vise le droit de la famille
    $report = validateClaims(['introduction' => 'Notre avocat est spécialiste en droit de la famille.'], lawyerProfile(['SPE028']));

    expect($report->hasCode('reserved_term_other_matter'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeTrue();
});

it('warns when the matter is not specified although a certificate exists', function () {
    $report = validateClaims(['introduction' => 'Notre avocat est spécialiste.'], lawyerProfile(['SPE028']));

    expect($report->hasCode('reserved_term_matter_unspecified'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeFalse();
});

it('rejects the reserved term when it is attributed to the firm, even with a certificate', function () {
    $report = validateClaims(['introduction' => 'Notre cabinet est spécialisé en droit du travail.'], lawyerProfile(['SPE028']));

    expect($report->hasCode('reserved_term_attributed_to_firm'))->toBeTrue();
});

it('applies the rules to the meta title, the title and the slug', function (string $field, string $value) {
    $report = validateClaims([$field => $value]);

    expect($report->hasCode('reserved_term_without_certification'))->toBeTrue();
})->with([
    'meta title' => ['metaTitle', 'Avocat spécialiste en droit du travail à Paris'],
    'title' => ['title', 'Licenciement : un avocat spécialisé vous répond'],
    'slug' => ['slug', 'avocat-specialiste-licenciement'],
    'meta description' => ['metaDescription', 'Spécialiste du licenciement pour faute grave.'],
]);

it('applies the rules to the FAQ and the section headings', function () {
    $report = validateClaims([
        'faq' => [new FaqItem('FAQ001', 'Pourquoi choisir un avocat ?', 'Nous sommes spécialistes de ces dossiers.')],
        'sections' => [new DraftSection('SEC001', null, 2, 'Notre avocat expert du licenciement', 'Texte.')],
    ]);

    expect(collect($report->blocking())->pluck('locationId')->all())->toContain('FAQ001', 'SEC001');
});

it('only warns when the reserved word has a neutral meaning', function () {
    $report = validateClaims(['introduction' => 'Le conseil de prud’hommes est une juridiction spécialisée.']);

    expect($report->hasCode('reserved_term_neutral'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeFalse();
});

it('detects reserved forms with accents or without', function (string $text) {
    $report = validateClaims(['introduction' => $text]);

    expect($report->issues)->not->toBeEmpty();
})->with([
    'accent' => ['Notre avocat est spécialisé dans ce domaine.'],
    'sans accent' => ['Notre avocat est specialise dans ce domaine.'],
    'majuscules' => ['NOTRE AVOCAT EST SPÉCIALISTE.'],
    'spécialité' => ['Notre avocat a pour spécialité le licenciement.'],
    'spécialisation' => ['Notre avocat a une spécialisation en droit du travail.'],
]);

it('flags guarantees, superlatives and comparisons', function (string $text, string $code, bool $blocking) {
    $report = validateClaims(['introduction' => $text]);

    expect($report->hasCode($code))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBe($blocking);
})->with([
    'garantie' => ['Nous vous garantissons un résultat garanti.', 'misleading_guarantee', true],
    'superlatif' => ['Nous sommes le meilleur cabinet de Paris.', 'misleading_superlative', false],
    'comparatif' => ['Contrairement aux autres avocats, nous répondons vite.', 'misleading_comparative', false],
]);

it('ignores a rule that is disabled', function () {
    config(['professional_rules.rules.RIN-10-2-RESERVED-TERMS.enabled' => false]);

    expect(validateClaims(['introduction' => 'Notre avocat est spécialiste.'])->issues)->toBe([]);
});
