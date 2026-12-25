<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\ScheduleNotFound;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionSchedulerBundle\Application\NewId;
use Tilttek\SessionSchedulerBundle\Application\NoCampaigns;
use Tilttek\SessionSchedulerBundle\Application\NoMemberDirectory;
use Tilttek\SessionSchedulerBundle\Application\NoSessionAccess;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ScheduleReader::class)]
#[CoversClass(SeriesSession::class)]
#[CoversClass(NewId::class)]
#[CoversClass(NoCampaigns::class)]
#[CoversClass(NoMemberDirectory::class)]
#[CoversClass(NoSessionAccess::class)]
final class ScheduleReaderTest extends TestCase
{
    public function testASeriesIsForItsTableAndASessionForItsSubstituteToo(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$given, $other] = $site->plan(weeks: 2);
        $site->scheduler->substitute($given->id, 'sub', 'gm');
        $reader = $site->reader;
        $reads = static fn (string $member): array => array_map(static function (callable $read): bool {
            try {
                $read();
            } catch (ScheduleNotFound) {
                return false;
            }

            return true;
        }, [
            'series' => static fn (): Series => $reader->series('series', $member),
            'run' => static fn (): Series => $reader->run('series', $member),
            'given' => static fn (): SeriesSession => $reader->session($given->id, $member),
            'other' => static fn (): SeriesSession => $reader->session($other->id, $member),
            'run given' => static fn (): SeriesSession => $reader->runSession($given->id, $member),
        ]);

