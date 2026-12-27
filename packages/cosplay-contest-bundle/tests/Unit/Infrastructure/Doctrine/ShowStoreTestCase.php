<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Throwable;
use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\AwardKind;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Domain\Model\ContestantRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Domain\Model\DivisionRecord;
use Tilttek\CosplayContestBundle\Domain\Model\EntryRecord;
use Tilttek\CosplayContestBundle\Domain\Model\JudgeRecord;
use Tilttek\CosplayContestBundle\Domain\Model\RecusalRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ScoreRecord;
use Tilttek\CosplayContestBundle\Domain\Model\VoteRecord;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Rows;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

/**
 * The contests on a database: SQLite in memory here, a real server in the integration suite.
 */
abstract class ShowStoreTestCase extends TestCase
{
    /**
     * Everything a contest holds, read back as it was written.
     */
    public function testAWholeContestIsReadBack(): void
    {
        $site = $this->site();
        $site->open();
        $site->registry->register('gala', Entry::restore('e-1', '42', ['ada', 'Ada', '42'], "L'été 🎭", 'Œuvre', 75, null, PhotoConsent::Public, true, true), 'ada', new SplFileInfo(__FILE__));

        foreach (['bob', 'cleo', 'dan'] as $member) {
            $site->enter('e-'.$member, $member, 'solo');
        }

        self::assertSame(['e-1'], $this->other()->show()->unconfirmed);
        $site->registry->correct('gala', $site->show()->registrations->entry('e-1')->withMinor(true), true);
        $said = $site->show()->registrations->entry('e-dan')->withMinor(true);
        $site->registry->correct('gala', $said, false);

        foreach ([['42', 'jo'], ['42', '7'], ['solo', 'jo']] as [$division, $judge]) {
            $site->jury->seat('gala', $division, $judge, true);
        }

        $site->stage->draw('gala', 'séance', 90);
        $site->stage->publish('gala', true);
        $site->jury->recuse('gala', 'e-1', '7');
        $site->jury->recuse('gala', 'e-1', 'jo');
        $site->jury->recuse('gala', 'e-cleo', 'jo');
        $site->judging();
        $site->jury->score('gala', 'e-bob', 'jo', Site::grid(7));
        $site->poll->cast($site->show(), 'badge-1', 'e-1');
        $site->poll->cast($site->show(), 'badge-2', 'e-bob');
        $site->over();
        $site->ceremony->announce('gala');

        $show = $site->show();
        $again = $this->other()->show();
        self::assertEquals($show, $again);
        self::assertSame(['e-dan'], $again->unconfirmed);
        $entry = $again->registrations->entry('e-1');
        self::assertSame([['ada', 'Ada', '42'], "L'été 🎭", 'Œuvre', 75, 'music-1', PhotoConsent::Public, true, true], [$entry->contestants, $entry->character, $entry->source, $entry->stageSeconds, $entry->music, $entry->photos, $entry->minor, $entry->guardianConsent]);
        self::assertSame(['e-1' => 'registered', 'e-bob' => 'registered', 'e-cleo' => 'registered', 'e-dan' => 'waitlisted'], $site->statuses());
        self::assertSame(['e-1' => ['7', 'jo'], 'e-cleo' => ['jo']], $again->recusals);
        self::assertSame(['séance', 90, true], [$again->seed, $again->order?->breakSeconds, $again->orderPublished]);
        self::assertEquals(Site::timetable(), $again->timetable);
        self::assertEquals(Site::contest(), $again->contest);
        self::assertSame(AwardKind::PeoplesChoice, ($again->awards[0] ?? null)?->kind);
        self::assertCount(2, [...$site->shows->votes('gala')]);

        // Each table, then none of them.
        self::assertSame([1, 2, 4, 6, 3, 1, 3, 2], $this->rows());
        $site->open(Site::contest('other'));
        $site->registry->delete('gala');
        self::assertSame([1, 2, 0, 0, 0, 0, 0, 0], $this->rows());
    }

    public function testTheAgreementsToConfirmAreReadInTheOrderTheyWereWritten(): void
    {
        $site = $this->site();
        $site->open();

        foreach (['e-2' => 'ada', 'e-1' => 'bob'] as $entry => $member) {
            $site->registry->register('gala', Site::entry($entry, people: [$member], minor: true, guardian: true), $member);
        }

        self::assertSame(['e-1', 'e-2'], $this->other()->show()->unconfirmed);
    }

