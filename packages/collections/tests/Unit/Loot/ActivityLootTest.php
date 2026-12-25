<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Loot;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Entry;
use Tilttek\Activity\EntryKind;
use Tilttek\Activity\Verb;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\CopyMove;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Loot\ActivityLoot;
use Tilttek\Collections\Loot\InMemoryLootStore;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootProjection;
use Tilttek\Collections\Loot\LootRule;
use Tilttek\Collections\MemberData;
use Tilttek\Collections\Source;
use Tilttek\Collections\Tests\Unit\Fixture\Kit;
use Tilttek\Collections\Tests\Unit\Fixture\RacingLootStore;

/**
 * The loot of the activity: a published chance per verb, a cap per member and day, and a draw anyone can replay.
 */
#[CoversClass(ActivityLoot::class)]
#[CoversClass(LootRule::class)]
#[CoversClass(LootDrop::class)]
#[CoversClass(LootProjection::class)]
#[CoversClass(MemberData::class)]
final class ActivityLootTest extends TestCase
{
    private const string SALT = 'a-salt-of-sixteen-bytes';

    private Kit $kit;

    private InMemoryLootStore $drops;

    #[Override]
    protected function setUp(): void
    {
        $this->kit = Kit::standard();
        $this->drops = new InMemoryLootStore();
    }

