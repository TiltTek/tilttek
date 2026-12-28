<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure;

use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Domain\Model\PlayRecord;
use Tilttek\PlayLogBundle\Domain\Model\RefusalRecord;
use Tilttek\PlayLogBundle\Domain\Model\SeatRecord;
use Tilttek\PlayLogBundle\Infrastructure\Privacy\PlayLogPrivacy;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Busy;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Site;

#[CoversClass(PlayLogPrivacy::class)]
final class PlayLogPrivacyTest extends TestCase
{
    public function testTheExportHoldsEveryPlayOnceAndNamesNobodyElse(): void
    {
        $site = new Site(Database::sqlite());
        $site->access->groups = ['ada' => ['club' => 'The Club']];
        $site->play('logged', ['cleo'], 'club');
        $site->play('confirmed', ['ada'], by: 'bob', at: null);
        $site->log->confirm('confirmed', 'ada');
        $site->play('pending', ['ada'], by: 'bob');
        $site->play('declined', ['ada'], by: 'bob');
        $site->log->decline('declined', 'ada');
        $site->play('others', ['cleo'], by: 'bob');

        $site->play('unseated', [], at: '2027-03-09 20:00 UTC');
        $site->log->decline('unseated', 'ada');
        $site->log->lift('unseated', 'ada');

        $export = $this->privacy($site)->export(DataSubject::fromString('ada'));
        self::assertSame(['plays'], array_keys($export));
        $logged = [
            'id' => 'logged',
            'game' => 'azul',
            'played_at' => '2027-03-10T20:00:00+00:00',
            'minutes' => 45,
            'result' => 'competitive',
            'group' => 'club',
            'other_group' => false,
            'place' => 'At the club',
            'logged_by_them' => true,
            'players' => 3,
            'seat' => ['score' => 40, 'won' => true, 'confirmed' => true],
            'declined' => false,
        ];
        $seated = ['id' => 'confirmed', 'group' => null, 'logged_by_them' => false, 'seat' => ['score' => 30, 'won' => false, 'confirmed' => true]] + $logged;
        self::assertEquals([
            $logged,
            ['id' => 'unseated', 'played_at' => '2027-03-09T20:00:00+00:00', 'group' => null, 'players' => 2, 'seat' => null] + $logged,
            ['played_at' => null] + $seated,
            ['id' => 'pending', 'seat' => ['score' => 30, 'won' => false, 'confirmed' => false]] + $seated,
            ['id' => 'declined', 'seat' => null, 'declined' => true] + $seated,
        ], $export['plays']);

        foreach (['bob', 'cleo'] as $other) {
            self::assertStringNotContainsString($other, json_encode($export, \JSON_THROW_ON_ERROR));
        }
    }

    public function testTheExportSaysThatAnotherGroupReadsAPlayWithoutNamingIt(): void
    {
        $site = new Site(Database::sqlite());
        $site->access->groups = ['eve' => ['club' => 'The Club']];
        $site->play(with: ['bob', 'eve'], group: 'club');

        // Ada logged the play for the group, then left it.
        foreach (['ada' => ['club', true], 'bob' => [null, true], 'eve' => ['club', false]] as $member => $expected) {
            $plays = $this->privacy($site)->export(DataSubject::fromString($member))['plays'] ?? null;
            self::assertIsArray($plays);
            self::assertSame([[$expected[0]], [$expected[1]]], [array_column($plays, 'group'), array_column($plays, 'other_group')], $member);
        }
    }

    public function testTheExportReadsPastItsFirstPage(): void
    {
        $site = new Site(Database::sqlite());

        for ($number = 100; $number <= 300; ++$number) {
            $site->play('play-'.$number, []);
        }

        $plays = $this->privacy($site)->export(DataSubject::fromString('ada'))['plays'] ?? null;
        self::assertIsArray($plays);
        self::assertSame(array_map(static fn (int $number): string => 'play-'.$number, range(100, 300)), array_column($plays, 'id'));
    }

