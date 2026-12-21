<?php

use App\Ai\DTOs\ArticleRequest;
use App\Ai\Enums\CertificationStatus;
use App\Ai\Enums\CertificationType;
use App\Ai\Exceptions\CircularDomainReferenceException;
use App\Ai\Exceptions\InvalidArticleContextException;
use App\Ai\Exceptions\TopicOutOfScopeException;
use App\Ai\Exceptions\UnknownReferentialCodeException;
use App\Ai\Services\ContextBuilder;
use App\Models\Firm;
use App\Models\Lawyer;
use App\Models\LawyerCertification;
use Carbon\CarbonImmutable;

/**
 * Cabinet et avocat rattaché, domaines confirmés DOM001 et DOM002 par défaut.
 *
 * @param  list<string>  $confirmedDomains
 * @return array{0: Firm, 1: Lawyer}
 */
function firmWithLawyer(array $confirmedDomains = ['DOM001', 'DOM002']): array
{
    $firm = Firm::factory()->create(['name' => 'Cabinet Confidentiel']);
    $lawyer = Lawyer::factory()->create(['lastname' => 'Nomsecret']);
    $firm->lawyers()->attach($lawyer, ['email' => 'avocat'.$lawyer->id.'@example.test']);

    foreach ($confirmedDomains as $code) {
        $lawyer->confirmedDomains()->create(['code' => $code]);
    }

    return [$firm, $lawyer];
}

function articleRequest(Firm $firm, Lawyer $lawyer, array $overrides = []): ArticleRequest
{
    return new ArticleRequest(...array_merge([
        'firmId' => $firm->id,
        'lawyerId' => $lawyer->id,
        'topicCode' => 'TOP001',
        'primaryDomainCode' => 'DOM002',
        'audience' => 'Salariés',
        'legalReferenceDate' => CarbonImmutable::parse('2026-12-21'),
    ], $overrides));
}

function certify(Lawyer $lawyer, string $type, string $code, array $attributes = []): LawyerCertification
{
    return $lawyer->certifications()->create(array_merge([
        'type' => $type,
        'code' => $code,
        'status' => CertificationStatus::Valid,
    ], $attributes));
}

it('builds a context from the database, not from the request', function () {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, CertificationType::Specialisation->value, 'SPE028');
    $lawyer->dominantActivities()->create(['code' => 'ACT001']);

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, [
        'geographicTarget' => 'Paris',
        'requestedSearchIntent' => 'resolution',
        'lawyerInput' => 'Je souhaite souligner l’importance du délai.',
    ]));

    expect($context->jurisdiction)->toBe('FR')
        ->and($context->language)->toBe('fr')
        ->and($context->legalReferenceDate->toDateString())->toBe('2026-12-21')
        ->and($context->topic)->toBe('Licenciement pour faute grave')
        ->and($context->mandatoryQuestions)->toHaveCount(3)
        ->and($context->lawyer->specialisations)->toBe(['SPE028'])
        ->and($context->lawyer->qualifications)->toBe([])
        ->and($context->lawyer->dominantActivities)->toBe(['ACT001'])
        ->and($context->lawyer->confirmedDomains)->toBe(['DOM001', 'DOM002'])
        ->and($context->researchScope->primaryDomain)->toBe('DOM002')
        ->and($context->researchScope->relatedDomains)->toBe(['DOM001', 'DOM003', 'DOM004'])
        ->and($context->researchScope->allowCrossDomainResearch)->toBeTrue()
        ->and($context->editorialContext->geographicTarget)->toBe('Paris')
        ->and($context->editorialContext->lawyerInput)->toBe('Je souhaite souligner l’importance du délai.')
        ->and($context->referentialVersions)->toHaveKey('legal_domains');
});

it('keeps the geographic target apart from the jurisdiction', function () {
    [$firm, $lawyer] = firmWithLawyer();

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, ['geographicTarget' => 'Bordeaux']));

    expect($context->jurisdiction)->toBe('FR')
        ->and($context->editorialContext->geographicTarget)->toBe('Bordeaux');
});

