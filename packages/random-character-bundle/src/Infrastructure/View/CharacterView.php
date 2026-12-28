<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

use Tilttek\Generator\Definition\Attribution;

/**
 * A character as the page shows it.
 */
final readonly class CharacterView
{
    /**
     * @param string              $rules        the key of its rules
     * @param string              $seed         the seed that gives it again
     * @param Wording             $title        its name when it has one, else the label of its rules
     * @param list<AttributeView> $attributes
     * @param list<FieldView>     $fields
     * @param ?int                $pointsLeft   the points no step could spend; null when its values are not bought
     * @param list<Attribution>   $attributions the sources of the tables it was drawn from
     * @param string              $sources      the notices of the sources of its system, as safe HTML; empty for none
     * @param string              $lang         the language of the page, as the attribute `lang` writes it
     */
    public function __construct(
        public string $rules,
        public string $seed,
        public Wording $title,
        public array $attributes,
        public array $fields,
        public ?int $pointsLeft,
        public array $attributions,
        public string $sources,
        public string $lang,
    ) {
    }
}