    public function testAnActivityOfAVerbARuleNamesDropsAnItemOnce(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000, ['crew'])]);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');

        $drop = $loot->roll($activity) ?? self::fail('Nothing dropped.');

        self::assertSame(['a1', 'member:1', '2026-12-12', 'quest.completed', $loot->seed('a1')], [$drop->activity, $drop->member->toString(), $drop->day, $drop->verb, $drop->seed]);
        self::assertContains($drop->item, ['deckhand', 'pirate', 'captain']);
        $copy = $this->kit->collections->copy($drop->copy);
        self::assertSame([$drop->item, Source::Loot, 'member:1', false], [$copy->item, $copy->source, $copy->owner->toString(), $copy->foil]);
        self::assertSame($activity->occurredAt->getTimestamp(), $copy->acquiredAt->getTimestamp());

        self::assertEquals($drop, $loot->roll($activity));
        self::assertCount(1, $this->kit->collections->copiesOf($activity->member));
        self::assertTrue($loot->verify($drop));
        self::assertTrue($loot->verify($drop, self::SALT));
    }

    public function testARebuildKeepsTheItemOfATradedDropWhenTheDrawChanged(): void
    {
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');
        $drop = $this->loot([new LootRule('quest.completed', 10_000, ['crew'])])->roll($activity) ?? self::fail('Nothing dropped.');
        $this->kit->collections->move([new CopyMove($drop->copy, $activity->member, Kit::ref('member:2'))]);

        foreach (['another item' => new LootRule('quest.completed', 10_000, ['ember']), 'nothing' => new LootRule('quest.completed', 1, ['crew'])] as $drawn => $rule) {
            $loot = $this->loot([$rule]);

            self::assertSame(1, $loot->forget(null));
            self::assertEquals($drop, $loot->roll($activity), $drawn);
            self::assertSame([], $this->kit->collections->copiesOf($activity->member), $drawn);
            self::assertCount(1, $this->kit->collections->copiesOf(Kit::ref('member:2')), $drawn);
        }
    }

    public function testAnActivityNoRuleNamesDropsNothing(): void
    {
        $loot = $this->loot([new LootRule('quest.*', 10_000)]);

        self::assertNull($loot->roll($this->activity('a1', 'member:1', 'page.viewed', '2026-12-12 12:00:00 UTC')));
        self::assertNotNull($loot->roll($this->activity('a2', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')));
        self::assertNull($loot->ruleFor(Verb::fromString('page.viewed')));
    }

    public function testTheFirstRuleThatNamesTheVerbIsItsOwn(): void
    {
        $first = new LootRule('quest.completed', 1);
        $loot = $this->loot([$first, new LootRule('quest.*', 10_000)]);

        self::assertSame($first, $loot->ruleFor(Verb::fromString('quest.completed')));
        self::assertSame([$first, $loot->rules()[1]], $loot->rules());
    }

    public function testTheDropsFollowThePublishedChance(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 2_500)], cap: 100);
        $dropped = 0;

        for ($activity = 1; $activity <= 400; ++$activity) {
            $member = 'member:'.$activity;
            $dropped += $loot->roll($this->activity('a'.$activity, $member, 'quest.completed', '2026-12-12 12:00:00 UTC')) instanceof LootDrop ? 1 : 0;
        }

        // 400 activities at one chance in four: 100 expected, the bounds about five standard deviations away.
        self::assertGreaterThan(55, $dropped);
        self::assertLessThan(145, $dropped);
        self::assertSame(0.25, $loot->rules()[0]->probability());
    }

    public function testAMemberDropsAtMostTheCapEachDayOfTheLootsTimezone(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)], cap: 2, timezone: 'America/Toronto');

        self::assertNotNull($loot->roll($this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')));
        self::assertNotNull($loot->roll($this->activity('a2', 'member:2', 'quest.completed', '2026-12-12 14:00:00 UTC')));

        $evening = $loot->roll($this->activity('a3', 'member:1', 'quest.completed', '2026-12-13 04:00:00 UTC')) ?? self::fail('Nothing dropped.');
        self::assertSame('2026-12-12', $evening->day);
        self::assertNull($loot->roll($this->activity('a4', 'member:1', 'quest.completed', '2026-12-13 04:30:00 UTC')));
        self::assertNull($this->drops->find('a4'));
        self::assertNotNull($loot->roll($this->activity('a5', 'member:1', 'quest.completed', '2026-12-13 05:00:00 UTC')));
        self::assertSame(1, $this->drops->countOn(Kit::ref('member:1'), '2026-12-13'));
    }

    public function testADrawIsTheSameForAnyoneHoldingTheSalt(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)]);
        $drop = $loot->roll($this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')) ?? self::fail('Nothing dropped.');
        $elsewhere = new ActivityLoot(Kit::standard()->collections, new InMemoryLootStore(), [new LootRule('quest.completed', 10_000)], 3, self::SALT);

        self::assertSame(hash('sha256', self::SALT), $loot->commitment());
        self::assertTrue($elsewhere->verify($drop));
        self::assertFalse($loot->verify($drop, 'another-salt-of-sixteen'));
        self::assertFalse($loot->verify(new LootDrop($drop->activity, $drop->member, $drop->day, $drop->verb, 'deckhand' === $drop->item ? 'pirate' : 'deckhand', $drop->seed, $drop->copy, $drop->droppedAt)));
        self::assertFalse($loot->verify(new LootDrop($drop->activity, $drop->member, $drop->day, 'page.viewed', $drop->item, $drop->seed, $drop->copy, $drop->droppedAt)));
        self::assertFalse($this->loot([new LootRule('quest.completed', 1)])->verify($drop));
    }

    public function testADropLostToAnotherProcessReturnsTheWinner(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)]);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');
        $winner = new LootDrop('a1', $activity->member, '2026-12-12', 'quest.completed', 'pirate', $loot->seed('a1'), 'winner', $activity->occurredAt);
        $racing = new RacingLootStore($winner);

        self::assertSame($winner, new ActivityLoot($this->kit->collections, $racing, [new LootRule('quest.completed', 10_000)], 3, self::SALT)->roll($activity));
        self::assertSame([], $this->kit->collections->copiesOf($activity->member));
    }

    public function testTheProjectionRollsTakesBackAndForgets(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000), new LootRule('forum.*', 10_000)]);
        $projection = new LootProjection($loot);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');

        self::assertSame(LootProjection::NAME, $projection->name());
        self::assertSame('custom', new LootProjection($loot, 'custom')->name());
        self::assertTrue($projection->filter()->matches($this->activity('x', 'member:1', 'forum.posted', '2026-12-12 12:00:00 UTC')));
        self::assertFalse($projection->filter()->matches($this->activity('x', 'member:1', 'page.viewed', '2026-12-12 12:00:00 UTC')));

        $projection->apply(new Entry(1, EntryKind::Recorded, $activity, $activity->occurredAt));
        self::assertCount(1, $this->kit->collections->copiesOf($activity->member));

        $projection->apply(new Entry(2, EntryKind::Cancelled, $activity, $activity->occurredAt));
        self::assertSame([], $this->kit->collections->copiesOf($activity->member));
        self::assertNotNull($this->drops->find('a1'));

        $projection->apply(new Entry(1, EntryKind::Recorded, $activity, $activity->occurredAt));
        $projection->reset(new DateTimeImmutable('2026-12-12 13:00:00 UTC'));
        self::assertNotNull($this->drops->find('a1'));
        $projection->reset(null);
        self::assertNull($this->drops->find('a1'));
        self::assertSame([], $this->kit->collections->copiesOf($activity->member));
    }

    public function testAMembersDropsLeaveWithTheirData(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)]);
        $drop = $loot->roll($this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')) ?? self::fail('Nothing dropped.');
        $data = new MemberData($this->kit->copies, $this->kit->completions, $this->kit->openings, $this->kit->choices, $this->drops);

        self::assertSame([$drop->toArray()], $data->export(Kit::ref('member:1'))['drops']);
        self::assertSame(1, $data->erase(Kit::ref('member:1'))->drops);
        self::assertSame([], $this->drops->ofMember(Kit::ref('member:1')));
    }

    /**
     * @return iterable<string, array{list<LootRule>, int, string, string}>
     */
    public static function wrongLoot(): iterable
    {
        $rule = new LootRule('quest.completed', 1);

        yield 'no rule' => [[], 1, self::SALT, 'The loot of the activity has 1 to 100 rules.'];
        yield 'too many rules' => [array_fill(0, 101, $rule), 1, self::SALT, 'The loot of the activity has 1 to 100 rules.'];
        yield 'no cap' => [[$rule], 0, self::SALT, 'The loot of the activity drops 1 to 100 items per member and day; 0 is not.'];
        yield 'too high a cap' => [[$rule], 101, self::SALT, 'The loot of the activity drops 1 to 100 items per member and day; 101 is not.'];
        yield 'short salt' => [[$rule], 1, str_repeat('s', 15), 'The salt of the loot is a secret of at least 16 bytes.'];
    }

    /**
     * @param list<LootRule> $rules
     */
    #[DataProvider('wrongLoot')]
    public function testAWrongLootIsRefused(array $rules, int $cap, string $salt, string $message): void
    {
        $this->expectException(InvalidCollection::class);
        $this->expectExceptionMessageIsOrContains($message);

        new ActivityLoot($this->kit->collections, $this->drops, $rules, $cap, $salt);
    }

    public function testTheBoundsOfALootAreAccepted(): void
    {
        $loot = new ActivityLoot($this->kit->collections, $this->drops, array_fill(0, 100, new LootRule('quest.completed', 1)), 100, str_repeat('s', 16));

        self::assertSame([100, 'UTC'], [$loot->dailyCap, $loot->timezone->getName()]);
        self::assertSame(1, new ActivityLoot($this->kit->collections, $this->drops, [new LootRule('quest.completed', 1)], 1, str_repeat('s', 16))->dailyCap);
    }

    /**
     * @param list<LootRule> $rules
     */
    private function loot(array $rules, int $cap = 3, string $timezone = 'UTC'): ActivityLoot
    {
        return new ActivityLoot($this->kit->collections, $this->drops, $rules, $cap, self::SALT, new DateTimeZone($timezone));
    }

    private function activity(string $key, string $member, string $verb, string $at): Activity
    {
        return Activity::of($key, $member, $verb, new DateTimeImmutable($at));
    }

    public function testADropIsAtTheChanceBoundOfItsDraw(): void
    {
        $randomizer = new Randomizer(new Xoshiro256StarStar(hash_hmac('sha256', 'a1', self::SALT, true)));
        $draw = $randomizer->getInt(1, 10_000);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');

        if ($draw > 1) {
            self::assertNull($this->loot([new LootRule('quest.completed', $draw - 1)])->roll($activity));
        }

        $drop = $this->loot([new LootRule('quest.completed', $draw)])->roll($activity) ?? self::fail('Nothing dropped.');
        $odds = $this->kit->collections->catalog->catalog()->odds();
        self::assertSame($odds->draw($randomizer)->code, $drop->item);
        self::assertSame($drop->copy, $this->kit->copies->given(CollectionKey::internal('loot/'.hash('sha256', 'a1')))?->id);
    }

    public function testTheOddsOfARuleAreThoseOfItsSetsAndWeights(): void
    {
        $rule = new LootRule('quest.completed', 1, ['crew'], ['common' => 1, 'rare' => 1]);

        self::assertSame(['deckhand' => 0.5, 'pirate' => 0.5], $this->loot([$rule])->odds($rule)->itemOdds());
    }

    public function testADropMadeIsReturnedEvenOnceTheCapIsReached(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)], cap: 1);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');
        $drop = $loot->roll($activity);

        self::assertNotNull($drop);
        self::assertEquals($drop, $loot->roll($activity));
    }

    public function testForgettingRemovesTheDropsAndTheirCopies(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)]);
        $drop = $loot->roll($this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')) ?? self::fail('Nothing dropped.');

        self::assertSame(1, $loot->forget(null));
        self::assertNull($this->drops->find('a1'));
        self::assertNull($this->kit->copies->find($drop->copy));
    }

    public function testADropReplayedNamesTheCopyThatWasTradedAway(): void
    {
        $loot = $this->loot([new LootRule('quest.completed', 10_000)]);
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');
        $drop = $loot->roll($activity) ?? self::fail('Nothing dropped.');
        $this->kit->collections->move([new CopyMove($drop->copy, Kit::ref('member:1'), Kit::ref('member:2'))]);
        $loot->forget(null);

        $replayed = $loot->roll($this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC')) ?? self::fail('Nothing dropped.');
        self::assertSame($drop->copy, $replayed->copy);
        self::assertSame([], $this->kit->collections->copiesOf(Kit::ref('member:1')));
    }

    public function testTheCancellationOfAnActivityThatNeverDroppedGivesNothing(): void
    {
        $activity = $this->activity('a1', 'member:1', 'quest.completed', '2026-12-12 12:00:00 UTC');

        new LootProjection($this->loot([new LootRule('quest.completed', 10_000)]))->apply(new Entry(1, EntryKind::Cancelled, $activity, $activity->occurredAt));

        self::assertSame([], $this->kit->collections->copiesOf($activity->member));
        self::assertNull($this->drops->find('a1'));
    }
}