it('never transmits the names of the lawyer or the firm', function () {
    [$firm, $lawyer] = firmWithLawyer();

    $json = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer))->toJson();

    expect($json)->not->toContain('Nomsecret')
        ->and($json)->not->toContain('Cabinet Confidentiel')
        ->and($json)->not->toContain($lawyer->firstname);
});

it('only allows the sources available in the current environment', function () {
    [$firm, $lawyer] = firmWithLawyer();

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->researchScope->allowedSources)->toBe(['SRC900']);

    $this->app['env'] = 'production';

    expect(app(ContextBuilder::class)->build(articleRequest($firm, $lawyer))->researchScope->allowedSources)
        ->toBe(['SRC001', 'SRC002']);
});

it('fails when no source is allowed', function () {
    [$firm, $lawyer] = firmWithLawyer();
    config(['legal_sources' => []]);

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(InvalidArticleContextException::class, 'Aucune source');

it('rejects an unknown topic, domain or complementary domain', function (array $overrides, string $referential) {
    [$firm, $lawyer] = firmWithLawyer();

    try {
        app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, $overrides));
        $this->fail('Une exception était attendue.');
    } catch (UnknownReferentialCodeException $exception) {
        expect($exception->referential)->toBe($referential);
    }
})->with([
    'sujet' => [['topicCode' => 'TOP999'], 'legal_topics'],
    'domaine principal' => [['primaryDomainCode' => 'DOM999'], 'legal_domains'],
    'domaine complémentaire' => [['relatedDomainCodes' => ['DOM999']], 'legal_domains'],
]);

it('rejects an unknown code stored in the lawyer profile instead of ignoring it', function (string $table, array $attributes, string $referential) {
    [$firm, $lawyer] = firmWithLawyer();
    $lawyer->{$table}()->create($attributes);

    try {
        app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
        $this->fail('Une exception était attendue.');
    } catch (UnknownReferentialCodeException $exception) {
        expect($exception->referential)->toBe($referential);
    }
})->with([
    'spécialisation' => ['certifications', ['type' => 'specialisation', 'code' => 'SPE999', 'status' => 'valid'], 'specialisations'],
    'activité' => ['dominantActivities', ['code' => 'ACT999'], 'dominant_activities'],
    'domaine confirmé' => ['confirmedDomains', ['code' => 'DOM999'], 'legal_domains'],
]);

it('deduplicates related domains', function () {
    [$firm, $lawyer] = firmWithLawyer();

    // DOM001 est déjà parent de DOM002 ; DOM003 et DOM004 sont déjà déclarés connexes.
    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, [
        'relatedDomainCodes' => ['DOM001', 'DOM003', 'DOM003', 'DOM002', 'DOM006'],
    ]));

    expect($context->researchScope->relatedDomains)->toBe(['DOM001', 'DOM003', 'DOM004', 'DOM006']);
});

