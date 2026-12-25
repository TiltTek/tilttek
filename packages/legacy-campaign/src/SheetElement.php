<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use JsonSerializable;
use Override;

/**
 * One line of a campaign sheet: an element, where it stands, and the stickers it carries.
 */
final readonly class SheetElement implements JsonSerializable
{
    /**
     * @param list<Sticker> $stickers
     */
    public function __construct(public Element $element, public ElementStatus $status, public array $stickers)
    {
    }

    /**
     * @return array{id: string, kind: string, name: string, unlockedFromStart: bool, status: string, stickers: list<Sticker>}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [...$this->element->jsonSerialize(), 'status' => $this->status->value, 'stickers' => $this->stickers];
    }
}
