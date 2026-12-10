<?php

declare(strict_types=1);

namespace Tilttek\Sets\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Sets\Completion;
use Tilttek\Sets\Event\SetCompleted;
use Tilttek\Sets\Event\TierReached;
use Tilttek\Sets\SetDefinition;
use Tilttek\Sets\Sets;
use Tilttek\Sets\Store\InMemoryCompletionStore;
use Tilttek\Sets\Store\InMemoryDefinitionStore;
use Tilttek\Sets\Tests\Unit\Fixture\FailingDispatcher;
use Tilttek\Sets\Tests\Unit\Fixture\FrozenClock;
use Tilttek\Sets\Tests\Unit\Fixture\PlainCompletionStore;
use Tilttek\Sets\Tests\Unit\Fixture\RecordingDispatcher;
use Tilttek\Sets\Tests\Unit\Fixture\RivalClaimDispatcher;
use Tilttek\Sets\Tier;

#[CoversClass(Sets::class)]
#[CoversClass(InMemoryCompletionStore::class)]
final class DeliveryClaimsTest extends TestCase
{
    private InMemoryDefinitionStore $definitions;

    private DateTimeImmutable $at;

    private ResourceReference $holder;

    private Completion $set;

    private Completion $tier;

    protected function setUp(): void
    {
        $this->definitions = new InMemoryDefinitionStore();
        $this->definitions->add(new SetDefinition('starter', 1, ['a', 'b'], [new Tier('half', required: 1)]));

        $this->at = new DateTimeImmutable('2026-11-13 12:00:00 UTC');
        $this->holder = ResourceReference::of('member', '1');
        $this->tier = new Completion('starter', $this->holder, 'half', 1, $this->at);
        $this->set = new Completion('starter', $this->holder, null, 1, $this->at);
    }

    public function testTheStoreClaimsAnUndeliveredCompletionUntilItsClaimIsOver(): void
    {
        $store = new InMemoryCompletionStore();
        $store->add($this->set);

        $until = $this->at->modify('+300 seconds');

        self::assertTrue($store->claimDelivery($this->set, $this->at, $until));
        self::assertFalse($store->claimDelivery($this->set, $this->at, $until));
        self::assertFalse($store->claimDelivery($this->set, $until->modify('-1 second'), $until));
        self::assertTrue($store->claimDelivery($this->set, $until, $until->modify('+300 seconds')));

        $store->releaseDelivery($this->set);
        self::assertTrue($store->claimDelivery($this->set, $this->at, $until));

        $store->markDelivered($this->set);
        self::assertFalse($store->claimDelivery($this->set, $until->modify('+1 day'), $until->modify('+2 days')));
        self::assertFalse($store->claimDelivery($this->tier, $this->at, $until), 'The store holds no such completion.');
    }

    public function testErasingAHolderForgetsTheClaimsOfTheirCompletions(): void
    {
        $store = new InMemoryCompletionStore();
        $other = new Completion('starter', ResourceReference::of('member', '2'), null, 1, $this->at);
        $store->add($this->set);
        $store->add($other);
        $store->claimDelivery($this->set, $this->at, $this->at->modify('+300 seconds'));
        $store->claimDelivery($other, $this->at, $this->at->modify('+300 seconds'));

        $store->eraseHolder($this->holder);
        $store->add($this->set);

        self::assertTrue($store->claimDelivery($this->set, $this->at, $this->at->modify('+300 seconds')));
        self::assertFalse($store->claimDelivery($other, $this->at, $this->at->modify('+300 seconds')), 'The claims of the others stay.');
    }

    public function testAStoreWithoutClaimsTellsAsBefore(): void
    {
        $store = new PlainCompletionStore();
        $sets = new Sets($this->definitions, $store, new FrozenClock($this->at), new FailingDispatcher(static fn (object $event): bool => true));
        $store->add($this->set);

        try {
            $sets->deliver($this->holder);
            self::fail('The handler fails.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('The handler failed, time 1.', $runtimeException->getMessage());
        }

        self::assertSame(1, $sets->deliver($this->holder));
    }

    public function testACompletionAnotherProcessClaimedIsPassedByUntilItsClaimIsOver(): void
    {
        $store = new InMemoryCompletionStore();
        $clock = new FrozenClock($this->at);
        $events = new RecordingDispatcher();
        $sets = new Sets($this->definitions, $store, $clock, $events);
        $store->add($this->tier);
        $store->add($this->set);
        $store->claimDelivery($this->tier, $this->at, $this->at->modify('+'.Sets::CLAIM_SECONDS.' seconds'));

        self::assertSame(1, $sets->deliver($this->holder));
        self::assertEquals([new SetCompleted($this->set, [])], $events->events);
        self::assertSame([$this->tier], $store->undelivered($this->holder));

        $clock->now = $this->at->modify('+299 seconds');
        self::assertSame(0, $sets->deliver($this->holder));

        $clock->now = $this->at->modify('+300 seconds');
        self::assertSame(1, $sets->deliver($this->holder));
        self::assertInstanceOf(TierReached::class, $events->events[1]);
        self::assertSame([], $store->undelivered($this->holder));
    }

    public function testAClaimLastsItsSecondsFromTheMomentOfTheClock(): void
    {
        $store = new InMemoryCompletionStore();
        $store->add($this->set);

        $events = new RivalClaimDispatcher($store, $this->set, [$this->at->modify('+299 seconds'), $this->at->modify('+300 seconds')]);

        self::assertSame(1, new Sets($this->definitions, $store, new FrozenClock($this->at), $events)->deliver($this->holder));
        self::assertSame([false, true], $events->claimed);
        self::assertSame(300, Sets::CLAIM_SECONDS);
    }

    public function testAHandlerThatFailsGivesTheClaimBackForTheNextAttempt(): void
    {
        $store = new InMemoryCompletionStore();
        $events = new FailingDispatcher(static fn (object $event): bool => $event instanceof TierReached);
        $sets = new Sets($this->definitions, $store, new FrozenClock($this->at), $events);
        $store->add($this->tier);

        try {
            $sets->deliver($this->holder);
            self::fail('The handler fails.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('The handler failed, time 1.', $runtimeException->getMessage());
        }

        self::assertSame(1, $sets->deliver($this->holder));
        self::assertCount(1, $events->delivered);
    }
}
