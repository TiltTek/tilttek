<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\AttendeeLine;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\ScheduleLines;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesLine;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionLine;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\TitlePrecision;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Campaigns;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Members;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ScheduleLines::class)]
#[CoversClass(SessionLine::class)]
#[CoversClass(SeriesLine::class)]
#[CoversClass(AttendeeLine::class)]
final class ScheduleLinesTest extends TestCase
{
    private Site $site;

    private Campaigns $campaigns;

    private Members $members;

    private ScheduleLines $lines;

    #[Override]
    protected function setUp(): void
    {
        $this->site = Site::sqlite();
        $this->campaigns = new Campaigns();
        $this->members = new Members();
        // The keys of the catalogue, as they are.
        $this->lines = new ScheduleLines($this->campaigns, $this->members, $this->site->clock, new IdentityTranslator());
    }

    public function testATitleIsComparedWithThoseOfTheListAndThoseBesideIt(): void
    {
        $this->site->series();
        [$first, $second] = $this->site->plan();
        $morning = $this->site->scheduler->add('series', $second->startsAt->setTime(9, 0), 'gm');
        $read = fn (Session $session): SeriesSession => $this->site->reader->session($session->id, 'ada');
        $precisions = static fn (array $lines): array => array_column($lines, 'precision');

        self::assertSame([TitlePrecision::Day, TitlePrecision::Time, TitlePrecision::Time], $precisions($this->lines->sessions([$read($first), $read($morning), $read($second)], 'ada')));
        self::assertSame([TitlePrecision::Day, TitlePrecision::Day], $precisions($this->lines->sessions([$read($first), $read($second)], 'ada')));
        self::assertSame(TitlePrecision::Time, $this->lines->session($read($second), 'ada', $this->site->reader->sameDay($read($second)))->precision);
        self::assertSame(TitlePrecision::Day, $this->lines->session($read($first), 'ada', $this->site->reader->sameDay($read($first)))->precision);
    }

    public function testASessionAsEachMemberSeesIt(): void
    {
        $this->campaigns->names['campaign'] = 'The crypt';
        $this->site->series(quorum: 2);
        [$first, $second] = $this->site->plan();
        $this->site->scheduler->confirm($first->id, 'ada');
        $this->site->scheduler->absent($first->id, 'bob');
        $this->site->scheduler->substitute($first->id, 'sub', 'gm');
        $this->site->scheduler->reschedule($second->id, $second->startsAt->modify('+2 hours'), 'gm');

        $shown = $this->line($first->id, 'ada');
        self::assertSame([$first->id, 'series', 'The crypt', 'planned', false, false, true, 'Suzie', true, 'coming', true, false, false, 1, 2, 2], [$shown->id, $shown->series, $shown->campaign, $shown->status, $shown->offCalendar, $shown->moved, $shown->open, $shown->gameMaster, $shown->given, $shown->own, $shown->asked, $shown->runs, $shown->holds, $shown->present, $shown->players, $shown->quorum]);
        self::assertSame(['2027-03-05 19:00', '2027-03-05 22:00'], [$shown->startsAt->format('Y-m-d H:i'), $shown->endsAt->format('Y-m-d H:i')]);

        // The game master replaced does not play in it, and still changes it.
        $shown = $this->line($first->id, 'gm');
        self::assertSame([null, false, true, false], [$shown->own, $shown->asked, $shown->runs, $shown->holds]);
        $shown = $this->line($first->id, 'sub');
        self::assertSame(['member.you', true, false, false], [$shown->gameMaster, $shown->asked, $shown->runs, $shown->holds]);
        $shown = $this->line($second->id, 'gm');
        self::assertSame([true, true, 'member.you', false, 2], [$shown->moved, $shown->offCalendar, $shown->gameMaster, $shown->given, $shown->present]);

        // From the second it starts, whoever runs it marks it held.
        $this->site->at('2027-03-05 19:00 America/Toronto');
        self::assertSame([[false, true], [false, true], [false, false]], array_map(function (string $viewer) use ($first): array {
            $line = $this->line($first->id, $viewer);

            return [$line->open, $line->holds];
        }, ['gm', 'sub', 'ada']));

        $this->site->scheduler->hold($first->id, 'sub');
        self::assertSame(['held', false, false], [$this->line($first->id, 'sub')->status, $this->line($first->id, 'sub')->open, $this->line($first->id, 'sub')->holds]);
        $this->site->scheduler->cancel($second->id, 'gm');
        self::assertSame(['cancelled', false, false], [$this->line($second->id, 'gm')->status, $this->line($second->id, 'gm')->open, $this->line($second->id, 'gm')->holds]);
    }

