<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Application;

use Closure;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\AwardKind;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\VoteRefused;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContestBundle\Application\Badge;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\PublicPoll;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Event\AwardsAnnounced;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(AwardsAnnounced::class)]
#[CoversClass(Badge::class)]
#[CoversClass(Ceremony::class)]
#[CoversClass(ContestRefused::class)]
#[CoversClass(PublicPoll::class)]
#[CoversClass(Show::class)]
final class VoteAndAwardsTest extends TestCase
{
    public function testABadgeVotesOnceWhateverItsCode(): void
    {
        $site = $this->site();
        $site->judging();
        $site->poll->cast($site->show(), 'badge-7', 'e-1');
        self::assertReason('voted', static fn () => $site->poll->cast($site->show(), 'again-7', 'e-2'));
        $site->poll->cast($site->show(), 'badge-8', 'e-2');

        $count = $site->poll->count($site->show());
        self::assertSame([1, 1], array_column($count->result->standings ?? [], 'score'));
    }

    public function testTheHashOfABadgeDependsOnTheContestAndTheSecret(): void
    {
        $hashes = [];

        foreach ([['gala', 'secret'], ['other', 'secret'], ['gala', 'changed']] as [$contest, $secret]) {
            $site = new Site(Database::sqlite(), secret: $secret);
            $site->open(Site::contest($contest));
            $site->enter('e-1', contest: $contest);
            $site->enter('e-2', 'bob', contest: $contest);
            $site->judging();
            $site->poll->cast($site->show($contest), 'badge-7', 'e-1');
            $hashes[] = [...$site->shows->votes($contest)][0]->badge;
        }

        self::assertCount(3, array_unique($hashes));
        // Known, so that an update of the bundle in the middle of a vote does not let the badges vote again.
        self::assertSame(hash_hmac('sha256', "gala\0".'7', hash_hkdf('sha256', 'secret', 32, 'tilttek_cosplay_contest.badge')), $hashes[0]);
    }

    public function testACodeOfNoBadgeIsRefusedAndTheHostileOnesAreNotRead(): void
    {
        $site = $this->site();
        $site->judging();

        $show = $site->show();

        foreach (['', "badge-7\0", "\xFFbadge-7", str_repeat('a', 201)] as $code) {
            self::assertReason('badge', static fn () => $site->poll->cast($show, $code, 'e-1'));
        }

        self::assertReason('badge', static fn () => $site->poll->cast($show, str_repeat('a', 200), 'e-1'));
        self::assertSame([str_repeat('a', 200)], $site->badges->read);
        self::assertSame([], [...$site->shows->votes('gala')]);
    }

    public function testNobodyVotesForTheirOwnEntryNorForOneOffTheBallot(): void
    {
        $site = $this->site();
        $site->judging();

        foreach ([['badge-ada', 'e-1'], ['badge-7', 'ghost'], ['badge-7', "e-1\0"]] as [$code, $entry]) {
            try {
                $site->poll->cast($site->show(), $code, $entry);
                self::fail('The vote is refused.');
            } catch (VoteRefused) {
                self::assertSame([], [...$site->shows->votes('gala')]);
            }
        }

        $site->poll->cast($site->show(), 'badge-ada', 'e-2');
        self::assertCount(1, [...$site->shows->votes('gala')]);
    }

    public function testTheVoteIsOpenInItsWindowWithBadgesAndEnoughEntries(): void
    {
        $site = $this->site();
        self::assertFalse($site->poll->isOpen($site->show()));
        self::assertReason('vote_closed', static fn () => $site->poll->cast($site->show(), 'badge-7', 'e-1'));
        $site->judging();
        self::assertTrue($site->poll->isOpen($site->show()));
        self::assertFalse(new PublicPoll($site->shows, $site->clock, '')->isOpen($site->show()));

        $site->registry->withdraw('gala', 'e-1');
        self::assertNull($site->poll->ballot($site->show()));
        self::assertFalse($site->poll->isOpen($site->show()));
        self::assertNull($site->poll->count($site->show()));

        $site->registry->configure(Site::contest(), new Timetable(), true, true);
        self::assertFalse($site->poll->isOpen($site->show()));
    }

    public function testABallotHoldsAHundredEntriesAtMost(): void
    {
        $site = new Site(Database::sqlite());
        $site->open(Site::contest(divisions: [new Division('42', 'Group')]));

        for ($number = 1; $number <= PublicVote::MAX_ENTRIES; ++$number) {
            $site->enter('e-'.$number, 'm-'.$number);
        }

        self::assertCount(100, $site->poll->ballot($site->show())?->entries() ?? []);
        $site->enter('e-101', 'm-101');
        self::assertNull($site->poll->ballot($site->show()));

        // The running order, once published, is the ballot.
        $site->stage->draw('gala', 'seed', 0);
        $site->stage->scratch('gala', 'e-7');
        self::assertNull($site->poll->ballot($site->show()));
        $site->stage->publish('gala', true);
        $entries = $this->balloted($site);
        self::assertSame([100, false], [\count($entries), \in_array('e-7', $entries, true)]);
    }

