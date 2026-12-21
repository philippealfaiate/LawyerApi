<?php

use App\Ai\DTOs\ArticleDraft;
use App\Ai\DTOs\DraftSection;

it('hydrates a draft from the snake_case structured output of the writer', function () {
    $draft = ArticleDraft::from([
        'title' => 'Titre',
        'slug' => 'titre',
        'meta_title' => 'Meta titre',
        'meta_description' => 'Meta description',
        'introduction' => 'Introduction.',
        'sections' => [['id' => 'SEC001', 'parent_id' => null, 'level' => 2, 'heading' => 'Titre H2', 'content' => 'Contenu. [[CLAIM001]]']],
        'conclusion' => 'Conclusion.',
        'faq' => [['id' => 'FAQ001', 'question' => 'Question ?', 'answer' => 'Réponse.']],
        'legal_claims' => [['id' => 'CLAIM001', 'location_id' => 'SEC001', 'statement' => 'Affirmation.', 'finding_ids' => ['FIND001']]],
        'internal_link_page_ids' => [],
        'editorial_warnings' => [],
    ]);

    expect($draft->metaTitle)->toBe('Meta titre')
        ->and($draft->sections[0])->toBeInstanceOf(DraftSection::class)
        ->and($draft->legalClaims[0]->findingIds)->toBe(['FIND001'])
        ->and($draft->toArray()['legal_claims'][0]['location_id'])->toBe('SEC001');
});

it('refuses an incomplete structured output', function () {
    ArticleDraft::from(['title' => 'Titre seul']);
})->throws(Throwable::class);

it('exposes every reader-facing text field with its location', function () {
    $locations = collect(fixtureDraft()->textFields())->pluck('location')->unique()->values()->all();

    expect($locations)->toBe(['TITLE', 'SLUG', 'META_TITLE', 'META_DESCRIPTION', 'INTRO', 'SEC001', 'CONCLUSION']);
});