    public function testALateAbsenceIsBetweenItsMemberAndTheGameMasters(): void
    {
        $this->site->series();
        [$session] = $this->site->plan();
        $this->site->scheduler->substitute($session->id, 'sub', 'gm');
        $this->site->at('2027-03-05 12:00 America/Toronto');
        $this->site->scheduler->absent($session->id, 'ada');

        $read = $this->read($session->id);
        $seen = fn (string $viewer): array => array_map(static fn (AttendeeLine $line): array => [$line->name, $line->reply, $line->runs], $this->lines->attendees($read, $viewer));

        self::assertSame(Reply::AbsentLate, $read->reply('ada'));
        self::assertSame([['member.you', 'none', true], ['Ada', 'absent-late', false], ['Bob', 'none', false]], $seen('sub'));
        self::assertSame([['Suzie', 'none', true], ['Ada', 'absent-late', false], ['Bob', 'none', false]], $seen('gm'));
        self::assertSame([['Suzie', 'none', true], ['member.you', 'absent-late', false], ['Bob', 'none', false]], $seen('ada'));
        self::assertSame([['Suzie', 'none', true], ['Ada', 'absent', false], ['member.you', 'none', false]], $seen('bob'));
        self::assertSame(4, $this->members->asked);
    }

    public function testASeriesAsAMemberSeesIt(): void
    {
        $this->campaigns->names['campaign'] = 'The crypt';
        $toronto = new DateTimeZone('America/Toronto');
        $start = new DateTimeImmutable('2027-03-05 19:00', $toronto);
        $series = static fn (string $rule): Series => new Series('s', 'campaign', 'gm', $start, RecurrenceRule::parse($rule), ['ada', 'bob'], 180, 2, 12, 6);

        [$line] = $this->lines->series([$series('FREQ=WEEKLY')], 'ada');
        self::assertSame(['s', 'The crypt', 'Greta', ['member.you', 'Bob'], '2027-03-05T19:00:00-05:00', 'weekly', null, 180, 2, 12, 6, false], [$line->id, $line->campaign, $line->gameMaster, $line->players, $line->startsAt->format(DateTimeInterface::ATOM), $line->repeat, $line->until, $line->minutes, $line->quorum, $line->notice, $line->reminder, $line->runs]);

        // The last day is a day; an end at a moment is read in the time zone of the table.
        [$day, $moment] = $this->lines->series([$series('FREQ=WEEKLY;UNTIL=20271231'), $series('FREQ=WEEKLY;UNTIL=20271231T040000Z')], 'gm');
        self::assertSame(['2027-12-31T00:00:00-05:00', '2027-12-30T23:00:00-05:00'], [$day->until?->format(DateTimeInterface::ATOM), $moment->until?->format(DateTimeInterface::ATOM)]);
        self::assertSame([true, 'member.you', 'kept'], [$day->runs, $day->gameMaster, $moment->repeat]);
    }

