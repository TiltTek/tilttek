<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Model\ContestantRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Domain\Model\DivisionRecord;
use Tilttek\CosplayContestBundle\Domain\Model\EntryRecord;
use Tilttek\CosplayContestBundle\Domain\Model\JudgeRecord;
use Tilttek\CosplayContestBundle\Domain\Model\RecusalRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ScoreRecord;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\DbalShowStore;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Rows;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\RivalConnection;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(DbalShowStore::class)]
#[CoversClass(Rows::class)]
final class DbalShowStoreTest extends ShowStoreTestCase
{
    private ?Connection $connection = null;

    public function testOnlyTheTablesThatDifferAreWritten(): void
    {
        $connection = RivalConnection::sqlite();
        $site = new Site($connection);
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');

        self::assertSame([], $connection->writtenBy(static fn (): Show => $site->shows->change('gala', static fn (Show $show): Show => $show)));
        self::assertSame([], $connection->writtenBy(static fn (): Show => $site->show()));
        self::assertSame([ContestRecord::TABLE], $connection->writtenBy(static fn () => $site->stage->draw('gala', 'seed', 0)));
        self::assertSame([ContestRecord::TABLE, JudgeRecord::TABLE, JudgeRecord::TABLE], $connection->writtenBy(static fn () => $site->jury->seat('gala', '42', 'jo', true)));
        self::assertSame([ContestRecord::TABLE, EntryRecord::TABLE, ContestantRecord::TABLE, ContestantRecord::TABLE], $connection->writtenBy(static fn () => $site->registry->correct('gala', Site::entry('e-1', people: ['cleo']), true)));
        self::assertSame([ContestRecord::TABLE, RecusalRecord::TABLE, RecusalRecord::TABLE], $connection->writtenBy(static fn () => $site->jury->recuse('gala', 'e-1', 'jo')));
        $site->judging();
        self::assertSame([ContestRecord::TABLE, ScoreRecord::TABLE, ScoreRecord::TABLE], $connection->writtenBy(static fn () => $site->jury->score('gala', 'e-2', 'jo', Site::grid(5))));
        self::assertSame([ContestRecord::TABLE, DivisionRecord::TABLE, DivisionRecord::TABLE], $connection->writtenBy(static fn () => $site->registry->configure(Site::contest(divisions: [new Division('42', 'Group')]), Site::timetable(), true, true)));
        self::assertSame([ContestRecord::TABLE, ContestantRecord::TABLE, ScoreRecord::TABLE, RecusalRecord::TABLE, EntryRecord::TABLE], $connection->writtenBy(static fn () => $site->registry->withdraw('gala', 'e-1')));
    }

    /**
     * SQLite ignores the foreign keys unless told otherwise: the rows go all the same.
     */
    public function testNothingIsLeftBehindWithoutForeignKeys(): void
    {
        $this->connection = Database::sqlite(foreignKeys: false);
        $site = $this->site();
        $site->open();

        foreach (['ada', 'bob', 'cleo'] as $member) {
            $site->enter('e-'.$member, $member);
        }

        $site->jury->seat('gala', '42', 'jo', true);
        $site->jury->recuse('gala', 'e-ada', 'jo');
        $site->judging();
        $site->jury->score('gala', 'e-bob', 'jo', Site::grid(5));
        $site->poll->cast($site->show(), 'badge-7', 'e-ada');
        $site->registry->withdraw('gala', 'e-ada');
        self::assertSame([1, 2, 2, 2, 1, 1, 0, 1], $this->rows());
        $site->registry->withdraw('gala', 'e-bob');
        self::assertSame([1, 2, 1, 1, 1, 0, 0, 1], $this->rows());
        $site->jury->recuse('gala', 'e-cleo', 'jo');
        $site->registry->delete('gala');
        self::assertSame([0, 0, 0, 0, 0, 0, 0, 0], $this->rows());
    }

