<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlayExport;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlayLine;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlayLines;
use Tilttek\PlayLogBundle\Infrastructure\Http\SeatLine;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Endless;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Players;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Site;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Titles;

#[CoversClass(PlayExport::class)]
#[CoversClass(PlayLine::class)]
#[CoversClass(PlayLines::class)]
#[CoversClass(SeatLine::class)]
final class PlayLinesTest extends TestCase
{
    private Site $site;

    private Players $players;

    private Titles $titles;

    private PlayLines $lines;

    private PlayExport $export;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
        $this->site->access->groups = ['ada' => ['club' => 'The Club']];

        $this->players = new Players();
        $this->titles = new Titles();
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, ?string $domain): string => $domain.':'.$id);
        $this->lines = new PlayLines($this->titles, $this->players, $this->site->access, $translator);
        $this->export = new PlayExport($this->site->reader, $this->lines);
    }

    public function testAPlayIsReadWithItsNames(): void
    {
        $this->site->play(with: ['bob', 'zed'], group: 'club');
        $this->site->log->confirm('one', 'bob');
        [$line] = $this->read('ada');

        self::assertSame(['one', 'Azul', Result::Competitive, 45, 'The Club', 'At the club', 'Ada', true, false], [$line->id, $line->game, $line->result, $line->minutes, $line->group, $line->place, $line->recorder, $line->own, $line->declined]);
        self::assertSame('2027-03-10 20:00', $line->playedAt?->format('Y-m-d H:i'));
        self::assertEquals([
            new SeatLine('Ada', 40, true, true, false),
            new SeatLine('Bob', 30, false, false, false),
            new SeatLine('tilttek_play_log:seat.unnamed', 30, false, false, true),
            new SeatLine('tilttek_play_log:seat.guest', 20, false, false, false),
        ], $line->seats);
        self::assertSame($line->seats[0], $line->seat());
        self::assertSame(['club', false], [$line->readers, $line->isReadByOthers()]);

        // Bob does not play in the group, and Zed has not confirmed.
        [$line] = $this->read('bob');
        self::assertSame([PlayLine::OTHER_GROUP, true], [$line->readers, $line->isReadByOthers()]);
        self::assertSame([null, false, 'Ada', $line->seats[1]], [$line->group, $line->own, $line->recorder, $line->seat()]);
        self::assertSame('tilttek_play_log:seat.guest', $line->seats[2]->name);
    }

    public function testAMemberWhoDeclinedHoldsNoSeat(): void
    {
        $this->site->play();
        $this->site->log->decline('one', 'bob');
        [$line] = $this->read('bob');

        self::assertSame([true, null], [$line->declined, $line->seat()]);
        self::assertSame(['', false], [$line->readers, $line->isReadByOthers()]);
    }

    public function testABlockedMemberIsNotNamed(): void
    {
        $this->site->play();
        $this->site->log->confirm('one', 'bob');

        $this->players->blocked = [['bob', 'ada']];

        self::assertSame(['Ada', 'tilttek_play_log:seat.unnamed'], [$this->read('ada')[0]->seats[0]->name, $this->read('ada')[0]->seats[1]->name]);
        self::assertSame('tilttek_play_log:seat.unnamed', $this->read('bob')[0]->recorder);
        self::assertSame(['ada' => 'Ada'], $this->lines->known(['ada', 'bob'], 'ada'));

        foreach ([$this->export->csv(PlayQuery::ofMember('ada'), 'ada'), $this->export->json(PlayQuery::ofMember('ada'), 'ada')] as $file) {
            self::assertStringContainsString('Ada', $file);
            self::assertStringNotContainsStringIgnoringCase('bob', $file);
        }
    }

    public function testADirectoryThatNamesMoreThanAskedIsNotFollowed(): void
    {
        $directory = self::createStub(PlayerDirectory::class);
        $directory->method('names')->willReturn(['ada' => 'Ada', 'bob' => 'Bob']);
        $lines = new PlayLines($this->titles, $directory, $this->site->access, self::createStub(TranslatorInterface::class));

        self::assertSame(['ada' => 'Ada'], $lines->known(['ada'], 'cleo'));
    }

    public function testAPageAsksForItsTitlesAndItsNamesOnce(): void
    {
        $this->site->play('one');
        $this->site->play('two', with: ['cleo'], by: 'bob');

        $plays = [$this->site->log->play('one'), $this->site->log->play('two')];
        self::assertCount(2, $this->lines->of($plays, 'ada'));

        self::assertSame([[['azul']], [['ada', 'bob', 'cleo']]], [$this->titles->asked, $this->players->asked]);

        self::assertSame([[], [], []], [$this->lines->of([], 'ada'), $this->lines->titles([]), $this->lines->names([], 'ada')]);
        self::assertSame([1, 1], [\count($this->titles->asked), \count($this->players->asked)]);
        self::assertSame(['azul' => 'Azul', 'gone' => 'gone'], $this->lines->titles(['azul', 'azul', 'gone']));
        self::assertSame(['azul', 'gone'], $this->titles->asked[1]);
    }

    public function testTheFileForASpreadsheet(): void
    {
        $this->site->play('two', [], at: null);
        $this->site->log->record(new Play('one', 'chess', 'ada', [new Seat('ada', -5, true), new Seat('bob'), new Seat()], Result::Competitive, new DateTimeImmutable('2027-03-10 20:00 UTC'), 45, 'club', '=1+1, "here"'));
        $this->site->log->confirm('one', 'bob');

        self::assertSame(implode("\r\n", [
            'id,game,played_at,minutes,result,group,other_group,place,score,won,players,names',
            '"one","Chess","2027-03-10T20:00:00+00:00",45,"competitive","The Club",0,"\'=1+1, ""here""",-5,1,3,"Ada; Bob; tilttek_play_log:seat.guest"',
            '"two","Azul",,45,"competitive",,0,"At the club",40,1,2,"Ada; tilttek_play_log:seat.guest"',
            '',
        ]), $this->export->csv(PlayQuery::ofMember('ada'), 'ada'));

        // Bob won nothing and has no score.
        self::assertStringContainsString('"competitive",,1,"\'=1+1, ""here""",,0,3,', $this->export->csv(PlayQuery::ofMember('bob'), 'bob'));
        self::assertSame("id,game,played_at,minutes,result,group,other_group,place,score,won,players,names\r\n", $this->export->csv(PlayQuery::ofMember('zed'), 'zed'));
    }

    public function testTheFilesOfPlaysWithoutADateNorASeatOfTheirReader(): void
    {
        $this->site->play(with: [], at: null);
        $this->site->log->decline('one', 'ada');

        self::assertStringContainsString('"one","Azul",,45,"competitive",,0,"At the club",,0,2,', $this->export->csv(PlayQuery::recordedBy('ada'), 'ada'));
        self::assertStringContainsString('"played_at": null', $this->export->json(PlayQuery::recordedBy('ada'), 'ada'));
    }

    public function testNoCellOfASpreadsheetRunsAsAFormula(): void
    {
        $this->site->play();

        foreach (['=1' => "'=1", '+1' => "'+1", '-1' => "'-1", '@a' => "'@a", "\t1" => "'\t1", "\r1" => "'\r1", ' =1' => "' =1", "\n\n=1" => "'\n\n=1", '1=1' => '1=1', 'a@b' => 'a@b'] as $name => $cell) {
            $this->players->names['ada'] = (string) $name;
            self::assertStringContainsString('"'.$cell.'; ', $this->export->csv(PlayQuery::ofMember('ada'), 'ada'));
        }
    }

    public function testTheFileForAnotherApplication(): void
    {
        $this->site->play(with: [], group: 'club');
        $this->players->names['ada'] = 'Zoé / Ada';
        $json = $this->export->json(PlayQuery::ofMember('ada'), 'ada');

        self::assertStringContainsString("\n        {\n            \"id\": \"one\"", $json);
        self::assertStringContainsString('Zoé / Ada', $json);
        self::assertSame(['plays' => [[
            'id' => 'one',
            'game' => 'Azul',
            'played_at' => '2027-03-10T20:00:00+00:00',
            'minutes' => 45,
            'result' => 'competitive',
            'group' => 'The Club',
            'other_group' => false,
            'place' => 'At the club',
            'seats' => [
                ['name' => 'Zoé / Ada', 'score' => 40, 'won' => true, 'you' => true],
                ['name' => 'tilttek_play_log:seat.guest', 'score' => 20, 'won' => false, 'you' => false],
            ],
        ]]], json_decode($json, true, flags: \JSON_THROW_ON_ERROR));
        $this->site->play('two', group: 'club');
        $this->site->log->confirm('two', 'bob');

        $file = $this->export->json(PlayQuery::ofMember('bob'), 'bob');
        self::assertStringContainsString("\"group\": null,\n            \"other_group\": true", $file);
        self::assertStringNotContainsStringIgnoringCase('the club"', str_replace('At the club"', '', $file));
        self::assertSame(['plays' => []], json_decode($this->export->json(PlayQuery::ofMember('zed'), 'zed'), true, flags: \JSON_THROW_ON_ERROR));
    }

    public function testAFileHoldsTheLatestPlaysUpToItsBound(): void
    {
        $catalog = new Endless(new Play('one', 'azul', 'ada', [new Seat('ada', confirmed: true)]));
        $export = new PlayExport(new PlayReader($this->site->log, $catalog, $this->site->access), $this->lines);

        self::assertCount(10_000 + 2, explode("\r\n", $export->csv(PlayQuery::ofMember('ada'), 'ada')));
        self::assertSame(range(0, 9_800, 200), $catalog->offsets);

        [$catalog->offsets, $catalog->pages] = [[], 1];
        self::assertCount(202, explode("\r\n", $export->csv(PlayQuery::ofMember('ada'), 'ada')));
        self::assertSame([0, 200], $catalog->offsets);
    }

    /**
     * @return list<PlayLine>
     */
    private function read(string $viewer): array
    {
        return $this->lines->of([$this->site->reader->play('one', $viewer)], $viewer);
    }
}