    public function testNamesThatAreMissingOrBlankHaveAText(): void
    {
        $this->members->names = ['bob' => 'Bob', 'gm' => ' ', 'zed' => 'bill 10', 'zoe' => 'Bill 9', 'amy' => 'amy', 'cat' => 'Cat'];
        $series = $this->site->series();
        [$session] = $this->site->plan();

        foreach ([[], ['campaign' => ''], ['campaign' => "  \n"]] as $names) {
            $this->campaigns->names = $names;
            self::assertSame('campaign.unnamed', $this->lines->campaign('campaign'));
            self::assertSame('campaign.unnamed', $this->line($session->id, 'bob')->campaign);
        }

        self::assertSame('member.unnamed', $this->line($session->id, 'bob')->gameMaster);
        self::assertSame(['member.unnamed', 'member.you'], $this->lines->series([$series], 'bob')[0]->players);

        // In a choice two members without a name are told apart; the names are in the order of a reader.
        $translator = new class extends IdentityTranslator {
            /**
             * @param array<mixed> $parameters
             */
            #[Override]
            public function trans(?string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return $domain.':'.$id.json_encode($parameters, \JSON_THROW_ON_ERROR);
            }
        };
        $lines = new ScheduleLines($this->campaigns, $this->members, $this->site->clock, $translator);
        self::assertSame(
            ['amy' => 'amy', 'zoe' => 'Bill 9', 'zed' => 'bill 10', 'cat' => 'Cat', 'ada' => 'tilttek_session_scheduler:member.numbered{"number":1}', 'gm' => 'tilttek_session_scheduler:member.numbered{"number":2}', 'bob' => 'tilttek_session_scheduler:member.you[]'],
            $lines->choices(['ada', 'cat', 'zed', 'gm', 'zoe', 'amy', 'gm', 'bob'], 'bob'),
        );
    }

    public function testTheNamesAreAskedOnceAPage(): void
    {
        $this->site->series('s1');
        $this->site->series('s2');
        $this->site->plan('s1');
        $this->site->plan('s2');

        $read = $this->site->reader->coming('ada', 0, 20);
        self::assertCount(6, $read);

        self::assertCount(6, $this->lines->sessions($read, 'ada'));
        self::assertSame([1, 1], [$this->campaigns->asked, $this->members->asked]);
        self::assertSame([['campaign'], ['gm']], [$this->campaigns->last, $this->members->last]);
        $this->lines->series([$this->site->scheduler->series('s1'), $this->site->scheduler->series('s2')], 'ada');
        self::assertSame([2, 2], [$this->campaigns->asked, $this->members->asked]);

        // Each name once, as a list.
        self::assertSame([['campaign'], ['gm', 'ada', 'bob']], [$this->campaigns->last, $this->members->last]);
        $this->lines->choices(['gm', 'gm', 'ada'], 'ada');
        self::assertSame(['gm', 'ada'], $this->members->last);
        $this->members->asked = 2;
        $crypt = static fn (string $id, string $campaign): Series => new Series($id, $campaign, 'gm', new DateTimeImmutable('2027-03-05'), RecurrenceRule::parse('FREQ=WEEKLY'), []);
        self::assertSame(['The crypt', 'The crypt', 'The tower'], array_column($this->lines->series([$crypt('a', 'crypt'), $crypt('b', 'crypt'), $crypt('c', 'tower')], 'gm'), 'campaign'));
        self::assertSame(['crypt', 'tower'], $this->campaigns->last);
        self::assertSame(['gm'], $this->members->last);
        $two = static fn (string $id, string $master): Series => new Series($id, 'crypt', $master, new DateTimeImmutable('2027-03-05'), RecurrenceRule::parse('FREQ=WEEKLY'), []);
        $this->lines->series([$two('a', 'gm'), $two('b', 'gm'), $two('c', 'ada')], 'gm');
        self::assertSame(['gm', 'ada'], $this->members->last);
        $this->campaigns->asked = 2;
        $this->members->asked = 2;

        // An empty page asks nothing.
        self::assertSame([[], [], []], [$this->lines->sessions([], 'ada'), $this->lines->series([], 'ada'), $this->lines->choices([], 'ada')]);
        self::assertSame([2, 2], [$this->campaigns->asked, $this->members->asked]);
    }

    private function line(string $session, string $viewer): SessionLine
    {
        return $this->lines->session($this->read($session), $viewer);
    }

    private function read(string $session): SeriesSession
    {
        $kept = $this->site->scheduler->session($session);

        return new SeriesSession($kept, $this->site->scheduler->series($kept->series));
    }
}
