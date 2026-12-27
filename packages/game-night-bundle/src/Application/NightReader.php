<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Psr\Clock\ClockInterface;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;

/**
 * The nights as a member may read them: a draft exists only for those who run it, and the names of the members signed up
 * are for those who hold a place too.
 */
final readonly class NightReader
{
    public function __construct(
        private NightStore $store,
        private NightCatalog $catalog,
        private NightAccess $access,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws NightNotFound when there is none, or it is a draft the member does not run: nothing tells the two apart
     */
    public function night(string $id, string $member): GameNight
    {
        $night = $this->store->night($id);

        return NightStatus::Draft !== $night->status || $this->runs($night, $member) ? $night : throw NightNotFound::withId($id);
    }

    /**
     * The night, for a member who runs it only.
     *
     * @throws NightNotFound when there is none, or somebody else runs it
     */
    public function run(string $id, string $member): GameNight
    {
        $night = $this->store->night($id);

        return $this->runs($night, $member) ? $night : throw NightNotFound::withId($id);
    }

    /**
     * Whether the member hosts the night or manages them all.
     */
    public function runs(GameNight $night, string $member): bool
    {
        return $member === $night->host || $this->access->manages($member);
    }

    /**
     * Whether the member may read who comes, and which games each one can bring.
     */
    public function meets(GameNight $night, string $member): bool
    {
        return true === $night->registration($member)?->isConfirmed() || $this->runs($night, $member);
    }

    /**
     * Whether the member hosts a night, a draft, a past or a cancelled one included.
     */
    public function hosts(string $member): bool
    {
        try {
            return $this->catalog->count(NightQuery::hostedBy($member)) > 0;
        } catch (InvalidNight) {
            // No night is hosted under another shape.
            return false;
        }
    }

    /**
     * The nights a member hosts, or every night for one who manages them.
     */
    public function runBy(string $member): NightQuery
    {
        return $this->access->manages($member) ? NightQuery::all() : NightQuery::hostedBy($member);
    }

    public function upcoming(): NightQuery
    {
        return NightQuery::upcoming($this->clock->now());
    }

    /**
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<GameNight>
     */
    public function page(NightQuery $query, int $offset, int $limit): array
    {
        return $this->catalog->page($query, $offset, $limit);
    }

    public function count(NightQuery $query): int
    {
        return $this->catalog->count($query);
    }
}