    /**
     * Better an error on the first page opened than at the first vote.
     */
    public function testAnEmptySecretIsRefusedBeforeTheVoteOpens(): void
    {
        $site = new Site(Database::sqlite(), secret: '');
        $site->open();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('APP_SECRET');
        $site->poll->isOpen($site->show());
    }

    public function testAnEntryWithdrawnAfterItsVotesNoLongerCounts(): void
    {
        $site = $this->site();
        $site->enter('e-3', 'cleo');
        $site->judging();
        $site->poll->cast($site->show(), 'badge-1', 'e-1');
        $site->poll->cast($site->show(), 'badge-2', 'e-2');
        $site->registry->withdraw('gala', 'e-1');

        self::assertReason('voted', static fn () => $site->poll->cast($site->show(), 'badge-1', 'e-2'));
        self::assertSame([1, 1], [$site->poll->count($site->show())?->offBallot, \count($site->poll->count($site->show())?->winners() ?? [])]);
    }

    public function testTheAwardsWaitForTheEndAndAreToldOnce(): void
    {
        $site = $this->judged();
        self::assertReason('early', static fn () => $site->ceremony->announce('gala'));
        $site->clock->modify('2026-06-02 13:59:59 UTC');
        self::assertFalse($site->ceremony->mayAnnounce($site->show()));
        $site->over();
        $site->listener->names();
        $site->ceremony->announce('gala');

        $event = $site->listener->told[0];
        self::assertInstanceOf(AwardsAnnounced::class, $event);
        self::assertEquals(['gala', $site->show()->awards], [$event->contest, $event->awards]);
        self::assertSame(['AwardsAnnounced'], $site->listener->names());
        self::assertEquals($site->show()->awards, $site->ceremony->preview($site->show()));

        // Sent twice, or after a withdrawal, the awards stay.
        $site->registry->withdraw('gala', 'e-1');
        $site->listener->names();
        $site->ceremony->announce('gala');
        self::assertSame([], $site->listener->names());
        self::assertSame([[AwardKind::BestInShow, ['e-1', 'e-2']]], self::won($site));

        $site->ceremony->retract('gala');
        self::assertNull($site->show()->awards);
        $site->ceremony->announce('gala');
        self::assertSame([['AwardsAnnounced'], [[AwardKind::BestInShow, ['e-2']]]], [$site->listener->names(), self::won($site)]);
    }

    public function testAContestThatNobodyScoredGivesNoAward(): void
    {
        $site = $this->site();
        $site->over();

        self::assertReason('no_award', static fn () => $site->ceremony->announce('gala'));
        self::assertNull($site->show()->awards);
    }

    public function testWithoutBestInShowTheTieIsSharedInTheDivision(): void
    {
        $site = $this->judged();
        $site->registry->configure(Site::contest(), Site::timetable(), true, false);
        $site->poll->cast($site->show(), 'badge-1', 'e-2');
        $site->over();
        $site->ceremony->announce('gala');

        self::assertSame([[AwardKind::DivisionWinner, ['e-1', 'e-2']], [AwardKind::PeoplesChoice, ['e-2']]], self::won($site));
    }

    private function site(): Site
    {
        $site = new Site(Database::sqlite());
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');

        return $site;
    }

    /**
     * Three judges, who all give the same to the two entries.
     */
    private function judged(): Site
    {
        $site = $this->site();
        $site->judging();

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $site->jury->seat('gala', '42', $judge, true);
            $site->jury->score('gala', 'e-1', $judge, Site::grid(8));
            $site->jury->score('gala', 'e-2', $judge, Site::grid(8));
        }

        return $site;
    }

    /**
     * @return list<array{AwardKind, list<string>}>
     */
    private static function won(Site $site): array
    {
        return array_map(static fn (Award $award): array => [$award->kind, $award->entries], $site->show()->awards ?? []);
    }

    /**
     * @param Closure(): mixed $change
     */
    private static function assertReason(string $reason, Closure $change): void
    {
        try {
            $change();
        } catch (ContestRefused $contestRefused) {
            self::assertSame($reason, $contestRefused->reason);

            return;
        }

        self::fail('The change is refused.');
    }

    /**
     * @phpstan-impure
     *
     * @return list<string>
     */
    private function balloted(Site $site): array
    {
        return $site->poll->ballot($site->show())?->entries() ?? [];
    }
}
