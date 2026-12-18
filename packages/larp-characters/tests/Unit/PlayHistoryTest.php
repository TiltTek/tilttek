<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\PlayHistory;
use Tilttek\LarpCharacters\PlayRecord;
use Tilttek\LarpCharacters\PlayRole;
use Tilttek\LarpCharacters\Reader;
use Tilttek\LarpCharacters\Sharing;

#[CoversClass(PlayHistory::class)]
#[CoversClass(PlayRecord::class)]
#[CoversClass(PlayRole::class)]
#[CoversClass(Reader::class)]
#[CoversClass(Sharing::class)]
final class PlayHistoryTest extends TestCase
{
    private function history(): PlayHistory
    {
        return PlayHistory::of('marie')
            ->withRecord(new PlayRecord('Passes', 2024, PlayRole::Player, 'Aldric'))
            ->withRecord(new PlayRecord('Mountains', 2026, PlayRole::Organiser))
            ->withRecord(new PlayRecord('Embers', 2024, PlayRole::NonPlayer, 'The ferryman', true));
    }

    public function testNobodyElseReadsAResumeBeforeTheConsent(): void
    {
        $history = $this->history();

        self::assertSame('marie', $history->owner);
        self::assertSame(Sharing::Nobody, $history->sharing);
        self::assertSame([], $history->teams);
        self::assertNull($history->consentedAt);
        self::assertSame(['Mountains', 'Passes', 'Embers'], array_map(static fn (PlayRecord $record): string => $record->game, $history->readBy(Reader::person('marie'))));
        self::assertSame([], $history->readBy(Reader::person('sam')));
        self::assertSame([], $history->readBy(Reader::teamOf('passes')));
        self::assertSame([], $history->readBy(Reader::anybody()));
    }

    public function testTheTeamsNamedReadTheRecordsNotHidden(): void
    {
        $at = new DateTimeImmutable('2026-12-16 20:00 UTC');
        $history = $this->history()->sharedWithTeamsOf($at, 'passes', 'embers', 'passes');

        self::assertSame(Sharing::Organisers, $history->sharing);
        self::assertSame(['passes', 'embers'], $history->teams);
        self::assertSame($at, $history->consentedAt);
        self::assertSame(['Mountains', 'Passes'], array_map(static fn (PlayRecord $record): string => $record->game, $history->readBy(Reader::teamOf('passes'))));
        self::assertSame([], $history->readBy(Reader::teamOf('mountains')));
        self::assertSame([], $history->readBy(Reader::person('sam')));
        self::assertSame([], $history->readBy(Reader::anybody()));
        self::assertCount(3, $history->readBy(Reader::person('marie')));
        self::assertSame(['mountains'], $history->sharedWithTeamsOf($at, 'mountains')->teams);
        self::assertSame(['passes', 'embers'], $history->sharedWithTeamsOf($at, 'passes', 'passes', 'embers')->teams);
    }

    public function testTheRecordsReadAreAList(): void
    {
        $history = PlayHistory::of('marie')
            ->withRecord(new PlayRecord('Hidden', 2026, PlayRole::Player, null, true))
            ->withRecord(new PlayRecord('Shown', 2025))
            ->sharedWithEveryone(new DateTimeImmutable());

        self::assertEquals([new PlayRecord('Shown', 2025)], $history->readBy(Reader::anybody()));
    }

    public function testEveryoneReadsTheRecordsNotHiddenOnceShared(): void
    {
        $at = new DateTimeImmutable('2026-12-16 20:00 UTC');
        $history = $this->history()->sharedWithTeamsOf($at, 'passes')->sharedWithEveryone($at);

        self::assertSame(Sharing::Everyone, $history->sharing);
        self::assertSame([], $history->teams);
        self::assertCount(2, $history->readBy(Reader::anybody()));
        self::assertCount(2, $history->readBy(Reader::teamOf('mountains')));
        self::assertCount(2, $history->readBy(Reader::person('sam')));
    }

