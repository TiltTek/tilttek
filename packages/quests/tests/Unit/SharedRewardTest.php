<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Progress\ProgressCalculator;
use Tilttek\Quests\Progress\QuestProgress;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\QuestReader;
use Tilttek\Quests\Reward;
use Tilttek\Quests\Reward\LargestRemainder;
use Tilttek\Quests\Reward\Share;
use Tilttek\Quests\Reward\Split;
use Tilttek\Quests\Tests\Unit\Fixture\Kit;

#[CoversClass(LargestRemainder::class)]
#[CoversClass(Share::class)]
#[CoversClass(Split::class)]
#[CoversClass(Reward::class)]
#[CoversClass(QuestCompleted::class)]
#[CoversClass(QuestReader::class)]
#[CoversClass(ProgressCalculator::class)]
#[CoversClass(QuestProgress::class)]
final class SharedRewardTest extends TestCase
{
    public function testSevenTokensGoFourTwoAndOneAndTheLastToTheLargestRemainder(): void
    {
        $shares = LargestRemainder::share(7, [self::weight('team:a', 5), self::weight('team:b', 3), self::weight('team:c', 2)]);

        self::assertSame([
            ['member' => 'team:a', 'amount' => 4, 'numerator' => 35, 'denominator' => 10, 'by_remainder' => true],
            ['member' => 'team:b', 'amount' => 2, 'numerator' => 21, 'denominator' => 10, 'by_remainder' => false],
            ['member' => 'team:c', 'amount' => 1, 'numerator' => 14, 'denominator' => 10, 'by_remainder' => false],
        ], array_map(static fn (Share $share): array => $share->toArray(), $shares));
        self::assertSame(5, $shares[0]->remainder());
    }

    public function testEqualRemaindersGoInTheOrderOfTheWeights(): void
    {
        self::assertSame([2, 1, 1], self::amounts(LargestRemainder::share(4, [self::weight('m:b', 1), self::weight('m:a', 1), self::weight('m:c', 1)])));
        self::assertSame([1, 1, 0], self::amounts(LargestRemainder::share(2, [self::weight('m:b', 1), self::weight('m:a', 1), self::weight('m:c', 1)])));
        self::assertSame([3, 0], self::amounts(LargestRemainder::share(3, [self::weight('m:a', 4), self::weight('m:b', 0)])));
        self::assertSame([2, 1], self::amounts(LargestRemainder::share(3, [self::weight('m:a', 0), self::weight('m:b', 0)])));
        self::assertSame([], LargestRemainder::share(3, []));
    }

    public function testHugeWeightsAreScaledDownTogether(): void
    {
        $shares = LargestRemainder::share(1_000_000_000, [self::weight('m:a', \PHP_INT_MAX - 1), self::weight('m:b', \PHP_INT_MAX - 1), self::weight('m:c', 1)]);

        self::assertSame([500_000_000, 500_000_000, 0], self::amounts($shares));
        self::assertLessThanOrEqual(intdiv(\PHP_INT_MAX, 1_000_000_000), $shares[0]->denominator);
        self::assertSame([5, 5], self::amounts(LargestRemainder::share(10, [self::weight('m:a', \PHP_INT_MAX), self::weight('m:b', \PHP_INT_MAX)])));
    }

    public function testWeightsAreScaledOnlyWhenTheyWouldOverflow(): void
    {
        $half = intdiv(\PHP_INT_MAX, 2);
        $even = LargestRemainder::share(1, [self::weight('m:a', $half), self::weight('m:b', $half)]);

        self::assertSame([$half, $half], array_map(static fn (Share $share): int => $share->numerator, $even));
        self::assertSame(2 * $half, $even[0]->denominator);

        $scaled = LargestRemainder::share(1, [self::weight('m:a', $half), self::weight('m:b', $half), self::weight('m:c', $half)]);

        self::assertSame([1, 0, 0], self::amounts($scaled));
        self::assertSame(intdiv($half, 2), $scaled[0]->numerator);
        self::assertSame(3 * intdiv($half, 2), $scaled[0]->denominator);
        self::assertSame([0, 0], self::amounts(LargestRemainder::share(0, [self::weight('m:a', 1), self::weight('m:b', 2)])));
    }

    public function testAMemberWhoseActivityBroughtNothingReceivesNothing(): void
    {
        $quest = new QuestReader()->read('q', ['kind' => 'community', 'steps' => [['verbs' => ['game.played']]]]);
        $completion = new Completion('q', '', Completion::community('q'), new DateTimeImmutable('2026-11-01 12:00 UTC'), 'g');
        $completed = new QuestCompleted($quest, $completion, [Kit::ref('member:a'), Kit::ref('member:b')], ['member:a' => ['value' => 1, 'since' => new DateTimeImmutable('2026-11-01 11:00 UTC')]]);

        self::assertSame(['member:a' => 3, 'member:b' => 0], self::byMember($completed->shares(new Reward('points', 'tokens', 3, Split::Reference))));

        $whole = $completed->shares(new Reward('points', 'xp', 3))[0];
        self::assertSame(['member' => 'member:a', 'amount' => 3, 'numerator' => 3, 'denominator' => 1, 'by_remainder' => false], $whole->toArray());
    }