        self::assertSame(['series' => true, 'run' => true, 'given' => true, 'other' => true, 'run given' => true], $reads('gm'));
        self::assertSame(['series' => true, 'run' => false, 'given' => true, 'other' => true, 'run given' => false], $reads('ada'));
        self::assertSame(['series' => false, 'run' => false, 'given' => true, 'other' => false, 'run given' => false], $reads('sub'));
        self::assertSame(['series' => false, 'run' => false, 'given' => false, 'other' => false, 'run given' => false], $reads('stranger'));
    }

    public function testWhatIsForbiddenReadsAsWhatDoesNotExist(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $message = static function (callable $read): string {
            try {
                $read();
            } catch (ScheduleNotFound $scheduleNotFound) {
                return $scheduleNotFound->getMessage();
            }

            return 'read';
        };

        self::assertSame(str_replace('gone', 'series', $message(static fn (): Series => $site->reader->series('gone', 'eve'))), $message(static fn (): Series => $site->reader->series('series', 'eve')));
        self::assertSame(str_replace('gone', 'series', $message(static fn (): Series => $site->reader->run('gone', 'ada'))), $message(static fn (): Series => $site->reader->run('series', 'ada')));
        self::assertSame(str_replace('gone', $session->id, $message(static fn (): SeriesSession => $site->reader->session('gone', 'eve'))), $message(static fn (): SeriesSession => $site->reader->session($session->id, 'eve')));
        self::assertSame(str_replace('gone', $session->id, $message(static fn (): SeriesSession => $site->reader->runSession('gone', 'ada'))), $message(static fn (): SeriesSession => $site->reader->runSession($session->id, 'ada')));
    }

    public function testTheListsOfAMember(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$first, $second, $third] = $site->plan();
        $site->scheduler->cancel($second->id, 'gm');
        $ids = static fn (array $read): array => array_map(static fn (SeriesSession $one): string => $one->session->id, $read);
        $series = $site->reader->series('series', 'ada');

        self::assertSame([[$first->id, $third->id], 2], [$ids($site->reader->coming('ada', 0, 10)), $site->reader->countComing('ada')]);
        self::assertSame([$third->id], $ids($site->reader->coming('ada', 1, 1)));
        self::assertEquals($series, $site->reader->coming('ada', 0, 1)[0]->series);
        self::assertSame([1, 0], [$site->reader->countSeriesOf('ada'), $site->reader->countSeriesOf('eve')]);
        self::assertEquals([$series], $site->reader->seriesOf('ada', 0, 1));
        self::assertSame([$first->id, $second->id, $third->id], $ids($site->reader->comingIn($series, 10)));
        self::assertSame([$first->id], $ids($site->reader->comingIn($series, 1)));

        $site->at('2027-03-12 19:00:01 America/Toronto');

        self::assertSame([[$second->id, $first->id], [$third->id]], [$ids($site->reader->pastIn($series, 10)), $ids($site->reader->comingIn($series, 10))]);
        self::assertSame([$second->id], $ids($site->reader->pastIn($series, 1)));
        self::assertEquals($site->clock->now(), $site->reader->now());
    }

    public function testACalendarHoldsAMonthBackAndAYearAheadWithoutTheAbsences(): void
    {
        $site = Site::sqlite();
        $site->series();

        $now = $site->clock->now();
        $starts = ['old' => '-31 days -1 second', 'back' => '-31 days', 'soon' => '+1 day', 'away' => '+2 days', 'far' => '+366 days', 'later' => '+366 days +1 second'];

        foreach ($starts as $id => $start) {
            $site->store->save(new Session($id, 'series', $now->modify($start), 60));
        }

        $site->scheduler->absent('away', 'ada');
        $site->scheduler->confirm('soon', 'ada');

        $ids = static fn (string $member, int $limit): array => array_map(static fn (SeriesSession $read): string => $read->session->id, $site->reader->calendar($member, $limit));

        self::assertSame([['back', 'soon', 'far'], ['back', 'soon', 'away', 'far'], ['back', 'soon']], [$ids('ada', 10), $ids('bob', 10), $ids('bob', 2)]);
    }

    public function testTheTableOfASession(): void
    {
        $site = Site::sqlite();
        $site->series();
        [$session] = $site->plan(weeks: 1);
        $kept = $session->withGameMaster('sub')->withReply('ada', Reply::Absent)->withReply('former', Reply::Coming)->withReply('sub', Reply::Coming);
        $read = new SeriesSession($kept, $site->scheduler->series('series'));

        self::assertSame(['sub', ['sub', 'ada', 'bob'], 1], [$read->gameMaster(), $read->members(), $read->present()]);
        self::assertSame([Reply::Absent, null, null, Reply::Coming], [$read->reply('ada'), $read->reply('bob'), $read->reply('former'), $read->reply('sub')]);
        self::assertSame([true, true, false], [$read->takesPart('sub'), $read->takesPart('bob'), $read->takesPart('gm')]);
        self::assertSame('gm', new SeriesSession($session, $read->series)->gameMaster());
    }

    public function testNothingIsGivenUntilTheApplicationGivesIt(): void
    {
        $campaigns = new NoCampaigns();

        self::assertSame([[], [], [], [], null], [$campaigns->names(['c']), $campaigns->runBy('gm'), $campaigns->members('c'), new NoMemberDirectory()->names(['ada']), new NoSessionAccess()->member()]);
    }

    public function testTheIdentifierOfASeriesComesFromTheKeyOfItsForm(): void
    {
        $key = NewId::key();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $key);
        self::assertSame('series-'.$key, NewId::series($key));

        foreach ([null, '', substr($key, 1), $key.'0', $key."\n", strtoupper('a'.substr($key, 1)), ' '.$key] as $wrong) {
            self::assertMatchesRegularExpression('/^series-[0-9a-f]{32}$/D', NewId::series($wrong));
            self::assertNotSame('series-'.$wrong, NewId::series($wrong));
        }
    }

    public function testASessionWhoseSeriesIsGoneIsNotFound(): void
    {
        $site = Site::sqlite();
        $store = self::createStub(SessionStore::class);
        $store->method('session')->willReturn(new Session('a', 'gone', $site->clock->now(), 60, gameMaster: 'sub'));
        $reader = new ScheduleReader($store, $site->store, $site->clock);

        $this->expectException(ScheduleNotFound::class);

        $reader->session('a', 'sub');
    }

    public function testThePlayersPresentAreThoseWhoAreNotAbsent(): void
    {
        $site = Site::sqlite();
        $site->series(players: ['ada', 'bob', 'cleo']);
        [$session] = $site->plan();
        $site->scheduler->absent($session->id, 'ada');
        $site->scheduler->confirm($session->id, 'bob');

        self::assertSame(2, $site->reader->session($session->id, 'gm')->present());
    }
}
