<?php

use App\Ai\DTOs\ArticleDraft;
use App\Ai\DTOs\BriefFinding;
use App\Ai\DTOs\DraftSection;
use App\Ai\DTOs\FaqItem;
use App\Ai\DTOs\LegalClaim;
use App\Ai\DTOs\ValidationReport;
use App\Ai\Services\CitationValidator;
use Carbon\CarbonImmutable;

function validateCitations(ArticleDraft $draft, ?array $findings = null): ValidationReport
{
    return app(CitationValidator::class)->validate($draft, $findings ?? [fixtureFinding()], CarbonImmutable::parse('2026-12-21'));
}

it('accepts a draft whose markers, claims, findings and references are consistent', function () {
    $report = validateCitations(fixtureDraft());

    expect($report->issues)->toBe([]);
});

it('rejects a marker without a declared claim', function () {
    $draft = fixtureDraft(['conclusion' => 'Une affirmation orpheline. [[CLAIM009]]']);

    $report = validateCitations($draft);

    expect($report->hasCode('orphan_marker'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeTrue();
});

it('rejects a declared claim that has no marker in the text', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'Texte sans repère.')],
    ]);

    expect(validateCitations($draft)->hasCode('claim_without_marker'))->toBeTrue();
});

it('rejects a marker placed outside the declared location', function () {
    $draft = fixtureDraft([
        'introduction' => 'Introduction. [[CLAIM001]]',
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'Texte.')],
    ]);

    expect(validateCitations($draft)->hasCode('claim_location_mismatch'))->toBeTrue();
});

it('rejects a marker in the title or the meta description', function () {
    $draft = fixtureDraft(['metaDescription' => 'Description. [[CLAIM001]]']);

    expect(validateCitations($draft)->hasCode('marker_in_non_body_field'))->toBeTrue();
});

it('rejects a claim that points to a finding absent from the brief', function () {
    $draft = fixtureDraft(['legalClaims' => [new LegalClaim('CLAIM001', 'SEC001', 'Affirmation.', ['FIND404'])]]);

    expect(validateCitations($draft)->hasCode('unknown_finding'))->toBeTrue();
});

it('rejects a claim without any finding', function () {
    $draft = fixtureDraft(['legalClaims' => [new LegalClaim('CLAIM001', 'SEC001', 'Affirmation.', [])]]);

    expect(validateCitations($draft)->hasCode('claim_without_finding'))->toBeTrue();
});

it('rejects a finding without a source in the dossier', function () {
    $finding = new BriefFinding('FIND001', 'Constat.', [], [], []);

    expect(validateCitations(fixtureDraft(), [$finding])->hasCode('finding_without_source'))->toBeTrue();
});

it('rejects an article number that is not in the dossier, even next to a marker', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'Le texte pertinent est l’article L. 1234-1 du code du travail. [[CLAIM001]]')],
    ]);

    $report = validateCitations($draft);

    expect($report->hasCode('reference_not_in_dossier'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeTrue();
});

it('rejects references to laws, appeal numbers and ECLI that are not in the dossier', function (string $text) {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', $text.' [[CLAIM001]]')],
    ]);

    expect(validateCitations($draft)->hasCode('reference_not_in_dossier'))->toBeTrue();
})->with([
    'loi' => 'La loi n° 2016-1088 prévoit cette règle.',
    'pourvoi' => 'La Cour a jugé ainsi (pourvoi n° 18-12.345).',
    'ecli' => 'Voir ECLI:FR:CCASS:2020:SO00123.',
]);

it('warns about a known reference placed in a sentence without marker', function () {
    $draft = fixtureDraft([
        'introduction' => 'L’article TEST-1 est important.',
    ]);

    $report = validateCitations($draft);

    expect($report->hasCode('reference_without_claim'))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeFalse();
});

it('does not split a sentence after the abbreviation art.', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'Selon l’art. TEST-1, la règle fictive s’applique. [[CLAIM001]]')],
    ]);

    expect(validateCitations($draft)->issues)->toBe([]);
});

it('warns about a delay, an amount or a percentage without marker', function (string $sentence, string $code) {
    $draft = fixtureDraft(['introduction' => $sentence]);

    $report = validateCitations($draft);

    expect($report->hasCode($code))->toBeTrue()
        ->and($report->hasBlockingIssues())->toBeFalse();
})->with([
    'délai en chiffres' => ['Le salarié dispose de 30 jours pour agir.', 'delay_without_claim'],
    'délai en lettres' => ['L’employeur doit attendre deux mois.', 'delay_without_claim'],
    'montant' => ['L’indemnité s’élève à 1 500 euros.', 'amount_without_claim'],
    'montant avec symbole' => ['L’indemnité s’élève à 1500 €.', 'amount_without_claim'],
    'pourcentage' => ['La majoration est de 25 %.', 'percentage_without_claim'],
]);

it('does not warn about a delay covered by a marker', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'Le délai fictif est de 30 jours. [[CLAIM001]]')],
    ]);

    expect(validateCitations($draft)->issues)->toBe([]);
});

it('rejects a date later than the legal reference date', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'La règle fictive s’applique à compter du 1er janvier 2027. [[CLAIM001]]')],
    ]);

    expect(validateCitations($draft)->hasCode('date_after_reference'))->toBeTrue();
});

it('accepts a date earlier than the legal reference date', function () {
    $draft = fixtureDraft([
        'sections' => [new DraftSection('SEC001', null, 2, 'Le cadre', 'La règle fictive date du 15/03/2020. [[CLAIM001]]')],
    ]);

    expect(validateCitations($draft)->hasCode('date_after_reference'))->toBeFalse();
});

it('inspects the FAQ and the conclusion as well', function () {
    $draft = fixtureDraft([
        'conclusion' => 'Voir l’article L. 9999-9.',
        'faq' => [new FaqItem('FAQ001', 'Quel délai ?', 'Le délai est de 15 jours.')],
    ]);

    $report = validateCitations($draft);

    expect($report->hasCode('reference_not_in_dossier'))->toBeTrue()
        ->and($report->hasCode('delay_without_claim'))->toBeTrue();
});