    public function testTheErasureLeavesNoTraceAndIsRunTwice(): void
    {
        $connection = Database::sqlite();
        $site = new Site($connection);
        $site->play('logged', ['cleo']);
        $site->play('confirmed', ['ada', 'cleo'], by: 'bob');
        $site->log->confirm('confirmed', 'ada');
        $site->play('pending', ['ada'], by: 'bob');
        $site->play('declined', ['ada'], by: 'bob');
        $site->log->decline('declined', 'ada');

        $privacy = $this->privacy($site);
        $report = $privacy->erase(DataSubject::fromString('ada'));

        self::assertEquals(ErasureReport::of('tilttek_play_log', [
            PlayRecord::TABLE => ErasureEffect::Deleted,
            SeatRecord::TABLE => ErasureEffect::Redacted,
            RefusalRecord::TABLE => ErasureEffect::Deleted,
        ]), $report);
        self::assertEquals($report, $privacy->erase(DataSubject::fromString('ada')));
        self::assertSame(['tilttek_play_log', []], [$privacy->module()->value, $privacy->export(DataSubject::fromString('ada'))]);
        self::assertNull($site->store->play('logged'));
        self::assertEquals([new Seat('bob', 40, true, true), new Seat(null, 30), new Seat('cleo', 30), new Seat(null, 20)], $site->store->play('confirmed')?->seats);
        self::assertSame([3, 1], [$site->store->count(PlayQuery::recordedBy('bob')), $site->store->count(PlayQuery::pendingFor('cleo'))]);

        foreach ([PlayRecord::TABLE => 'recorded_by', SeatRecord::TABLE => 'member', RefusalRecord::TABLE => 'member'] as $table => $column) {
            self::assertNotContains('ada', $connection->fetchFirstColumn(\sprintf('SELECT %s FROM %s', $column, $table)), $table);
        }
    }

    public function testAnErasureStartsOverWhenAPlayChangesFiveTimesInARowAtMost(): void
    {
        $site = new Site(Database::sqlite());
        $site->play('one');
        $site->play('two');

        $busy = new Busy($site->store);
        $busy->conflicts = 5;
        $privacy = new PlayLogPrivacy(new PlayLog($busy, $site->catalog), $site->store, $site->access);
        $privacy->erase(DataSubject::fromString('ada'));
        self::assertSame([0, 200], [$site->store->count(PlayQuery::recordedBy('ada')), $busy->limits[0]]);

        $site->play('one');
        $busy->conflicts = 6;

        $this->expectException(PlayConflict::class);
        $privacy->erase(DataSubject::fromString('ada'));
    }

    public function testTheConflictsOfTwoPlaysAreCountedApart(): void
    {
        $site = new Site(Database::sqlite());

        for ($number = 100; $number <= 300; ++$number) {
            $site->play('play-'.$number, []);
        }

        $busy = new Busy($site->store);
        $busy->conflicts = 3;
        // The second reading, once the first two hundred plays are gone, meets three conflicts more.
        $busy->again = 3;
        new PlayLogPrivacy(new PlayLog($busy, $site->catalog), $site->store, $site->access)->erase(DataSubject::fromString('ada'));

        self::assertSame(0, $site->store->count(PlayQuery::recordedBy('ada')));
        self::assertSame(0, $busy->left());
    }

    public function testSixConflictsAfterAPlayWentAreTooMany(): void
    {
        $site = new Site(Database::sqlite());

        for ($number = 100; $number <= 300; ++$number) {
            $site->play('play-'.$number, []);
        }

        $busy = new Busy($site->store);
        $busy->again = 6;

        $this->expectException(PlayConflict::class);
        new PlayLogPrivacy(new PlayLog($busy, $site->catalog), $site->store, $site->access)->erase(DataSubject::fromString('ada'));
    }

    public function testASubjectThatIsNoMemberHasNothing(): void
    {
        $privacy = $this->privacy(new Site(Database::sqlite()));

        self::assertSame([], $privacy->export(DataSubject::fromString('ada@example.org')));
        self::assertEquals($privacy->erase(DataSubject::fromString('ada')), $privacy->erase(DataSubject::fromString('ada@example.org')));
        self::assertSame([], $privacy->export(DataSubject::fromString('ada')));
    }

    private function privacy(Site $site): PlayLogPrivacy
    {
        return new PlayLogPrivacy($site->log, $site->store, $site->access);
    }
}
