<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;

/**
 * What one activity brings to one criterion of a badge: the badge, the criterion's path, the member, the activity's
 * idempotency key, its quantity, its moment and, for a criterion that counts different
 * values, the mark of its own. A criterion's progress is read from its contributions, never from a
 * counter written in place: a cancellation removes the activity's contributions, and a rebuild forgets those of a
 * period before the journal hands them again.
 */
final readonly class Contribution
{
    public function __construct(
        public string $badge,
        public string $path,
        public ResourceReference $member,
        public string $activity,
        public int $quantity,
        public DateTimeImmutable $occurredAt,
        public ?string $mark = null,
    ) {
    }

    /**
     * The contribution as plain values, for an export; the mark, a digest of the activity, is left out.
     *
     * @return array{badge: string, path: string, member: string, activity: string, quantity: int, occurred_at: string}
     */
    public function toArray(): array
    {
        return [
            'badge' => $this->badge,
            'path' => $this->path,
            'member' => $this->member->toString(),
            'activity' => $this->activity,
            'quantity' => $this->quantity,
            'occurred_at' => $this->occurredAt->format(DateTimeInterface::ATOM),
        ];
    }
}
