<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(MemberForgetter::class)]
#[CoversClass(DbalFeedStore::class)]
final class MemberForgetterTest extends TestCase
{
    public function testAPlayerLeavesTheirSeriesAndTheirRepliesGo(): void
    {
        $site = Site::sqlite();
        $site->series(players: ['ada', 'bob', 'cleo'], quorum: 3);
        [$first, $second] = $site->plan(weeks: 2);
        $site->scheduler->confirm($first->id, 'ada');
        $site->scheduler->absent($second->id, 'ada');
        $site->scheduler->confirm($second->id, 'bob');
        $site->at('2027-03-05 20:00 America/Toronto');
        $site->ledger->claim($second->id, 'ada', $second->startsAt);
        $site->feeds->issue('ada');
        $site->feeds->issue('bob');

        self::assertSame(2, $site->forgetter->forget('ada'), 'the series, and the session already past');

        $series = $site->scheduler->series('series');

        self::assertSame([['bob', 'cleo'], 2, 'gm', 2], [$series->players, $series->quorum, $series->gameMaster, $series->version]);
        self::assertSame([[], ['bob' => Reply::Coming]], [$site->scheduler->session($first->id)->replies, $site->scheduler->session($second->id)->replies]);
        self::assertSame(SessionStatus::Planned, $site->scheduler->session($second->id)->status);
        self::assertSame([], $site->ledger->reminded($second->id, $second->startsAt));
        self::assertNull($site->feeds->givenAt('ada'));
        self::assertNotNull($site->feeds->givenAt('bob'));
        self::assertSame(0, $site->forgetter->forget('ada'));
    }

    public function testTheSeriesOfAGameMasterStaysUnderNobodyAndItsSessionsToComeAreCancelled(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$past, $started, $next] = $site->plan();
        $site->scheduler->absent($next->id, 'gm');
        $site->at('2027-03-05 20:00 America/Toronto');
        $site->scheduler->hold($past->id, 'gm');
        $site->at('2027-03-12 20:00 America/Toronto');
        $site->listener->told();

        self::assertSame(2, $site->forgetter->forget('gm'));

        $series = $site->scheduler->series('series');

