<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use DateTimeImmutable;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;

/**
 * A table that follows a homebrew: the release it adopted, which stays its own until the table adopts another, who
 * adopted it and when, and the version the store keeps it at.
 */
final readonly class Subscription
{
    /**
     * @param string $table     the identifier of the table, as `tilttek/table-rules` knows it
     * @param string $homebrew  the identifier of the homebrew
     * @param int    $release   the number of the release the table adopted
     * @param string $adoptedBy the identifier of who adopted it
     * @param int    $version   the version the store keeps it at, 0 when never kept
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $table,
        public string $homebrew,
        public int $release,
        public DateTimeImmutable $adoptedAt,
        public string $adoptedBy,
        public int $version = 0,
    ) {
        Identifier::check($table, 'a table');
        Identifier::check($homebrew, 'a homebrew', Homebrew::MAX_ID);
        Identifier::check($adoptedBy, 'who adopted a homebrew');
        if ($release < 1 || $release > Homebrew::MAX_RELEASES) {
            throw InvalidHomebrew::because(\sprintf('The number of a release is 1 to %d.', Homebrew::MAX_RELEASES));
        }

        if ($version < 0) {
            throw InvalidHomebrew::because('The version of a subscription is 0 or more.');
        }
    }

    /**
     * The subscription moved to another release.
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function adopting(int $release, DateTimeImmutable $at, string $by): self
    {
        return new self($this->table, $this->homebrew, $release, $at, $by, $this->version);
    }

    /**
     * The subscription at another version; for stores.
     *
     * @throws InvalidHomebrew when the version is negative
     */
    public function withVersion(int $version): self
    {
        return new self($this->table, $this->homebrew, $this->release, $this->adoptedAt, $this->adoptedBy, $version);
    }

    /**
     * @return array{table: string, homebrew: string, release: int, adoptedAt: string, adoptedBy: string}
     */
    public function toArray(): array
    {
        return [
            'table' => $this->table,
            'homebrew' => $this->homebrew,
            'release' => $this->release,
            'adoptedAt' => $this->adoptedAt->format(\DATE_ATOM),
            'adoptedBy' => $this->adoptedBy,
        ];
    }
}
