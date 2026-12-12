<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\Exception\InvalidCollection;

/**
 * An item an activity dropped: the key of the activity, its member, the day it counts against the member's cap, the
 * verb, the item, the seed of the draw in hexadecimal — the HMAC-SHA256 of the activity's key under the site's salt —,
 * the copy given and when. Anyone holding it and the salt, once revealed, can replay the draw.
 */
final readonly class LootDrop
{
    public function __construct(
        public string $activity,
        public ResourceReference $member,
        public string $day,
        public string $verb,
        public string $item,
        public string $seed,
        public string $copy,
        public DateTimeImmutable $droppedAt,
    ) {
        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
            throw InvalidCollection::because(\sprintf('The day of a drop is written YYYY-MM-DD; "%s" is not.', $day));
        }

        if (1 !== preg_match('/^[0-9a-f]{64}$/D', $seed)) {
            throw InvalidCollection::because('The seed of a drop is a SHA-256 in lower-case hexadecimal.');
        }
    }

    /**
     * @return array{activity: string, member: string, day: string, verb: string, item: string, seed: string, copy: string, dropped_at: string}
     */
    public function toArray(): array
    {
        return [
            'activity' => $this->activity,
            'member' => $this->member->toString(),
            'day' => $this->day,
            'verb' => $this->verb,
            'item' => $this->item,
            'seed' => $this->seed,
            'copy' => $this->copy,
            'dropped_at' => $this->droppedAt->format(DateTimeInterface::ATOM),
        ];
    }
}