    /**
     * A contest changed between two statements of its reading is read again, the last time under the lock.
     */
    public function testAContestIsNeverAMixOfTwoVersions(): void
    {
        foreach ([1 => [2, 0], 3 => [3, 1]] as $changes => [$reads, $locks]) {
            $connection = RivalConnection::sqlite();
            $site = new Site($connection);
            $site->open();
            $done = 0;
            $connection->reads = static function (string $query) use ($connection, $changes, &$done): void {
                if ($done < $changes && str_contains($query, 'SELECT * FROM '.EntryRecord::TABLE)) {
                    ++$done;
                    $connection->executeStatement('UPDATE '.ContestRecord::TABLE.' SET name = ?, revision = revision + 1', ['Gala '.$done]);
                }
            };
            $connection->asked = [];
            self::assertSame('Gala '.$changes, $site->show()->contest->name);
            self::assertSame($reads + $locks, $connection->countAsked());
            self::assertSame(1 + $changes + $locks, Rows::integer($connection->fetchOne('SELECT revision FROM '.ContestRecord::TABLE)));
        }
    }

    /**
     * An entry read without the division that a change just took out is not a broken row.
     */
    public function testAMixThatMakesNoSenseIsReadAgain(): void
    {
        $connection = RivalConnection::sqlite();
        $site = new Site($connection);
        $site->open();

        $done = false;
        $connection->reads = static function (string $query) use ($connection, &$done): void {
            if (!$done && str_contains($query, 'SELECT * FROM '.EntryRecord::TABLE)) {
                $done = true;
                $connection->executeStatement('INSERT INTO '.EntryRecord::TABLE.' (id, contest, division, registered_by, persona, work, stage_seconds, photos, minor, guardian_consent, guardian_unconfirmed, status) VALUES (?, ?, ?, ?, ?, ?, 60, ?, 0, 0, 0, ?)', ['e-1', 'gala', '42', 'ada', 'Fox', 'Work', 'none', 'registered']);
                $connection->executeStatement('INSERT INTO '.ContestantRecord::TABLE.' (entry, person, position) VALUES (1, ?, 0)', ['ada']);
                $connection->executeStatement('UPDATE '.ContestRecord::TABLE.' SET revision = revision + 1');
            }
        };

        self::assertSame(['e-1' => 'registered'], $site->statuses());
        self::assertSame(2, Rows::integer($connection->fetchOne('SELECT revision FROM '.ContestRecord::TABLE)), 'It is read again without a lock.');
    }

    /**
     * A score of an entry that came between two reads is one of an entry not yet known.
     */
    public function testAScoreOfAnEntryNotYetReadIsReadAgain(): void
    {
        $connection = RivalConnection::sqlite();
        $site = new Site($connection);
        $site->open();
        $site->enter('e-1');
        $site->jury->seat('gala', '42', 'jo', true);

        $done = false;
        $connection->reads = static function (string $query) use ($connection, $site, &$done): void {
            if (!$done && str_contains($query, 'FROM '.ScoreRecord::TABLE)) {
                $done = true;
                $connection->reads = null;
                $site->enter('e-2', 'bob');
                $site->judging();
                $site->jury->score('gala', 'e-2', 'jo', Site::grid(5));
            }
        };

        self::assertSame(['e-2'], array_keys($site->show()->scores));
    }

