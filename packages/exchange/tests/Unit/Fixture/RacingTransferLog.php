<?php

declare(strict_types=1);

namespace Tilttek\Exchange\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Exchange\ExchangeKey;
use Tilttek\Exchange\Transfer\InMemoryTransferLog;
use Tilttek\Exchange\Transfer\Transfer;
use Tilttek\Exchange\Transfer\TransferLog;

/**
 * A journal where another process writes its transfer just after the first count of what a member gave: that count is
 * already stale when it is answered.
 */
final class RacingTransferLog implements TransferLog
{
    private readonly InMemoryTransferLog $inner;

    private bool $raced = false;

    public function __construct(
        private readonly Transfer $competitor,
    ) {
        $this->inner = new InMemoryTransferLog();
    }

    #[Override]
    public function record(Transfer $transfer): bool
    {
        return $this->inner->record($transfer);
    }

    #[Override]
    public function find(ExchangeKey $key): ?Transfer
    {
        return $this->inner->find($key);
    }

    #[Override]
    public function given(ResourceReference $member, string $currency, ?DateTimeImmutable $since, ?DateTimeImmutable $until): int
    {
        $given = $this->inner->given($member, $currency, $since, $until);

        if (!$this->raced) {
            $this->raced = true;
            $this->inner->record($this->competitor);
        }

        return $given;
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->inner->ofMember($member);
    }

    #[Override]
    public function latest(int $limit): array
    {
        return $this->inner->latest($limit);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->inner->eraseMember($member);
    }
}
