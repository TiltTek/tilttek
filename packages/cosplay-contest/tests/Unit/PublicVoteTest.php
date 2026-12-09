<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use Phil\Poll\Exception\InvalidPoll;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\VoteRefused;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\PublicVoteResult;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;
use Tilttek\CosplayContest\Text;
use Tilttek\CosplayContest\Vote;

#[CoversClass(PublicVote::class)]
#[CoversClass(PublicVoteResult::class)]
#[CoversClass(Vote::class)]
#[CoversClass(Text::class)]
final class PublicVoteTest extends TestCase
{
    public function testTheBallotHoldsTheRegisteredEntries(): void
    {
        $registrations = Masquerade::registrations()->register(Masquerade::entry('b3', 'beginner', 'u20'), Masquerade::open());

        self::assertSame(['b1', 'b2', 'm1', 'm2', 'g1'], PublicVote::of($registrations)->entries());
        self::assertSame(['m1', 'm2'], PublicVote::of($registrations, 'master')->entries());
        self::assertSame('spring', PublicVote::of($registrations)->contest->id);
    }

    public function testTheBallotOfTheStageHoldsTheEntriesThatWentOn(): void
    {
        $order = RunningOrder::draw(Masquerade::registrations(), 'spring-2027')->scratch('m1');

        self::assertSame(['b2', 'b1', 'm2', 'g1'], PublicVote::onStage($order)->entries());
        self::assertSame('spring', PublicVote::onStage($order)->contest->id);
    }

    public function testAVoteIsChecked(): void
    {
        $vote = PublicVote::of(Masquerade::registrations())->vote('badge-1', 'g1', 'u1');

        self::assertSame('badge-1', $vote->badge);
        self::assertSame('g1', $vote->entry);
        self::assertSame('m1', PublicVote::of(Masquerade::registrations())->vote('badge-2', 'm1')->entry);
    }

    public function testAVoteForAnEntryOffTheBallotIsRefused(): void
    {
        $this->expectException(VoteRefused::class);
        $this->expectExceptionMessageIsOrContains('The public vote of contest "spring" has no entry "g1" on its ballot.');

        PublicVote::of(Masquerade::registrations(), 'master')->vote('badge-1', 'g1');
    }

    public function testAContestantMayNotVoteForTheirOwnEntry(): void
    {
        $this->expectException(VoteRefused::class);
        $this->expectExceptionMessageIsOrContains('Contestant "u6" may not vote for their own entry "g1".');

        PublicVote::of(Masquerade::registrations())->vote('badge-6', 'g1', 'u6');
    }

    public function testABadgeAndAHolderAreIdentifiers(): void
    {
        foreach ([['badge 1', null, 'A badge identifier'], ['badge-1', 'u 1', 'A badge holder identifier']] as [$badge, $holder, $message]) {
            try {
                PublicVote::of(Masquerade::registrations())->vote($badge, 'g1', $holder);
                self::fail('A wrong vote was taken.');
            } catch (InvalidCosplayContest $invalidCosplayContest) {
                self::assertStringStartsWith($message, $invalidCosplayContest->getMessage());
            }
        }
    }

    public function testTheFirstVoteOfABadgeCounts(): void
    {
        $vote = PublicVote::of(Masquerade::registrations());
        $result = $vote->count([
            new Vote('a', 'g1'),
            new Vote('b', 'm1'),
            new Vote('a', 'm1'),
            new Vote('c', 'g1'),
            new Vote('d', 'gone'),
            new Vote('d', 'm1'),
            new Vote('e', 'm2'),
        ]);

        self::assertSame(['g1'], $result->winners());
        self::assertSame(2, $result->repeated);
        self::assertSame(1, $result->offBallot);
        self::assertSame(4, $result->result->ballots);
        self::assertSame(2, $result->result->standingOf('g1')?->score);
        self::assertSame(1, $result->result->standingOf('m1')?->score);
        self::assertSame(1, $result->result->standingOf('m2')?->score);
    }

    public function testTiesShareTheFirstPlaceAndNoVoteWinsNothing(): void
    {
        $vote = PublicVote::of(Masquerade::registrations());

        self::assertSame(['m1', 'g1'], $vote->count([new Vote('a', 'g1'), new Vote('b', 'm1')])->winners());
        self::assertSame([], $vote->count([])->winners());
        self::assertSame(0, $vote->count([])->repeated);
        self::assertSame(0, $vote->count([])->offBallot);
    }

    public function testABallotHolds2To100Entries(): void
    {
        $entries = [];

        for ($i = 0; $i < 101; ++$i) {
            $entries[] = [Masquerade::entry('e'.$i, 'group', 'u'.$i), Status::Registered];
        }

        self::assertCount(100, PublicVote::of(Registrations::restore(Masquerade::contest(), \array_slice($entries, 0, 100)))->entries());

        try {
            PublicVote::of(Registrations::restore(Masquerade::contest(), $entries));
            self::fail('A ballot of 101 entries was built.');
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertSame('A public vote of contest "spring" holds 100 entries at most, not 101; run a larger one by pairs.', $invalidCosplayContest->getMessage());
        }

        try {
            PublicVote::of(Masquerade::registrations(), 'group');
            self::fail('A ballot of one entry was built.');
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertSame('A poll has 2 to 100 options, not 1.', $invalidCosplayContest->getMessage());
            self::assertInstanceOf(InvalidPoll::class, $invalidCosplayContest->getPrevious());
        }
    }

    public function testNumericEntriesAreOptionsAsText(): void
    {
        $registrations = Registrations::of(Masquerade::contest())
            ->register(Masquerade::entry('17', 'group', 'u1'), Masquerade::open())
            ->register(Masquerade::entry('18', 'group', 'u2'), Masquerade::open());
        $vote = PublicVote::of($registrations);

        self::assertSame(['17', '18'], $vote->entries());
        self::assertSame(['18'], $vote->count([$vote->vote('a', '18')])->winners());
    }
}