    /**
     * A change writes the rows of its contest and of its entry, and no other.
     */
    public function testAChangeLeavesTheOtherContestsAlone(): void
    {
        $site = $this->site();

        foreach (['gala', 'other'] as $contest) {
            $site->open(Site::contest($contest, [new Division('42', 'Group')]));
            $site->enter($contest.'-1', contest: $contest);
            $site->enter($contest.'-2', 'bob', contest: $contest);

            foreach (['jo', 'kim', 'lou'] as $judge) {
                $site->jury->seat($contest, '42', $judge, true);
            }
        }

        $site->judging();

        foreach (['gala', 'other'] as $contest) {
            foreach ([['-1', 'jo', 5], ['-1', 'kim', 8], ['-1', 'lou', 8], ['-2', 'jo', 6]] as [$entry, $judge, $score]) {
                $site->jury->score($contest, $contest.$entry, $judge, Site::grid($score));
            }
        }

        $other = $site->show('other');
        $site->jury->score('gala', 'gala-1', 'jo', Site::grid(9));
        $site->registry->configure(new Contest('gala', 'Changed', [new Division('42', 'Renamed')], new DateTimeImmutable('2026-04-01 UTC'), new DateTimeImmutable('2026-06-01 UTC')), Site::timetable(), false, false);

        self::assertEquals($other, $site->show('other'));
        $show = $site->show();
        self::assertSame(['Changed', false, 'Renamed'], [$show->contest->name, $show->published, $show->contest->divisions[0]->label]);
        self::assertSame([Site::grid(9), Site::grid(6)], [$show->scores['gala-1']['jo']->scores, $show->scores['gala-2']['jo']->scores]);

        // Two awards, the one of a division with its division.
        $site->registry->configure($show->contest, Site::timetable(), true, false);
        $site->poll->cast($site->show(), 'badge-1', 'gala-2');
        $site->over();
        $site->ceremony->announce('gala');
        self::assertSame(['42', null], array_map(static fn (Award $award): ?string => $award->division, $site->show()->awards ?? []));
    }

    public function testDatesAreKeptInUtcWhateverTheirZone(): void
    {
        $site = $this->site();
        $toronto = new DateTimeZone('America/Toronto');
        $at = static fn (string $time): DateTimeImmutable => new DateTimeImmutable($time, $toronto);
        $site->registry->open(new Contest('gala', 'Gala', [new Division('solo', 'Solo')], $at('2026-11-01 00:30'), $at('2026-11-02 00:30')), new Timetable($at('2026-11-03 20:00'), $at('2026-11-03 18:00'), $at('2026-11-03 19:00'), $at('2026-11-03 18:30'), $at('2026-11-03 19:30')), true, true);
        $show = $site->show();
        $format = static fn (?DateTimeImmutable $moment): ?string => $moment?->format('d H:i e');

        self::assertSame(['01 04:30 UTC', '02 05:30 UTC', '04 01:00 UTC', '03 23:00 UTC', '04 00:00 UTC', '03 23:30 UTC', '04 00:30 UTC'], array_map($format, [$show->contest->opens, $show->contest->closes, $show->timetable->showAt, $show->timetable->judgingOpens, $show->timetable->judgingCloses, $show->timetable->voteOpens, $show->timetable->voteCloses]));
    }

    public function testTheListIsInOrderAndInPages(): void
    {
        $site = $this->site();

        foreach (['b' => 5, 'a' => 5, 'c' => 6, '42' => 4, 'hidden' => 7] as $id => $day) {
            $site->shows->create(new Show(Registrations::of(new Contest((string) $id, 'Contest '.$id, [new Division('solo', 'Solo')], new DateTimeImmutable('2026-04-0'.$day.' UTC'), new DateTimeImmutable('2026-06-01 UTC'))), published: 'hidden' !== $id));
        }

        self::assertSame(['c' => 'Contest c', 'a' => 'Contest a', 'b' => 'Contest b', 42 => 'Contest 42'], $site->shows->names(true, 0, 10));
        self::assertSame(['a', 'b'], array_keys($site->shows->names(true, 1, 2)));
        self::assertSame(['hidden' => 'Contest hidden'], $site->shows->names(false, 0, 10));
        self::assertSame([4, 1], [$site->shows->count(true), $site->shows->count(false)]);
    }

    public function testTheContestsOfAPersonByEachThingTheyDid(): void
    {
        $site = $this->site();

        foreach (['worn', 'registered', 'judged', 'scored', 'recused', 'nothing'] as $id) {
            $site->open(Site::contest($id));
            $site->registry->register($id, Site::entry('e-1', people: 'worn' === $id ? ['ada', 'bob'] : ['bob']), 'registered' === $id ? 'ada' : 'bob');
        }

        foreach (['judged', 'scored', 'recused'] as $id) {
            $site->jury->seat($id, '42', 'ada', true);
        }

        $site->jury->recuse('recused', 'e-1', 'ada');
        $site->judging();
        $site->jury->score('scored', 'e-1', 'ada', Site::grid(5));
        // The place in the jury goes, not what was done there.
        $this->connection()->executeStatement('DELETE FROM '.JudgeRecord::TABLE.' WHERE contest <> ?', ['judged']);
        $contests = $site->shows->of('ada');
        sort($contests);

        self::assertSame(['judged', 'recused', 'registered', 'scored', 'worn'], $contests);
        self::assertSame([], $site->shows->of('Ada'));

        foreach ($contests as $contest) {
            $site->registry->forget($contest, 'ada');
        }

        self::assertSame([], $site->shows->of('ada'));
    }