    /**
     * On MySQL, each read of a change locks its rows: a transaction that already read something would see them as they were.
     */
    public function testEachReadOfAChangeLocksItsRowsOnMySql(): void
    {
        $connection = RivalConnection::sqlite();
        $site = new Site($connection);
        $site->open();
        $site->enter('e-1');

        $connection->speaksMySql = true;
        $ofContest = 'WHERE entry IN (SELECT seq FROM entry WHERE contest = ? FOR UPDATE)';
        self::assertSame([
            'SELECT * FROM contest WHERE id = ? FOR UPDATE',
            'SELECT id, label, capacity, stage_seconds FROM division WHERE contest = ? ORDER BY position FOR UPDATE',
            'SELECT entry, person FROM contestant '.$ofContest.' ORDER BY entry, position FOR UPDATE',
            'SELECT * FROM entry WHERE contest = ? ORDER BY seq FOR UPDATE',
            'SELECT division, person FROM judge WHERE contest = ? ORDER BY division, person FOR UPDATE',
            'SELECT entry, judge, scores, given_at FROM score '.$ofContest.' ORDER BY entry, judge FOR UPDATE',
            'SELECT entry, judge FROM recusal '.$ofContest.' ORDER BY entry, judge FOR UPDATE',
            'SELECT seq, id FROM entry WHERE contest = ? FOR UPDATE',
        ], str_replace('tilttek_cosplay_contest_', '', $connection->readBy(static fn () => $site->stage->draw('gala', 'seed', 0))));
        self::assertStringNotContainsString('FOR UPDATE', implode(' ', $connection->readBy(static fn (): Show => $site->show())));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function broken(): iterable
    {
        $contest = 'UPDATE '.ContestRecord::TABLE.' SET ';
        yield 'awards that are no JSON' => [$contest."awards = '['"];
        yield 'awards that are no list' => [$contest."awards = '1'"];
        yield 'an award that is no map' => [$contest."awards = '[1]'"];
        yield 'an award of another kind' => [$contest."awards = '[{\"kind\":\"luck\",\"division\":null,\"entries\":[\"e-1\"],\"score\":1}]'"];
        yield 'an award without a winner' => [$contest."awards = '[{\"kind\":\"best-in-show\",\"division\":null,\"entries\":[],\"score\":1}]'"];
        yield 'an award whose score is a text' => [$contest."awards = '[{\"kind\":\"best-in-show\",\"division\":null,\"entries\":[\"e-1\"],\"score\":\"1\"}]'"];
        yield 'an order that is no list' => [$contest."running_order = '{\"entries\":1,\"breakSeconds\":0}'"];
        yield 'an order without a break' => [$contest."running_order = '{\"entries\":[]}'"];
        yield 'an order that holds a number' => [$contest."running_order = '{\"entries\":[1],\"breakSeconds\":0}'"];
        yield 'a date of another shape' => [$contest."show_at = 'tomorrow'"];
        yield 'a boolean of another shape' => [$contest."published = 'maybe'"];
        yield 'a number of another shape' => [$contest."changeover_seconds = 'x1'"];
        yield 'an unknown status' => ['UPDATE '.EntryRecord::TABLE." SET status = 'lost'"];
        yield 'an unknown consent' => ['UPDATE '.EntryRecord::TABLE." SET photos = 'maybe'"];
        yield 'an entry nobody wears' => ['DELETE FROM '.ContestantRecord::TABLE];
        yield 'a grid that is no map' => ['UPDATE '.ScoreRecord::TABLE." SET scores = '1'"];
        yield 'a grid with a text' => ['UPDATE '.ScoreRecord::TABLE." SET scores = '{\"craftsmanship\":\"high\"}'"];
    }

    #[DataProvider('broken')]
    public function testARowChangedBySomethingElseIsRefused(string $change): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');
        $site->jury->seat('gala', '42', 'jo', true);
        $site->judging();
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(5));
        $this->connection()->executeStatement($change);

        $this->expectException(InvalidCosplayContest::class);
        $site->show();
    }

    public function testAnUnknownContest(): void
    {
        $site = $this->site();

        foreach ([static fn (): Show => $site->show('ghost'), static fn () => $site->registry->withdraw('ghost', 'e-1'), static fn (): Show => $site->shows->delete('ghost')] as $change) {
            self::assertThrown(ContestNotFound::class, $change);
        }
    }

    #[Override]
    protected function connection(): Connection
    {
        return $this->connection ??= Database::sqlite();
    }
}
