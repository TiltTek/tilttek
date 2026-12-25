<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use JsonSerializable;
use Override;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * A permanent mark on an element, as a sticker on a board: a scar, a fortification, a curse. It never comes off.
 */
final readonly class Sticker implements JsonSerializable
{
    public const int MAX_TEXT_BYTES = 255;

    /**
     * @param string $slug what the sticker is — "scarred", "fortified" —, translated by the application
     * @param string $text what is written on it, when the table writes something
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public function __construct(public string $slug, public string $text = '')
    {
        Guard::slug($slug, 'The slug of a sticker');
        Guard::text($text, self::MAX_TEXT_BYTES, 'The text of a sticker', blank: true);
    }

    /**
     * @return array{slug: string, text: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return ['slug' => $this->slug, 'text' => $this->text];
    }
}
