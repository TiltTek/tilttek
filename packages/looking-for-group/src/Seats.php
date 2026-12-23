<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Phil\Listings\Criterion;
use Tilttek\LookingForGroup\Exception\InvalidPost;

/**
 * A number of seats: the seats a table has open, or the players of a group who come together.
 *
 * A group fits a table when it has no more players than the table has open seats. As criteria of phil/listings, a
 * table lists the range from one to its open seats and a group the range of its own size, so that the two meet exactly
 * when the group fits.
 */
final readonly class Seats
{
    public const string CRITERION = 'lfg.seats';

    public const int MAX = 20;

    private function __construct(
        public int $count,
    ) {
    }

    /**
     * @throws InvalidPost when the count is out of 1 to {@see self::MAX}
     */
    public static function of(int $count): self
    {
        if ($count < 1 || $count > self::MAX) {
            throw InvalidPost::because(\sprintf('A table or a group has 1 to %d seats; %d is out of bounds.', self::MAX, $count));
        }

        return new self($count);
    }

    /**
     * The criterion a post of this kind lists.
     */
    public function listedAs(PostKind $kind): Criterion
    {
        return PostKind::Table === $kind
            ? Criterion::range(self::CRITERION, 1, $this->count)
            : Criterion::range(self::CRITERION, $this->count, $this->count);
    }

    /**
     * The criterion a search for posts of the given kind wants: a group of this size looking for a table, or a table
     * with this many open seats looking for players.
     */
    public function wantedIn(PostKind $sought): Criterion
    {
        return $this->listedAs($sought->counterpart());
    }
}