        self::assertSame([MemberForgetter::NOBODY, ['ada', 'bob']], [$series->gameMaster, $series->players]);
        self::assertSame(
            [SessionStatus::Held, SessionStatus::Planned, SessionStatus::Cancelled],
            array_map(static fn (string $id): SessionStatus => $site->scheduler->session($id)->status, [$past->id, $started->id, $next->id]),
        );
        self::assertSame([], $site->scheduler->session($next->id)->replies);
        self::assertSame(['SessionCancelled', 'SeriesChanged'], $site->listener->told());
    }

    public function testASubstituteGivesTheSessionBack(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$past, $next, $other] = $site->plan();

        foreach ([$past, $next] as $session) {
            $site->scheduler->substitute($session->id, 'sub', 'gm');
        }

        $site->scheduler->confirm($next->id, 'sub');
        $site->scheduler->substitute($other->id, 'another', 'gm');
        $site->at('2027-03-05 20:00 America/Toronto');
        $site->listener->told();

        self::assertSame(2, $site->forgetter->forget('sub'));
        self::assertSame([null, null, 'another'], array_map(static fn (string $id): ?string => $site->scheduler->session($id)->gameMaster, [$past->id, $next->id, $other->id]));
        self::assertSame([], $site->scheduler->session($next->id)->replies);
        self::assertSame(['SubstituteAssigned'], $site->listener->told());
    }

    public function testAMemberInEveryPartIsForgottenEverywhere(): void
    {
        $site = Site::sqlite();
        $site->series('run', 'ada', ['bob']);
        $site->series('played', 'gm', ['ada']);
        $site->series('replaced', 'gm', ['bob']);
        $site->plan('run', 1);
        $site->plan('played', 1);
        [$given] = $site->plan('replaced', 1);
        $site->scheduler->substitute($given->id, 'ada', 'gm');

        self::assertSame(3, $site->forgetter->forget('ada'));
        self::assertSame([], [...$site->store->seriesOf('ada', 0, 10), ...$site->store->sessionsNaming('ada', 0, 10)]);
        self::assertSame([1, []], [$site->scheduler->series('played')->quorum, $site->scheduler->series('played')->players]);
    }

    public function testAFormerPlayerOfWhomOnlyRepliesAreLeftIsForgotten(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$past] = $site->plan(weeks: 1);
        $site->scheduler->confirm($past->id, 'ada');
        $site->scheduler->confirm($past->id, 'bob');
        $site->at('2027-03-06 00:00');

        $kept = $site->scheduler->series('series');
        $site->scheduler->changeSeries(new Series('series', 'campaign', 'gm', $kept->start, $kept->rule, ['bob'], version: 1), 'gm');

        self::assertSame(1, $site->forgetter->forget('ada'));
        self::assertSame(['bob' => Reply::Coming], $site->scheduler->session($past->id)->replies);
    }

    public function testMoreThanAPageOfSeriesAndOfSessionsIsForgotten(): void
    {
        $site = Site::sqlite();
        $site->connection->transactional(static function () use ($site): void {
            for ($number = 0; $number < 51; ++$number) {
                $site->series('s'.$number, 'gm', ['ada']);
            }

            $site->series('long', 'gm', ['bob']);

            foreach ($site->plan('long', 51) as $session) {
                $site->store->save($session->withReply('ada', Reply::Coming));
            }
        });

        self::assertSame(102, $site->forgetter->forget('ada'));
        self::assertSame([0, []], [$site->store->countSeriesOf('ada'), $site->store->sessionsNaming('ada', 0, 1)]);
    }

    public function testAMemberWhoseIdentifierDiffersByCaseStays(): void
    {
        $site = Site::sqlite();
        $site->series('s1', 'gm', ['Ada']);
        $site->series('s2', 'gm', ['ada']);
        // A database that folds the case, as MySQL does without the collation of the bundle, finds both.
        $folding = new readonly class($site->store) implements ScheduleCatalog {
            public function __construct(
                private ScheduleCatalog $exact,
            ) {
            }

            #[Override]
            public function seriesNamed(array $ids): array
            {
                return $this->exact->seriesNamed($ids);
            }

            #[Override]
            public function seriesOf(string $member, int $offset, int $limit): array
            {
                return \array_slice([...$this->exact->seriesOf('Ada', 0, 10), ...$this->exact->seriesOf('ada', 0, 10)], $offset, $limit);
            }

            #[Override]
            public function countSeriesOf(string $member): int
            {
                return 0;
            }

            #[Override]
            public function sessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through, int $offset, int $limit): array
            {
                return [];
            }

            #[Override]
            public function countSessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through): int
            {
                return 0;
            }

            #[Override]
            public function recent(string $series, DateTimeImmutable $before, int $limit): array
            {
                return [];
            }

            #[Override]
            public function sessionsNaming(string $member, int $offset, int $limit): array
            {
                return \array_slice([...$this->exact->sessionsNaming('Ada', 0, 10), ...$this->exact->sessionsNaming('ada', 0, 10)], $offset, $limit);
            }
        };
        [$session] = $site->plan('s1', 1);
        $site->scheduler->confirm($session->id, 'Ada');
        $forgetter = new MemberForgetter($site->changes, $site->store, $folding, $site->ledger, new DbalFeedStore($site->connection));

        self::assertSame(1, $forgetter->forget('ada'));
        self::assertSame([['Ada'], []], [$site->scheduler->series('s1')->players, $site->scheduler->series('s2')->players]);
        self::assertSame(['Ada' => Reply::Coming], $site->scheduler->session($session->id)->replies);
    }

    public function testNobodyIsNotAMember(): void
    {
        $site = Site::sqlite();
        $site->series(gameMaster: MemberForgetter::NOBODY);

        self::assertSame(0, $site->forgetter->forget(MemberForgetter::NOBODY));
        self::assertSame(1, $site->scheduler->series('series')->version);

        $this->expectException(InvalidSchedule::class);

        $site->forgetter->forget('ada@example.org');
    }

    public function testTheQuorumGoesDownWithThePlayers(): void
    {
        $site = Site::sqlite();
        $site->series(quorum: 2);
        $site->forgetter->forget('ada');

        self::assertSame([['bob'], 1], [$site->scheduler->series('series')->players, $site->scheduler->series('series')->quorum]);

        $site->forgetter->forget('bob');

        self::assertSame([[], 1], [$site->scheduler->series('series')->players, $site->scheduler->series('series')->quorum]);
    }

    public function testEverySessionToComeOfAGameMasterIsCancelled(): void
    {
        $site = Site::sqlite();
        $site->connection->transactional(static function () use ($site): void {
            $site->series();
            $site->plan(weeks: 100);
            $site->plan(weeks: 101);
        });
        $site->forgetter->forget('gm');

        self::assertSame(0, $site->store->countSessionsOf('bob', $site->clock->now(), null));
        self::assertSame('forgotten-game-master', $site->scheduler->series('series')->gameMaster);
    }
}