    /**
     * The driver of PostgreSQL cuts a text at its first null character: it would find somebody else, or keep half a text.
     */
    public function testANullCharacterFindsNobodyAndIsNotKept(): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');
        self::assertSame([], $site->shows->of("ada\0"));

        foreach ([static fn (): Show => $site->shows->get("gala\0"), static fn () => $site->registry->withdraw("gala\0", 'e-1'), static fn () => $site->registry->delete("gala\0")] as $change) {
            self::assertThrown(ContestNotFound::class, $change);
        }

        foreach ([
            static fn (): Status => $site->registry->register('gala', Entry::of('e-2', '42', ['bob'], "Fox\0y", 'Work'), 'bob'),
            static fn (): Status => $site->registry->register('gala', Entry::of('e-2', '42', ['bob'], 'Fox', "Work\0"), 'bob'),
            static fn (): Show => $site->shows->change('gala', static fn (Show $show): Show => $show->withRegistrations($show->registrations->register(Site::entry('e-2', people: ['bob'])->withMusic("a\0b"), new DateTimeImmutable('2026-05-01 UTC')), ['e-1' => 'ada', 'e-2' => 'bob'])),
            static fn () => $site->stage->draw('gala', "se\0ed", 0),
            static fn () => $site->registry->configure(Site::contest(divisions: [new Division('42', "Gr\0up")]), new Timetable(), true, true),
            static fn () => $site->registry->open(new Contest('new', "G\0la", Site::contest()->divisions, new DateTimeImmutable('2026-04-01 UTC'), new DateTimeImmutable('2026-06-01 UTC')), new Timetable(), true, true),
        ] as $change) {
            self::assertThrown(InvalidCosplayContest::class, $change);
        }

        self::assertSame(['e-1' => 'registered'], $site->statuses());
        self::assertNull($site->show()->seed);
        self::assertSame(1, $site->shows->count(true));
    }

    public function testARefusalLeavesTheTransactionOfTheApplicationUsable(): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');
        $site->judging();
        $this->connection()->beginTransaction();
        $site->poll->cast($site->show(), 'badge-7', 'e-1');
        self::assertThrown(ContestRefused::class, static fn () => $site->poll->cast($site->show(), 'badge-7', 'e-2'));
        self::assertThrown(ContestRefused::class, static fn () => $site->open());
        $site->poll->cast($site->show(), 'badge-8', 'e-2');
        $this->connection()->commit();

        self::assertCount(2, [...$this->other()->shows->votes('gala')]);
    }

    public function testAVoteForAContestDeletedMeanwhileFindsNone(): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');
        $site->judging();

        $opened = $site->show();
        $site->registry->delete('gala');

        self::assertThrown(ContestNotFound::class, static fn () => $site->poll->cast($opened, 'badge-7', 'e-1'));
    }

    public function testNothingIsWrittenOfWhatDidNotChange(): void
    {
        $site = $this->site();
        $site->open();
        $site->enter('e-1');

        $sequence = $this->connection()->fetchOne('SELECT MAX(seq) FROM '.EntryRecord::TABLE);
        $site->registry->correct('gala', Site::entry('e-1', photos: PhotoConsent::Public), false);

        self::assertSame($sequence, $this->connection()->fetchOne('SELECT MAX(seq) FROM '.EntryRecord::TABLE));
        self::assertSame($sequence, $this->connection()->fetchOne('SELECT entry FROM '.ContestantRecord::TABLE));
    }

    /**
     * @return list<int> the contests, divisions, entries, contestants, judges, scores, recusals and votes
     */
    protected function rows(): array
    {
        return array_map(fn (string $table): int => Rows::integer($this->connection()->fetchOne('SELECT COUNT(*) FROM '.$table)), [ContestRecord::TABLE, DivisionRecord::TABLE, EntryRecord::TABLE, ContestantRecord::TABLE, JudgeRecord::TABLE, ScoreRecord::TABLE, RecusalRecord::TABLE, VoteRecord::TABLE]);
    }

    abstract protected function connection(): Connection;

    protected function site(): Site
    {
        return new Site($this->connection());
    }

    /**
     * The site as another request finds it.
     */
    protected function other(): Site
    {
        return $this->site();
    }

    /**
     * @param class-string<Throwable> $class
     * @param Closure(): mixed        $change
     */
    protected static function assertThrown(string $class, Closure $change): void
    {
        try {
            $change();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);

            return;
        }

        self::fail('The change is refused.');
    }
}
