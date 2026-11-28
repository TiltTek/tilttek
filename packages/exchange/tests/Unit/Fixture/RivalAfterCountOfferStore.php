<?php

declare(strict_types=1);

namespace Tilttek\Exchange\Tests\Unit\Fixture;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Exchange\ExchangeKey;
use Tilttek\Exchange\Trade\InMemoryOfferStore;
use Tilttek\Exchange\Trade\Offer;
use Tilttek\Exchange\Trade\OfferStatus;
use Tilttek\Exchange\Trade\OfferStore;

/**
 * A store where another request runs between the count of a proposer's offers and the opening that follows it: the
 * rival given runs once, right after the first count has been answered, as a request of another process would. It
 * writes down the locks, counts and openings it is asked for, in order.
 */
final class RivalAfterCountOfferStore implements OfferStore
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    /**
     * @var (Closure(): void)|null
     */
    private ?Closure $rival = null;

    public function __construct(
        private readonly OfferStore $inner = new InMemoryOfferStore(),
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
    public function lockProposer(ResourceReference $proposer): void
    {
        $this->calls[] = 'lock '.$proposer->toString();
        $this->inner->lockProposer($proposer);
    }

    #[Override]
    public function open(Offer $offer): bool
    {
        $this->calls[] = 'open '.$offer->key->value;

        return $this->inner->open($offer);
    }

    #[Override]
    public function find(ExchangeKey $key): ?Offer
    {
        return $this->inner->find($key);
    }

    #[Override]
    public function close(ExchangeKey $key, OfferStatus $status, DateTimeImmutable $at): bool
    {
        return $this->inner->close($key, $status, $at);
    }

    #[Override]
    public function holder(ResourceReference $item): ?ExchangeKey
    {
        return $this->inner->holder($item);
    }

    #[Override]
    public function made(ResourceReference $proposer, ?DateTimeImmutable $since, ?DateTimeImmutable $until): int
    {
        $made = $this->inner->made($proposer, $since, $until);
        $this->calls[] = 'made '.$proposer->toString();
        $rival = $this->rival;
        $this->rival = null;

        if ($rival instanceof Closure) {
            $rival();
        }

        return $made;
    }

    #[Override]
    public function due(DateTimeImmutable $now, int $limit): array
    {
        return $this->inner->due($now, $limit);
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->inner->ofMember($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->inner->eraseMember($member);
    }
}
