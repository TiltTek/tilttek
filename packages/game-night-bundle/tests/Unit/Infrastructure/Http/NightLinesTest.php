<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Table;
use Tilttek\GameNight\Vote\VoteOutcome;
use Tilttek\GameNightBundle\Application\ConfiguredVenues;
use Tilttek\GameNightBundle\Application\Contract\VenueDirectory;
use Tilttek\GameNightBundle\Infrastructure\Http\CandidateLine;
use Tilttek\GameNightBundle\Infrastructure\Http\MemberLine;
use Tilttek\GameNightBundle\Infrastructure\Http\NightLine;
use Tilttek\GameNightBundle\Infrastructure\Http\NightLines;
use Tilttek\GameNightBundle\Infrastructure\Http\NightPage;
use Tilttek\GameNightBundle\Infrastructure\Http\TableLine;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Members;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Titles;

#[CoversClass(CandidateLine::class)]
#[CoversClass(MemberLine::class)]
#[CoversClass(NightLine::class)]
#[CoversClass(NightLines::class)]
#[CoversClass(NightPage::class)]
#[CoversClass(TableLine::class)]
final class NightLinesTest extends TestCase
{
    private Site $site;

    private Members $members;

    private Titles $titles;

    private NightLines $lines;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
        $this->members = new Members();
        $this->titles = new Titles();
        $this->lines = $this->lines(new ConfiguredVenues(['club' => 'The club']));
    }

    private function lines(VenueDirectory $venues): NightLines
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, ?string $domain): string => $domain.':'.$id);

        return new NightLines($this->site->reader, $this->titles, $this->members, $venues, $this->site->clock, $translator);
    }

    public function testANightAsEachMemberReadsIt(): void
    {
        $this->full();
        $night = $this->site->nights->get('one');

        self::assertEquals(new NightLine('one', $night->startsAt, $night->endsAt, 'The club', 'Hal', NightStatus::Published, 5, 5, 2, true, false, false, $night->registration('dan'), 2, false), $this->lines->page($night, 'dan')->line);
        self::assertSame([null, 1, 2, null], array_map(fn (string $member): ?int => $this->lines->page($night, $member)->line->rank, ['ada', 'cleo', 'dan', 'zed']));
        self::assertSame([true, false], array_map(fn (string $member): bool => $this->lines->page($night, $member)->line->runs, ['hal', 'ada']));
    }

    public function testTheNamesAreForThoseWhoHoldAPlaceOrRunTheNight(): void
    {
        $this->full();
        $night = $this->site->nights->get('one');
        $names = ['Ada', 'Bob', 'tilttek_game_night:member.unnamed', 'Cléo', 'Dan'];

        foreach (['ada' => true, 'hal' => true, 'cleo' => false, 'zed' => false] as $viewer => $meets) {
            $page = $this->lines->page($night, $viewer);
            self::assertSame([$meets, $meets ? $names : []], [$page->meets, array_map(static fn (MemberLine $member): string => $member->name, $page->members)]);
            self::assertSame($meets ? [['Ada'], ['Bob']] : [[], []], array_map(static fn (TableLine $table): array => $table->members, $page->tables));
            // Those who are not named are not even asked for.
            self::assertSame($meets ? ['hal', 'ivy', 'ada', 'bob', 'eve', 'cleo', 'dan'] : ['hal', 'ivy'], array_last($this->members->asked));
        }

        self::assertEquals([
            new MemberLine('ada', 'Ada', true, true, 'first'),
            new MemberLine('bob', 'Bob', false, true, 'second'),
            new MemberLine('eve', 'tilttek_game_night:member.unnamed', true, true, null),
            new MemberLine('cleo', 'Cléo', false, false, null),
            new MemberLine('dan', 'Dan', true, false, null),
        ], $this->lines->page($night, 'hal')->members);
    }

    public function testTheTablesSayWhereTheViewerSitsAndFits(): void
    {
        $this->full();
        $night = $this->site->nights->get('one');

        self::assertEquals([
            new TableLine('first', 1, 2, 2, null, null, null, ['Ada'], true, false),
            new TableLine('second', 2, 3, 1, 'azul', 'Azul', 'Ivy', ['Bob'], false, true),
        ], $this->lines->page($night, 'ada')->tables);

        $fits = fn (string $viewer): array => array_map(static fn (TableLine $table): array => [$table->own, $table->fits], $this->lines->page($this->site->nights->get('one'), $viewer)->tables);
        // Nobody fits without a place at the night.
        self::assertSame([[false, false], [true, true]], $fits('bob'));
        self::assertSame([[false, false], [false, false]], $fits('cleo'));
        self::assertSame([[false, false], [false, false]], $fits('zed'));

        $this->site->nights->seat('one', 'ada', null);
        self::assertSame([[false, true], [true, true]], $fits('bob'));
        self::assertSame([[false, true], [false, true]], $fits('ada'));
        $this->site->nights->seat('one', 'eve', 'second');
        self::assertSame([[false, true], [false, false]], $fits('ada'));
    }

    public function testNobodyReadsWhoVotedForWhat(): void
    {
        $this->full();
        $this->site->nights->propose('one', ['azul', 'chess']);
        self::assertSame([0, VoteOutcome::NoVotes], [$this->lines->page($this->site->nights->get('one'), 'ada')->votes, $this->lines->page($this->site->nights->get('one'), 'ada')->outcome]);

        $this->site->nights->vote('one', 'ada', 'chess');
        $this->site->nights->vote('one', 'dan', 'chess');
        $this->site->nights->vote('one', 'bob', 'azul');

        $page = $this->lines->page($this->site->nights->get('one'), 'bob');

        self::assertSame([3, VoteOutcome::Winner], [$page->votes, $page->outcome]);
        self::assertEquals([new CandidateLine('chess', 'Chess', 2, 67, true, false), new CandidateLine('azul', 'Azul', 1, 33, false, true)], $page->candidates);
        self::assertSame([false, false], array_map(static fn (CandidateLine $candidate): bool => $candidate->own, $this->lines->page($this->site->nights->get('one'), 'hal')->candidates));
    }

    public function testWhatTheApplicationLostHasWords(): void
    {
        $this->site->catalog->add('lost', $this->site->catalog->get('azul')->details());
        $startsAt = new DateTimeImmutable('2027-03-20 19:00 UTC');
        $this->site->nights->plan('one', $startsAt, $startsAt->modify('+1 hour'), 'cellar', 'gone', [new Table('first', 2, 'lost', 'away')]);
        $this->site->nights->publish('one');
        $this->site->nights->propose('one', ['lost']);
        $this->site->nights->register('one', 'closed');

        $page = $this->lines->page($this->site->nights->get('one'), 'gone');
        $unnamed = 'tilttek_game_night:member.unnamed';

        self::assertSame(['tilttek_game_night:night.unnamed_venue', $unnamed], [$page->line->venue, $page->line->host]);
        self::assertSame(['lost', $unnamed, 'lost', $unnamed], [$page->tables[0]->title, $page->tables[0]->leader, $page->candidates[0]->title, $page->members[0]->name]);
        self::assertSame([[], []], [$this->lines->names([], 'ada'), $this->lines->titles([])]);
    }

    public function testTheDirectoryHidesAMemberFromTheOneWhoLooks(): void
    {
        $this->members->blocked = ['cleo' => ['hal', 'ada']];
        $this->site->night(members: ['ada', 'cleo']);
        $night = $this->site->nights->get('one');
        $unnamed = 'tilttek_game_night:member.unnamed';
        $names = fn (string $viewer): array => [$this->lines->of([$night], $viewer)[0]->host, ...array_map(static fn (MemberLine $member): string => $member->name, $this->lines->page($night, $viewer)->members)];

        self::assertSame([[$unnamed, $unnamed, 'Cléo'], ['Hal', 'Ada', 'Cléo']], [$names('cleo'), $names('ada')]);
        self::assertSame(['ada' => $unnamed], $this->lines->names(['ada'], 'cleo'));
    }

    public function testAListAsksForItsNamesOnce(): void
    {
        $this->site->night(members: ['ada', 'bob', 'cleo']);
        $this->site->night('two', host: 'ivy');
        $this->site->night('three', host: 'hal');

        $lines = $this->lines->of([$this->site->nights->get('three'), $this->site->nights->get('one'), $this->site->nights->get('two')], 'cleo');

        self::assertSame([['three', 'Hal', null], ['one', 'Hal', 1], ['two', 'Ivy', null]], array_map(static fn (NightLine $line): array => [$line->id, $line->host, $line->rank], $lines));
        self::assertSame([[['hal', 'ivy']], []], [$this->members->asked, $this->titles->asked]);
        self::assertSame([], $this->lines->of([], 'cleo'));
        self::assertCount(1, $this->members->asked);
    }

    public function testAPageAsksForItsNamesAndItsTitlesOnce(): void
    {
        $this->full();
        $this->site->nights->propose('one', ['azul', 'chess']);
        $this->lines->page($this->site->nights->get('one'), 'hal');

        self::assertSame([[['hal', 'ivy', 'ada', 'bob', 'eve', 'cleo', 'dan']], [['azul', 'chess']]], [$this->members->asked, $this->titles->asked]);
    }

    public function testEachVenueIsAskedOnce(): void
    {
        $venues = $this->createMock(VenueDirectory::class);
        $venues->expects(self::once())->method('names')->with(self::identicalTo(['club', 'cafe']))->willReturn(['cafe' => 'The café']);
        $nights = [];

        foreach (['one' => 'club', 'two' => 'club', 'three' => 'cafe'] as $id => $venue) {
            $nights[] = $this->site->nights->plan($id, new DateTimeImmutable('2027-03-20 19:00 UTC'), new DateTimeImmutable('2027-03-20 20:00 UTC'), $venue, 'hal');
        }

        self::assertSame(['tilttek_game_night:night.unnamed_venue', 'tilttek_game_night:night.unnamed_venue', 'The café'], array_map(static fn (NightLine $line): string => $line->venue, $this->lines($venues)->of($nights, 'ada')));
    }

    public function testEachTitleIsAskedOnce(): void
    {
        $this->lines->titles(['azul', 'azul', 'chess']);

        self::assertSame([['azul', 'chess']], $this->titles->asked);
    }

    public function testWhenANightIsOpenStartedAndEnded(): void
    {
        $this->site->night();
        $read = function (): array {
            $line = $this->lines->of([$this->site->nights->get('one')], 'ada')[0];

            return [$line->open, $line->started, $line->ended];
        };

        self::assertSame([true, false, false], $read());
        $this->site->clock->modify('2027-03-20 18:59:59 UTC');
        self::assertSame([true, false, false], $read());
        $this->site->clock->modify('2027-03-20 19:00:00 UTC');
        self::assertSame([false, true, false], $read());
        $this->site->clock->modify('2027-03-20 21:59:59 UTC');
        self::assertSame([false, true, false], $read());
        $this->site->clock->modify('2027-03-20 22:00:00 UTC');
        self::assertSame([false, true, true], $read());

        $this->site->clock->modify('2027-03-20 18:00:00 UTC');
        $this->site->nights->cancel('one');
        self::assertSame([false, false, false], $read());
    }

    /**
     * Two tables: `ada` and her guest fill the first, `bob` sits at the second, and `eve` and her guest sit nowhere yet.
     * They hold the five places: `cleo` waits, then `dan`.
     */
    private function full(): void
    {
        $this->site->night(seats: 2);
        $this->site->nights->addTable('one', new Table('second', 3, 'azul', 'ivy'));

        foreach (['ada' => true, 'bob' => false, 'eve' => true, 'cleo' => false, 'dan' => true] as $member => $guest) {
            $this->site->nights->register('one', $member, $guest);
        }

        $this->site->nights->seat('one', 'ada', 'first');
        $this->site->nights->seat('one', 'bob', 'second');
    }
}
