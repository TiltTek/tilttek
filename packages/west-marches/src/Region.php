<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * A region of the shared map, prepared by the game masters and hidden from the players until an outing finds it.
 */
final readonly class Region
{
    public const int MAX_NAME_BYTES = 255;

    public const int MAX_TEXT_BYTES = 10_000;

    public string $description;

    public string $secret;

    /**
     * @param string $description what the players read once it is found, line feeds allowed; a "\r\n" is kept as "\n"
     * @param string $secret      for the game masters only, even once it is found, on the same terms
     * @param int    $revision    how many times the store has saved it: 0 for a region not kept yet
     *
     * @throws InvalidWestMarches when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $name,
        string $description = '',
        string $secret = '',
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a region');
        Guard::identifier($campaign, 'a campaign');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of a region');
        $this->description = Guard::text($description, self::MAX_TEXT_BYTES, 'The description of a region', blank: true, lines: true);
        $this->secret = Guard::text($secret, self::MAX_TEXT_BYTES, 'The secret of a region', blank: true, lines: true);
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a region');
    }

    /** The region with the texts given, the others unchanged. */
    public function corrected(?string $name = null, ?string $description = null, ?string $secret = null): self
    {
        return new self($this->id, $this->campaign, $name ?? $this->name, $description ?? $this->description, $secret ?? $this->secret, $this->revision + 1);
    }
}
