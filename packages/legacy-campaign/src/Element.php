<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use JsonSerializable;
use Override;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * Something a legacy campaign changes for good: a city, a character class, a rule, an item, a region of the map.
 */
final readonly class Element implements JsonSerializable
{
    public const int MAX_NAME_BYTES = 255;

    /**
     * @param string $kind              a slug the campaign chooses — "city", "class", "rule" —, translated by the application
     * @param bool   $unlockedFromStart in play from the first session, rather than waiting in the box
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $kind,
        public string $name,
        public bool $unlockedFromStart = false,
    ) {
        Guard::identifier($id, 'an element');
        Guard::identifier($campaign, 'a campaign');
        Guard::slug($kind, 'The kind of an element');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of an element');
    }

    /**
     * @return array{id: string, kind: string, name: string, unlockedFromStart: bool}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'kind' => $this->kind, 'name' => $this->name, 'unlockedFromStart' => $this->unlockedFromStart];
    }
}
