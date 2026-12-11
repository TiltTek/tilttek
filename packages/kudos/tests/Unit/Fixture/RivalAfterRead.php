<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Appended;
use Tilttek\Activity\Entry;
use Tilttek\Activity\Erasure;
use Tilttek\Activity\Filter;
use Tilttek\Activity\IdempotencyKey;
use Tilttek\Activity\Log\ActivityLog;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\Totals;

/**
 * A log where another request runs between a count and the write that follows it: the rival given runs once, right
 * after the first read of the log has been answered, as a request of another process would.
 */
final class RivalAfterRead implements ActivityLog
{
    /**
     * @var (Closure(): void)|null
     */
    private ?Closure $rival = null;

    public function __construct(
        private readonly ActivityLog $log = new InMemoryActivityLog(),
    ) {
    }

    /**
     * @param Closure(): void $rival
     */
    public function racing(Closure $rival): void
    {
        $this->rival = $rival;
    }

    #[Override]
    public function append(Activity $activity, DateTimeImmutable $at): Appended
    {
        return $this->log->append($activity, $at);
    }

    #[Override]
    public function cancel(IdempotencyKey $key, DateTimeImmutable $at): ?Appended
    {
        return $this->log->cancel($key, $at);
    }

    #[Override]
    public function find(IdempotencyKey $key): ?Entry
    {
        return $this->log->find($key);
    }

    #[Override]
    public function isCancelled(IdempotencyKey $key): bool
    {
        return $this->log->isCancelled($key);
    }

    #[Override]
    public function read(int $after, int $limit, Filter $filter): array
    {
        $entries = $this->log->read($after, $limit, $filter);
        $rival = $this->rival;
        $this->rival = null;

        if ($rival instanceof Closure) {
            $rival();
        }

        return $entries;
    }

    #[Override]
    public function lastPosition(): int
    {
        return $this->log->lastPosition();
    }

    #[Override]
    public function totals(Filter $filter): Totals
    {
        return $this->log->totals($filter);
    }

    #[Override]
    public function highestQuantity(Filter $filter): ?int
    {
        return $this->log->highestQuantity($filter);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): Erasure
    {
        return $this->log->eraseMember($member);
    }
}