it('detects circular references in the domain hierarchy', function () {
    [$firm, $lawyer] = firmWithLawyer();
    config(['legal_domains.DOM001.parent' => 'DOM002']);

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(CircularDomainReferenceException::class);

it('rejects a qualification that does not belong to the specialisation', function () {
    [$firm, $lawyer] = firmWithLawyer();
    // QUA033 relève du droit de la famille (SPE011), pas du droit du travail (SPE028).
    certify($lawyer, 'qualification', 'QUA033', ['specialisation_code' => 'SPE028']);

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(InvalidArticleContextException::class, 'ne relève pas de la spécialisation');

it('rejects a qualification declared without its specialisation', function () {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, 'qualification', 'QUA134');

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(InvalidArticleContextException::class, 'n’indique pas sa spécialisation');

it('does not grant the qualifications of a specialisation automatically', function () {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, 'specialisation', 'SPE028');

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->lawyer->specialisations)->toBe(['SPE028'])
        ->and($context->lawyer->qualifications)->toBe([]);
});

it('keeps a qualification of a valid specialisation when it is held', function () {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, 'specialisation', 'SPE028');
    certify($lawyer, 'qualification', 'QUA134', ['specialisation_code' => 'SPE028']);

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->lawyer->qualifications)->toBe(['QUA134']);
});

it('does not turn a dominant activity into confirmed domains', function () {
    [$firm, $lawyer] = firmWithLawyer(confirmedDomains: []);
    $lawyer->dominantActivities()->create(['code' => 'ACT001']); // regroupe DOM002

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(TopicOutOfScopeException::class);

it('does not inherit a confirmation from a parent domain', function () {
    [$firm, $lawyer] = firmWithLawyer(confirmedDomains: ['DOM001']); // le parent de DOM002

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(TopicOutOfScopeException::class);

it('rejects more than three dominant activities', function () {
    [$firm, $lawyer] = firmWithLawyer();

    foreach (['ACT001', 'ACT002', 'ACT003', 'ACT004'] as $code) {
        $lawyer->dominantActivities()->create(['code' => $code]);
    }

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
})->throws(InvalidArticleContextException::class, 'activités dominantes');

it('accepts exactly three dominant activities', function () {
    [$firm, $lawyer] = firmWithLawyer();

    foreach (['ACT001', 'ACT002', 'ACT003'] as $code) {
        $lawyer->dominantActivities()->create(['code' => $code]);
    }

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->lawyer->dominantActivities)->toBe(['ACT001', 'ACT002', 'ACT003']);
});

it('treats an expired or invalidated certification as absent', function (array $attributes) {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, 'specialisation', 'SPE028', $attributes);

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->lawyer->specialisations)->toBe([]);
})->with([
    'statut expiré' => [['status' => CertificationStatus::Expired]],
    'statut invalidé' => [['status' => CertificationStatus::Invalidated]],
    'date de fin dépassée' => [['valid_until' => '2026-12-20']],
    'date de début future' => [['valid_from' => '2026-12-22']],
]);

it('keeps a certification valid on its last day', function () {
    [$firm, $lawyer] = firmWithLawyer();
    certify($lawyer, 'specialisation', 'SPE028', ['valid_until' => '2026-12-21']);

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));

    expect($context->lawyer->specialisations)->toBe(['SPE028']);
});

it('stops the workflow when the topic is outside the confirmed domains', function () {
    [$firm, $lawyer] = firmWithLawyer(confirmedDomains: ['DOM005']);

    try {
        app(ContextBuilder::class)->build(articleRequest($firm, $lawyer));
        $this->fail('Une exception était attendue.');
    } catch (TopicOutOfScopeException $exception) {
        expect($exception->domainCode)->toBe('DOM002');
    }
});

it('rejects a lawyer who belongs to another firm', function () {
    [, $lawyer] = firmWithLawyer();
    $otherFirm = Firm::factory()->create();

    app(ContextBuilder::class)->build(articleRequest($otherFirm, $lawyer));
})->throws(InvalidArticleContextException::class, 'n’appartient pas à ce cabinet');

it('rejects an unknown firm or lawyer', function () {
    [$firm, $lawyer] = firmWithLawyer();

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, ['lawyerId' => 9999]));
})->throws(InvalidArticleContextException::class, 'introuvable');

it('rejects an unsupported jurisdiction or language', function (array $overrides) {
    [$firm, $lawyer] = firmWithLawyer();

    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, $overrides));
})->with([
    'juridiction' => [['jurisdiction' => 'BE']],
    'langue' => [['language' => 'en']],
])->throws(InvalidArticleContextException::class);

it('rejects a topic that has no link with the primary domain', function () {
    [$firm, $lawyer] = firmWithLawyer(confirmedDomains: ['DOM005']);

    // TOP001 relève de DOM002 ; DOM005 (famille) n'a aucun lien avec lui.
    app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, ['primaryDomainCode' => 'DOM005']));
})->throws(InvalidArticleContextException::class, 'sans lien');

it('defaults the legal reference date to today', function () {
    [$firm, $lawyer] = firmWithLawyer();

    $context = app(ContextBuilder::class)->build(articleRequest($firm, $lawyer, ['legalReferenceDate' => null]));

    expect($context->legalReferenceDate->toDateString())->toBe(CarbonImmutable::today()->toDateString());
});