    public function testTheConsentIsTakenBackAtOnce(): void
    {
        $history = $this->history()->sharedWithEveryone(new DateTimeImmutable())->private();

        self::assertSame(Sharing::Nobody, $history->sharing);
        self::assertNull($history->consentedAt);
        self::assertSame([], $history->readBy(Reader::anybody()));
        self::assertCount(3, $history->readBy(Reader::person('marie')));
    }

    public function testARecordIsHiddenOrShown(): void
    {
        $record = new PlayRecord('Passes', 2024);

        self::assertSame(PlayRole::Player, $record->role);
        self::assertNull($record->character);
        self::assertFalse($record->hidden);
        self::assertTrue($record->withHidden()->hidden);
        self::assertFalse($record->withHidden()->withHidden(false)->hidden);
        self::assertSame('Passes', $record->withHidden()->game);
        self::assertSame(2024, $record->withHidden()->year);
        self::assertSame('Aldric', new PlayRecord('P', PlayRecord::FIRST_YEAR, PlayRole::NonPlayer, 'Aldric')->withHidden()->character);
        self::assertSame(PlayRole::NonPlayer, new PlayRecord('P', PlayRecord::LAST_YEAR, PlayRole::NonPlayer)->withHidden()->role);
    }

    public function testTheRecordsAreBounded(): void
    {
        $records = array_fill(0, PlayHistory::MAX_RECORDS, new PlayRecord('P', 2000));
        $history = PlayHistory::of('marie')->withRecords(...$records);

        self::assertCount(PlayHistory::MAX_RECORDS, $history->records);

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A résumé holds 500 records at most.');

        $history->withRecord(new PlayRecord('P', 2000));
    }

    public function testTheTeamsAreBounded(): void
    {
        $at = new DateTimeImmutable();
        $games = array_map(static fn (int $index): string => 'g'.$index, range(1, PlayHistory::MAX_TEAMS));

        self::assertCount(PlayHistory::MAX_TEAMS, PlayHistory::of('marie')->sharedWithTeamsOf($at, ...$games)->teams);

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A résumé is shared with the teams of 1 to 50 games.');

        PlayHistory::of('marie')->sharedWithTeamsOf($at, ...[...$games, 'extra']);
    }

    public function testNoTeamIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);

        PlayHistory::of('marie')->sharedWithTeamsOf(new DateTimeImmutable());
    }

    public function testATeamIsAnIdentifier(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A game identifier');

        PlayHistory::of('marie')->sharedWithTeamsOf(new DateTimeImmutable(), 'the passes');
    }

    public function testTheOwnerIsAnIdentifier(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('An owner identifier');

        PlayHistory::of('');
    }

    public function testAReaderIsAnIdentifier(): void
    {
        self::assertSame('sam', Reader::person('sam')->person);
        self::assertNull(Reader::person('sam')->team);
        self::assertSame('passes', Reader::teamOf('passes')->team);
        self::assertNull(Reader::teamOf('passes')->person);
        self::assertNull(Reader::anybody()->person);

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A reader identifier');

        Reader::person('a b');
    }

    public function testATeamReaderIsAnIdentifier(): void
    {
        $this->expectException(InvalidLarpCharacters::class);

        Reader::teamOf('a b');
    }

    public function testARecordOutOfItsYearsIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('The year of a résumé record is 1950 to 2200.');

        new PlayRecord('P', PlayRecord::FIRST_YEAR - 1);
    }

    public function testARecordAfterItsYearsIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);

        new PlayRecord('P', PlayRecord::LAST_YEAR + 1);
    }

    public function testARecordWithABadGameIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('The game of a résumé record');

        new PlayRecord(' ', 2000);
    }

    public function testARecordWithABadCharacterIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('The character of a résumé record');

        new PlayRecord('P', 2000, PlayRole::Player, "A\nB");
    }
}
