<?php

declare(strict_types=1);

namespace Tilttek\Handouts\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Handouts\Audience;
use Tilttek\Handouts\Change;
use Tilttek\Handouts\Disclosure;
use Tilttek\Handouts\Exception\HandoutRefused;
use Tilttek\Handouts\Exception\InvalidHandout;
use Tilttek\Handouts\Handouts;
use Tilttek\Handouts\Limits;
use Tilttek\Handouts\Refusal;
use Tilttek\Handouts\StagedReveal;
use Tilttek\Handouts\Store\InMemoryHandoutStore;
use Tilttek\Handouts\Tests\Unit\Fixture\Recorder;
use Tilttek\Handouts\Trigger;
use Tilttek\Handouts\Visible;

#[CoversClass(Handouts::class)]
#[CoversClass(Disclosure::class)]
#[CoversClass(StagedReveal::class)]
#[CoversClass(Visible::class)]
#[CoversClass(InMemoryHandoutStore::class)]
final class TimedRevealTest extends TestCase
{
    private MockClock $clock;

    private InMemoryHandoutStore $store;

    private Recorder $recorder;

    private Handouts $handouts;

    private ResourceReference $runes;

    private ResourceReference $table;

    private ResourceReference $gm;

    private ResourceReference $ada;

    private ResourceReference $bo;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-26 19:00:00', 'UTC');
        $this->store = new InMemoryHandoutStore();
        $this->recorder = new Recorder();
        $this->handouts = new Handouts($this->store, $this->clock, observers: [$this->recorder]);
        $this->runes = ResourceReference::of('handout', '4');
        $this->table = ResourceReference::of('campaign', '3');
        $this->gm = ResourceReference::of('player', '1');
        $this->ada = ResourceReference::of('player', '12');
        $this->bo = ResourceReference::of('player', '13');
        $this->handouts->create($this->runes, $this->table, 'Explosive runes', 'I prepared explosive runes this morning.');
    }

    public function testTheHandoutIsNoLongerServedOnceItsTimeIsUpWithoutAnyOtherCall(): void
    {
        [$disclosure] = $this->handouts->reveal($this->runes, Audience::everyone(), $this->gm, forSeconds: 30);
        self::assertSame('19:00:30', $disclosure->until?->format('H:i:s'));

        $this->clock->sleep(29);
        self::assertTrue($this->handouts->canSee($this->runes, $this->ada));
        self::assertCount(1, $this->handouts->visibleTo($this->table, $this->ada));
        self::assertCount(1, $this->handouts->audience($this->runes));
        $this->handouts->markSeen($this->runes, $this->ada);

        $this->clock->sleep(1);
        self::assertFalse($this->handouts->canSee($this->runes, $this->ada));
        self::assertSame([], $this->handouts->visibleTo($this->table, $this->ada));
        self::assertSame([], $this->handouts->unseen($this->table, $this->bo));
        self::assertSame([], $this->handouts->audience($this->runes));
        self::assertCount(1, $this->handouts->sightings($this->runes));

        $this->expectException(HandoutRefused::class);
        $this->handouts->markSeen($this->runes, $this->bo);
    }

    public function testAPlayerWhoseTimeIsUpStillSeesWhatIsRevealedToEveryone(): void
    {
        $this->handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: 10);
        $this->clock->sleep(5);
        $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 60);

        $visible = $this->handouts->visibleTo($this->table, $this->ada)[0];
        self::assertSame(['19:00:00', '19:01:05'], [$visible->revealedAt->format('H:i:s'), $visible->until?->format('H:i:s')]);

        $this->clock->sleep(5);
        self::assertTrue($this->handouts->canSee($this->runes, $this->ada));
        self::assertSame('19:00:05', $this->handouts->visibleTo($this->table, $this->ada)[0]->revealedAt->format('H:i:s'));
    }

    #[DataProvider('ends')]
    public function testAPlayerSeesTheHandoutUntilTheLastOfItsEnds(?int $toEveryone, ?int $toAda, ?string $until): void
    {
        $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: $toEveryone);
        $this->clock->sleep(1);
        $this->handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: $toAda);

        self::assertSame($until, $this->handouts->visibleTo($this->table, $this->ada)[0]->until?->format('H:i:s'));
    }

    /**
     * @return iterable<string, array{?int, ?int, ?string}>
     */
    public static function ends(): iterable
    {
        yield 'the first later' => [50, 10, '19:00:50'];
        yield 'the second later' => [10, 50, '19:00:51'];
        yield 'the first without an end' => [null, 10, null];
        yield 'the second without an end' => [10, null, null];
        yield 'none' => [null, null, null];
    }

    public function testRevealingAgainReplacesTheTimeLeft(): void
    {
        $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 10);
        $this->handouts->reveal($this->runes, Audience::everyone());

        $this->clock->sleep(10);
        self::assertTrue($this->handouts->canSee($this->runes, $this->ada));
        self::assertSame([], $this->handouts->clearExpired());

        $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 10);
        $this->clock->sleep(10);
        self::assertFalse($this->handouts->canSee($this->runes, $this->ada));
    }

    public function testAStagedRevealCountsItsTimeFromItsRelease(): void
    {
        [$staged] = $this->handouts->stage($this->runes, Audience::everyone(), Trigger::cue('book.opened'), $this->gm, forSeconds: 20);
        self::assertSame(20, $staged->forSeconds);

        $this->clock->sleep(600);
        self::assertSame('19:10:20', $this->handouts->cue($this->table, 'book.opened')[0]->until?->format('H:i:s'));

        $this->handouts->stage($this->runes, Audience::everyone(), Trigger::at($this->clock->now()));
        self::assertNull($this->handouts->releaseDue()[0]->until);
    }

    public function testRevealsWhoseTimeIsUpAreClearedAndToldOnce(): void
    {
        $this->handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: 20);
        $this->handouts->reveal($this->runes, Audience::players($this->bo), forSeconds: 10);
        $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 21);

        $this->clock->sleep(20);
        self::assertSame(['player:13', 'player:12'], $this->keys($this->handouts->clearExpired($this->gm)));
        self::assertSame(['*'], $this->keys($this->store->disclosures('handout:4')));
        self::assertSame([], $this->handouts->clearExpired());

        $told = \array_slice($this->recorder->changes, -2);
        self::assertSame([Change::Expired, 'player:13', 'player:1'], [$told[0]->change, $told[0]->player, $told[0]->by]);
        self::assertSame([Change::Expired, 'player:12'], [$told[1]->change, $told[1]->player]);
    }

    public function testTheAudienceLeavesOutTheRevealsWhoseTimeIsUp(): void
    {
        $this->handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: 5);
        $this->handouts->reveal($this->runes, Audience::players($this->bo));

        $this->clock->sleep(5);

        self::assertSame('player:13', $this->handouts->audience($this->runes)[0]->key());
    }

    public function testRevealsAreClearedInBatches(): void
    {
        $handouts = new Handouts($this->store, $this->clock, new Limits(releaseBatch: 2));
        $map = ResourceReference::of('handout', '3');
        $handouts->create($map, $this->table, 'Map', 'A map.');
        $handouts->reveal($this->runes, Audience::players($this->bo, $this->ada), forSeconds: 5);
        $handouts->reveal($map, Audience::players($this->bo), forSeconds: 5);

        $this->clock->sleep(5);

        $first = $handouts->clearExpired();
        self::assertSame(['handout:3 player:13', 'handout:4 player:12'], array_map(static fn (Disclosure $disclosure): string => $disclosure->handout->toString().' '.$disclosure->key(), $first));
        self::assertSame(['player:13'], $this->keys($handouts->clearExpired()));
    }

    public function testRevealsWhoseTimeIsUpLeaveTheirRoom(): void
    {
        $handouts = new Handouts($this->store, $this->clock, new Limits(audiencePerHandout: 1));
        $handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: 5);
        $handouts->stage($this->runes, Audience::players($this->bo), Trigger::cue('now'));

        try {
            $handouts->reveal($this->runes, Audience::players($this->bo));
            self::fail('The handout is revealed to one audience already.');
        } catch (HandoutRefused $handoutRefused) {
            self::assertSame(Refusal::TooManyRevealed, $handoutRefused->refusal);
        }

        $this->clock->sleep(5);
        self::assertSame(['player:13'], $this->keys($handouts->cue($this->table, 'now')));

        $handouts->conceal($this->runes, Audience::players($this->bo));
        self::assertSame(['player:13'], $this->keys($handouts->reveal($this->runes, Audience::players($this->bo))));
    }

    public function testAnExpiredRevealOfTheSameAudienceDoesNotPassTheLimitOnRelease(): void
    {
        $handouts = new Handouts($this->store, $this->clock, new Limits(audiencePerHandout: 1));
        $handouts->reveal($this->runes, Audience::players($this->ada), forSeconds: 5);
        $handouts->stage($this->runes, Audience::players($this->ada), Trigger::cue('now'));

        $this->clock->sleep(5);
        $this->store->removeStaged('handout:4', '*');
        $handouts->reveal($this->runes, Audience::everyone());

        self::assertSame([], $handouts->cue($this->table, 'now'));
        self::assertNotInstanceOf(StagedReveal::class, $this->store->staged('handout:4', 'player:12'));
    }

    public function testTheTimeIsBounded(): void
    {
        self::assertSame('19:00:01', $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 1)[0]->until?->format('H:i:s'));
        self::assertSame('2027-01-25', $this->handouts->reveal($this->runes, Audience::everyone(), forSeconds: 2_592_000)[0]->until?->format('Y-m-d'));
    }

    /**
     * @param Closure(Handouts, ResourceReference): mixed $act
     */
    #[DataProvider('badTimes')]
    public function testATimeOutOfBoundsIsRefused(Closure $act, int $seconds): void
    {
        try {
            $act($this->handouts, $this->runes);
            self::fail('The time is out of bounds.');
        } catch (InvalidHandout $invalidHandout) {
            self::assertSame(\sprintf('A reveal of a limited time lasts 1 to 2592000 seconds; %d is not.', $seconds), $invalidHandout->getMessage());
        }

        self::assertSame([], $this->handouts->audience($this->runes));
        self::assertSame([], $this->handouts->staged($this->runes));
    }

    /**
     * @return iterable<string, array{Closure(Handouts, ResourceReference): mixed, int}>
     */
    public static function badTimes(): iterable
    {
        yield 'no second' => [static fn (Handouts $handouts, ResourceReference $handout): array => $handouts->reveal($handout, Audience::everyone(), forSeconds: 0), 0];
        yield 'too long' => [static fn (Handouts $handouts, ResourceReference $handout): array => $handouts->reveal($handout, Audience::everyone(), forSeconds: 2_592_001), 2_592_001];
        yield 'staged' => [static fn (Handouts $handouts, ResourceReference $handout): array => $handouts->stage($handout, Audience::everyone(), Trigger::cue('now'), forSeconds: 0), 0];
    }

    public function testTheTimeLastsAcrossAChangeOfTime(): void
    {
        $clock = new MockClock('2026-11-01 00:59:50', 'America/Toronto');
        $handouts = new Handouts($this->store, $clock);

        $until = $handouts->reveal($this->runes, Audience::everyone(), forSeconds: 3_620)[0]->until;

        self::assertSame(3_620, (int) $until?->getTimestamp() - $clock->now()->getTimestamp());
    }

    public function testARevealWithoutAnEndIsNeverOver(): void
    {
        self::assertFalse(new Disclosure($this->runes, $this->table, null, 1, new DateTimeImmutable('2020-01-01'))->isOver(new DateTimeImmutable('2099-01-01')));
    }

    /**
     * @param list<Disclosure> $disclosures
     *
     * @return list<string>
     */
    private function keys(array $disclosures): array
    {
        return array_map(static fn (Disclosure $disclosure): string => $disclosure->key(), $disclosures);
    }
}