    public function testACommunityChallengeSharesItsPotByContribution(): void
    {
        $kit = Kit::of(['drive' => ['kind' => 'community', 'steps' => [['verbs' => ['book.read'], 'total' => 10]], 'rewards' => [
            ['kind' => 'points', 'code' => 'tokens', 'amount' => 7, 'split' => 'earliest'],
            ['kind' => 'badge', 'code' => 'reader'],
        ]]]);
        $kit->record('r1', 'member:3', 'book.read', '2026-11-01 09:00', 2);
        $kit->record('r2', 'member:1', 'book.read', '2026-11-01 10:00', 5);
        $kit->record('r3', 'member:2', 'book.read', '2026-11-01 11:00', 1);
        $kit->record('r4', 'member:2', 'book.read', '2026-11-01 11:30', 2);

        $completed = $kit->recorder->completed[0];
        [$tokens, $badge] = $completed->rewards();

        self::assertSame(['member:1' => 5, 'member:2' => 3, 'member:3' => 2], array_map(static fn (array $contributor): int => $contributor['value'], $completed->contributors));
        self::assertEquals(new DateTimeImmutable('2026-11-01 09:00 UTC'), $completed->contributors['member:3']['since']);
        self::assertSame(['member:3' => 1, 'member:1' => 4, 'member:2' => 2], self::byMember($completed->shares($tokens)));
        self::assertSame(['member:1' => 1, 'member:2' => 1, 'member:3' => 1], self::byMember($completed->shares($badge)));
    }

    public function testTheSplitBreaksTiesAsTheClubAnnounced(): void
    {
        $quest = new QuestReader()->read('q', ['kind' => 'community', 'steps' => [['verbs' => ['game.played']]]]);
        $completion = new Completion('q', '', Completion::community('q'), new DateTimeImmutable('2026-11-01 12:00 UTC'), 'g');
        $contributors = [
            'member:a' => ['value' => 1, 'since' => new DateTimeImmutable('2026-11-01 11:00 UTC')],
            'member:b' => ['value' => 1, 'since' => new DateTimeImmutable('2026-11-01 10:00 UTC')],
        ];
        $completed = new QuestCompleted($quest, $completion, [Kit::ref('member:a'), Kit::ref('member:b'), Kit::ref('member:c')], $contributors);

        self::assertSame(['member:b' => 1, 'member:a' => 0, 'member:c' => 0], self::byMember($completed->shares(new Reward('points', 'tokens', 1, Split::Earliest))));
        self::assertSame(['member:a' => 1, 'member:b' => 0, 'member:c' => 0], self::byMember($completed->shares(new Reward('points', 'tokens', 1, Split::Reference))));

        $late = new QuestCompleted($quest, $completion, [Kit::ref('member:c'), Kit::ref('member:a')], ['member:a' => $contributors['member:a']]);
        self::assertSame(['member:a', 'member:c'], array_keys(self::byMember($late->shares(new Reward('points', 'tokens', 1, Split::Earliest)))));
        $unknown = new QuestCompleted($quest, $completion, [Kit::ref('member:d'), Kit::ref('member:c')]);
        self::assertSame(['member:c', 'member:d'], array_keys(self::byMember($unknown->shares(new Reward('points', 'tokens', 1, Split::Earliest)))));
    }

    public function testTheSplitIsReadAndWritten(): void
    {
        $quest = new QuestReader()->read('q', ['steps' => [['verbs' => ['game.played']]], 'rewards' => [['kind' => 'points', 'code' => 'tokens', 'amount' => 7, 'split' => 'reference'], ['kind' => 'badge', 'code' => 'b']]]);

        self::assertSame(['kind' => 'points', 'code' => 'tokens', 'amount' => 7, 'split' => 'reference'], $quest->rewards[0]->toArray());
        self::assertSame(['kind' => 'badge', 'code' => 'b', 'amount' => 1], $quest->rewards[1]->toArray());

        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains('A reward of "q" is split by earliest or reference.');
        new QuestReader()->read('q', ['steps' => [['verbs' => ['game.played']]], 'rewards' => [['kind' => 'points', 'code' => 'tokens', 'split' => 'evenly']]]);
    }

    /**
     * @return array{member: ResourceReference, weight: int}
     */
    private static function weight(string $member, int $weight): array
    {
        return ['member' => Kit::ref($member), 'weight' => $weight];
    }

    /**
     * @param list<Share> $shares
     *
     * @return list<int>
     */
    private static function amounts(array $shares): array
    {
        return array_map(static fn (Share $share): int => $share->amount, $shares);
    }

    /**
     * @param list<Share> $shares
     *
     * @return array<string, int>
     */
    private static function byMember(array $shares): array
    {
        $amounts = [];

        foreach ($shares as $share) {
            $amounts[$share->member->toString()] = $share->amount;
        }

        return $amounts;
    }
}
