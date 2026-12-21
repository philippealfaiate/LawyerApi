<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Sortie du rédacteur. Structure plate : `parent_id` remplace les sections imbriquées.
 * Chaque affirmation juridique est suivie d'un repère [[CLAIMxxx]] dans le texte.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class ArticleDraft extends Data
{
    /**
     * @param  list<DraftSection>  $sections
     * @param  list<FaqItem>  $faq
     * @param  list<LegalClaim>  $legalClaims
     * @param  list<string>  $internalLinkPageIds
     * @param  list<string>  $editorialWarnings
     */
    public function __construct(
        public readonly string $title,
        public readonly string $slug,
        public readonly string $metaTitle,
        public readonly string $metaDescription,
        public readonly string $introduction,
        #[DataCollectionOf(DraftSection::class)]
        public readonly array $sections,
        public readonly string $conclusion,
        #[DataCollectionOf(FaqItem::class)]
        public readonly array $faq,
        #[DataCollectionOf(LegalClaim::class)]
        public readonly array $legalClaims,
        public readonly array $internalLinkPageIds = [],
        public readonly array $editorialWarnings = [],
    ) {}

    /**
     * Tous les champs textuels exposés au lecteur, avec l'identifiant d'emplacement
     * (celui que `LegalClaim::$locationId` désigne, ou le nom du champ pour les métadonnées).
     *
     * @return list<array{location: string, field: string, text: string}>
     */
    public function textFields(): array
    {
        $fields = [
            ['location' => 'TITLE', 'field' => 'title', 'text' => $this->title],
            ['location' => 'SLUG', 'field' => 'slug', 'text' => $this->slug],
            ['location' => 'META_TITLE', 'field' => 'meta_title', 'text' => $this->metaTitle],
            ['location' => 'META_DESCRIPTION', 'field' => 'meta_description', 'text' => $this->metaDescription],
            ['location' => 'INTRO', 'field' => 'introduction', 'text' => $this->introduction],
        ];

        foreach ($this->sections as $section) {
            $fields[] = ['location' => $section->id, 'field' => 'heading', 'text' => $section->heading];
            $fields[] = ['location' => $section->id, 'field' => 'content', 'text' => $section->content];
        }

        $fields[] = ['location' => 'CONCLUSION', 'field' => 'conclusion', 'text' => $this->conclusion];

        foreach ($this->faq as $item) {
            $fields[] = ['location' => $item->id, 'field' => 'faq_question', 'text' => $item->question];
            $fields[] = ['location' => $item->id, 'field' => 'faq_answer', 'text' => $item->answer];
        }

        return $fields;
    }
}
