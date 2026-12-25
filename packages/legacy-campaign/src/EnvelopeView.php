<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use JsonSerializable;
use Override;

/**
 * An envelope as one perspective sees it. Sealed, the players read its outside only: no content, no elements, no
 * condition, which would name what is still in the box.
 */
final readonly class EnvelopeView implements JsonSerializable
{
    /**
     * @param string|null    $content   null while the reader may not read it
     * @param list<string>   $unlocks   the elements it unlocks that the reader may see
     * @param Condition|null $condition null unless the reader is the game master
     */
    public function __construct(
        public string $id,
        public string $label,
        public bool $opened,
        public ?string $content,
        public array $unlocks,
        public ?Condition $condition,
    ) {
    }

    /**
     * @return array{id: string, label: string, opened: bool, content: string|null, unlocks: list<string>, condition: Condition|null}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'opened' => $this->opened,
            'content' => $this->content,
            'unlocks' => $this->unlocks,
            'condition' => $this->condition,
        ];
    }
}
