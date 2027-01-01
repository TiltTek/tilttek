<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateInterval;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badge;
use Tilttek\Badges\BadgeSet;
use Tilttek\Badges\Criterion\Manual;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Profile;
use Tilttek\Badges\Progress;
use Tilttek\Badges\Rarity;
use Tilttek\Badges\RarityScale;
use Tilttek\Badges\Standing;
use Tilttek\Badges\Tier;
use Tilttek\Sets\Reward;
use Tilttek\Sets\Tier as SetTier;

#[CoversClass(Tier::class)]
#[CoversClass(Progress::class)]
#[CoversClass(Badge::class)]
#[CoversClass(Award::class)]
#[CoversClass(Profile::class)]
#[CoversClass(Standing::class)]
#[CoversClass(BadgeSet::class)]
#[CoversClass(Rarity::class)]
#[CoversClass(RarityScale::class)]
final class ValuesTest extends TestCase
{
    public function testATier(): void
    {
        $tier = new Tier('commenter', 1);
        self::assertSame(['commenter', 1], [$tier->series, $tier->rank]);
        self::assertSame(64, \strlen(new Tier('a'.str_repeat('b', 63), 3)->series));
    }

    public function testATierSeriesIsNamed(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('"Gold" is not a series name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'));
        new Tier('Gold', 1);
    }

    public function testATierSeriesEndsWithTheName(): void
    {
        $this->expectException(InvalidBadge::class);
        new Tier("gold\n", 1);
    }

    public function testATierSeriesHasALimit(): void
    {
        $this->expectException(InvalidBadge::class);
        new Tier('a'.str_repeat('b', 64), 1);
    }

    public function testATierRankStartsAtOne(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The rank of a tier starts at 1; 0 is not one.'));
        new Tier('commenter', 0);
    }

    public function testAProgress(): void
    {
        $progress = new Progress(7, 10);
        self::assertFalse($progress->isReached());
        self::assertSame(7, $progress->shown());
        self::assertSame(0, $progress->times(true));
        self::assertSame(0, $progress->times(false));

        $reached = new Progress(10, 10);
        self::assertTrue($reached->isReached());
        self::assertSame(10, $reached->shown());
        self::assertSame(1, $reached->times(false));

        $passed = new Progress(23, 10);
        self::assertSame(10, $passed->shown());
        self::assertSame(2, $passed->times(true));
        self::assertSame(1, $passed->times(false));
        self::assertSame(0, new Progress(0, 1)->current);
    }

    public function testAProgressIsNeverNegative(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('A progress is never negative; -1 is.'));
        new Progress(-1, 1);
    }

    public function testAProgressHasATarget(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The target of a progress is at least 1; 0 is not.'));
        new Progress(0, 0);
    }

    public function testABadge(): void
    {
        $badge = new Badge('commenter.gold', 'badges.commenter.gold', new Manual());
        self::assertSame('', $badge->description);
        self::assertNull($badge->image);
        self::assertFalse($badge->repeatable);
        self::assertFalse($badge->hidden);
        self::assertFalse($badge->revocable);
        self::assertNull($badge->tier);
        self::assertNull($badge->set);
        self::assertFalse($badge->archived);
        self::assertFalse($badge->draft);
        self::assertTrue($badge->isPublished());
        self::assertSame(255, mb_strlen(new Badge('a', str_repeat('é', 255), new Manual(), str_repeat('é', 1020))->name));
    }

    public function testABadgeCodeIsChecked(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('"Gold" is not a badge code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'));
        new Badge('Gold', 'Gold', new Manual());
    }

    public function testABadgeCodeEndsWithTheCode(): void
    {
        $this->expectException(InvalidBadge::class);
        new Badge("gold\n", 'Gold', new Manual());
    }

    public function testABadgeCodeHasALimit(): void
    {
        self::assertSame(64, \strlen(new Badge('a'.str_repeat('b', 63), 'Gold', new Manual())->code));
        $this->expectException(InvalidBadge::class);
        new Badge('a'.str_repeat('b', 64), 'Gold', new Manual());
    }

    public function testABadgeHasAName(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The name of the badge "gold" is 1 to 255 characters.'));
        new Badge('gold', '  ', new Manual());
    }

    public function testABadgeNameHasALimit(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The name of the badge "gold" is 1 to 255 characters.'));
        new Badge('gold', str_repeat('é', 256), new Manual());
    }

    public function testABadgeDescriptionHasALimit(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The description of the badge "gold" is at most 1020 characters.'));
        new Badge('gold', 'Gold', new Manual(), str_repeat('é', 1021));
    }

    public function testAnAward(): void
    {
        $award = new Award('gold', ResourceReference::of('member', '1'), 2, new DateTimeImmutable('2026-11-07 10:00:00 America/Toronto'), 'game:1', true);
        self::assertSame(['badge' => 'gold', 'member' => 'member:1', 'number' => 2, 'awarded_at' => '2026-11-07T10:00:00-05:00', 'cause' => 'game:1', 'manual' => true], $award->toArray());

        $plain = new Award('gold', ResourceReference::of('member', '1'), 1, new DateTimeImmutable('2026-11-07 10:00:00 UTC'), str_repeat('k', 255));
        self::assertFalse($plain->manual);
        self::assertNull(new Award('gold', ResourceReference::of('member', '1'), 1, new DateTimeImmutable())->cause);
    }

    public function testTheOccurrenceOfAnAwardTellsItFromTheNextOne(): void
    {
        $member = ResourceReference::of('member', '1');
        $at = new DateTimeImmutable('2026-11-07 10:00:00 UTC');
        $occurrence = new Award('gold', $member, 1, $at, 'game:1')->occurrence();

        self::assertSame('gold#1@'.substr(hash('sha256', "1794045600\ngame:1"), 0, 16), $occurrence);
        // A database keeps the moment to the second, in UTC.
        self::assertSame($occurrence, new Award('gold', $member, 1, new DateTimeImmutable('2026-11-07 05:00:00.75 America/Toronto'), 'game:1')->occurrence());

        $others = [
            new Award('gold', $member, 1, $at, 'game:2')->occurrence(),
            new Award('gold', $member, 1, $at)->occurrence(),
            new Award('gold', $member, 1, $at->add(new DateInterval('PT1S')), 'game:1')->occurrence(),
            new Award('gold', $member, 2, $at, 'game:1')->occurrence(),
            new Award('silver', $member, 1, $at, 'game:1')->occurrence(),
        ];
        self::assertCount(6, array_unique([$occurrence, ...$others]));
    }

    public function testAnAwardNumberStartsAtOne(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The number of an award starts at 1; 0 is not one.'));
        new Award('gold', ResourceReference::of('member', '1'), 0, new DateTimeImmutable());
    }

    public function testAnAwardCauseIsNotEmpty(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The cause of an award is 1 to 255 bytes; this one is 0.'));
        new Award('gold', ResourceReference::of('member', '1'), 1, new DateTimeImmutable(), '');
    }

    public function testAnAwardCauseHasALimit(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The cause of an award is 1 to 255 bytes; this one is 256.'));
        new Award('gold', ResourceReference::of('member', '1'), 1, new DateTimeImmutable(), str_repeat('k', 256));
    }

    public function testAProfile(): void
    {
        $member = ResourceReference::of('member', '1');
        $profile = new Profile($member);
        self::assertTrue($profile->isEmpty());
        self::assertSame([[], [], null], [$profile->shown, $profile->featured, $profile->title]);

        $shown = $profile->show('gold')->show('silver')->show('gold');
        self::assertSame(['gold', 'silver'], $shown->shown);
        self::assertTrue($shown->shows('gold'));
        self::assertFalse($shown->shows('bronze'));
        self::assertFalse($shown->isEmpty());
        self::assertSame($member, $shown->member);

        $featured = $shown->feature(['bronze', 'gold']);
        self::assertSame(['gold', 'silver', 'bronze'], $featured->shown);
        self::assertSame(['bronze', 'gold'], $featured->featured);

        $titled = $featured->entitle('crown');
        self::assertSame(['gold', 'silver', 'bronze', 'crown'], $titled->shown);
        self::assertSame('crown', $titled->title);
        self::assertSame(['bronze', 'gold'], $titled->featured);
        self::assertSame($member, $titled->member);

        $hidden = $titled->hide('gold')->hide('crown');
        self::assertSame(['silver', 'bronze'], $hidden->shown);
        self::assertSame(['bronze'], $hidden->featured);
        self::assertNull($hidden->title);
        self::assertSame('silver', $titled->entitle('silver')->hide('crown')->title);

        $untitled = $titled->entitle(null);
        self::assertNull($untitled->title);
        self::assertSame($titled->shown, $untitled->shown);
        self::assertSame(['gold'], $titled->feature(['gold'])->featured);
        self::assertSame('crown', $titled->feature(['gold'])->title);
        self::assertSame($member, $titled->feature(['gold'])->member);
    }

    public function testAProfileListsABadgeOnce(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The profile of member:1 lists a badge twice.'));
        new Profile(ResourceReference::of('member', '1'), ['gold', 'gold']);
    }

    public function testAProfileFeaturesABadgeOnce(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The profile of member:1 lists a badge twice.'));
        new Profile(ResourceReference::of('member', '1'), ['gold'], ['gold', 'gold']);
    }

    public function testAProfileFeaturesOnlyWhatItShows(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The profile of member:1 features or wears a badge it does not show.'));
        new Profile(ResourceReference::of('member', '1'), ['gold'], ['silver']);
    }

    public function testAProfileWearsOnlyWhatItShows(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The profile of member:1 features or wears a badge it does not show.'));
        new Profile(ResourceReference::of('member', '1'), ['gold'], [], 'silver');
    }

    public function testAStanding(): void
    {
        $badge = new Badge('gold', 'Gold', new Manual());
        self::assertFalse(new Standing($badge, new Progress(0, 1), 0)->isEarned());
        self::assertTrue(new Standing($badge, new Progress(0, 1), 1)->isEarned());
    }

    public function testABadgeInASetArchivedOrDraft(): void
    {
        $archived = new Badge('gold', 'Gold', new Manual(), set: 'season-1.main', archived: true);
        self::assertSame('season-1.main', $archived->set);
        self::assertFalse($archived->isPublished());
        self::assertFalse(new Badge('gold', 'Gold', new Manual(), draft: true)->isPublished());
        self::assertSame(64, \strlen((string) new Badge('gold', 'Gold', new Manual(), set: 'a'.str_repeat('b', 63))->set));
    }

    public function testABadgeIsNotBothADraftAndArchived(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The badge "gold" is a draft or archived, not both.'));
        new Badge('gold', 'Gold', new Manual(), archived: true, draft: true);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidSetCodes(): iterable
    {
        yield 'upper case' => ['Season'];
        yield 'a digit first' => ['1season'];
        yield 'a line after' => ["season\n"];
        yield 'too long' => ['a'.str_repeat('b', 64)];
    }

    #[DataProvider('invalidSetCodes')]
    public function testABadgeSetCodeIsChecked(string $code): void
    {
        $this->expectExceptionObject(InvalidBadge::because(\sprintf('"%s" is not a set code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $code)));
        new Badge('gold', 'Gold', new Manual(), set: $code);
    }

    #[DataProvider('invalidSetCodes')]
    public function testASetCodeIsChecked(string $code): void
    {
        $this->expectExceptionObject(InvalidBadge::because(\sprintf('"%s" is not a set code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $code)));
        new BadgeSet($code);
    }

    public function testASet(): void
    {
        $set = new BadgeSet('season-1');
        self::assertSame([1, false, [], []], [$set->version, $set->additional, $set->tiers, $set->rewards]);

        $tier = new SetTier('half', required: 2);
        $reward = new Reward('points', 'xp', 50);
        $dlc = new BadgeSet('convention', 3, true, [$tier], [$reward]);
        self::assertSame(['convention', 3, true, [$tier], [$reward]], [$dlc->code, $dlc->version, $dlc->additional, $dlc->tiers, $dlc->rewards]);
        self::assertSame(64, \strlen(new BadgeSet('a'.str_repeat('b', 63))->code));
    }

    public function testARarity(): void
    {
        $hidden = new Rarity('gold', 3, 40);
        self::assertSame(['gold', 3, 40, null, null, false], [$hidden->badge, $hidden->holders, $hidden->members, $hidden->percent, $hidden->label, $hidden->isShown()]);

        $shown = new Rarity('gold', 6, 40, 15.0, 'uncommon');
        self::assertSame([15.0, 'uncommon', true], [$shown->percent, $shown->label, $shown->isShown()]);
        self::assertTrue(new Rarity('gold', 6, 40, 0.0)->isShown());
    }

    public function testARarityScale(): void
    {
        $scale = new RarityScale();
        self::assertSame([20, 5, 30, []], [$scale->minimumMembers, $scale->minimumHolders, $scale->period->d, $scale->labels]);
        self::assertNull($scale->label(1.0));

        $scale = new RarityScale(1, 1, 'PT12H', ['rare' => 10, 'legendary' => 1.5, 'uncommon' => 50.0]);
        self::assertSame([1, 1, 12], [$scale->minimumMembers, $scale->minimumHolders, $scale->period->h]);
        self::assertSame(['legendary' => 1.5, 'rare' => 10.0, 'uncommon' => 50.0], $scale->labels);
        self::assertSame('legendary', $scale->label(0.0));
        self::assertSame('legendary', $scale->label(1.4));
        self::assertSame('rare', $scale->label(1.5));
        self::assertSame('rare', $scale->label(9.9));
        self::assertSame('uncommon', $scale->label(10.0));
        self::assertNull($scale->label(50.0));
        self::assertSame(['all' => 100.0], new RarityScale(labels: ['all' => 100])->labels);
        self::assertSame('all', new RarityScale(labels: ['all' => 100])->label(99.9));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidMinimums(): iterable
    {
        yield 'no member' => [0, 5];
        yield 'no holder' => [20, 0];
    }

    #[DataProvider('invalidMinimums')]
    public function testARarityShowsFromOneMemberAndOneHolder(int $members, int $holders): void
    {
        $this->expectExceptionObject(InvalidBadge::because(\sprintf('A rarity is shown from at least one member and one holder; %d and %d are not minimums.', $members, $holders)));
        new RarityScale($members, $holders);
    }

    public function testARarityPeriodIsADuration(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('"30 days" is not a period: an ISO 8601 duration, such as "P30D".'));
        new RarityScale(period: '30 days');
    }

    public function testARarityPeriodIsLongerThanNothing(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The period "PT0S" of a rarity is longer than nothing.'));
        new RarityScale(period: 'PT0S');
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function invalidLabels(): iterable
    {
        yield 'by position' => [[10]];
        yield 'blank' => [[' ' => 10]];
        yield 'a string bound' => [['rare' => '10']];
        yield 'no bound' => [['rare' => 0]];
        yield 'a negative bound' => [['rare' => -1.0]];
        yield 'over a hundred' => [['rare' => 100.1]];
    }

    /**
     * @param array<array-key, mixed> $labels
     */
    #[DataProvider('invalidLabels')]
    public function testRarityLabelsAreChecked(array $labels): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The labels of a rarity are names, each with the share in percent it is under, above 0 and at most 100.'));
        new RarityScale(labels: $labels);
    }

    public function testAnInvalidBadgeKeepsItsCause(): void
    {
        $cause = new RuntimeException('cause');
        self::assertSame($cause, InvalidBadge::because('reason', $cause)->getPrevious());
        self::assertNull(InvalidBadge::because('reason')->getPrevious());
    }
}
