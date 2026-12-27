<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\TableSafety\Boundary;
use Tilttek\TableSafety\ConsentChecklist;
use Tilttek\TableSafety\Exception\InvalidAnswer;
use Tilttek\TableSafety\Feedback\Feedback;
use Tilttek\TableSafety\Feedback\StarsAndWishes;
use Tilttek\TableSafety\LinesAndVeils;
use Tilttek\TableSafety\Participation;
use Tilttek\TableSafety\SessionZero\Answers;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafety\TableSettings;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalFeedbackStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalParticipationStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalSignalStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalTableStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what the other gave.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testATableIsNeverTakenForAnother(): void
    {
        $store = new DbalTableStore($this->connection);
        [$table, $spaced] = [ResourceReference::of('table', '7'), ResourceReference::of('table', '7 ')];
        $store->save($table, TableSettings::defaults());

        self::assertNull($store->settings($spaced));
        $store->remove($spaced);
        $this->assertRefused(static fn () => $store->save($spaced, TableSettings::defaults()));
        self::assertEquals(TableSettings::defaults(), $store->settings($table));

        $store->remove($table);
        self::assertNull($store->settings($table));
    }

    public function testAParticipantIsNeverTakenForAnother(): void
    {
        $store = new DbalParticipationStore($this->connection);
        $given = $this->participation('7', 'ann');
        $store->save($given);
        $kept = $given->placed(1, 1);

        foreach ([['7', 'ann '], ['7 ', 'ann']] as [$table, $participant]) {
            $other = $this->participation($table, $participant);

            self::assertNull($store->find($other->table, $other->participant));
            $store->remove($other->table, $other->participant);
            $this->assertRefused(static fn () => $store->save($other));
        }

        self::assertSame([], $store->ofTable(ResourceReference::of('table', '7 ')));
        self::assertSame([], $store->ofParticipant(ResourceReference::of('member', 'ann ')));
        self::assertSame(0, $store->eraseParticipant(ResourceReference::of('member', 'ann ')));

        self::assertEquals($kept, $store->find($given->table, $given->participant));
        self::assertEquals([$kept], $store->ofTable($given->table));
        self::assertEquals([$kept], $store->ofParticipant($given->participant));
        self::assertSame(1, $store->eraseParticipant($given->participant));
    }

    public function testTwoTablesThatDifferByAFinalSpaceShareTheirPlaces(): void
    {
        $store = new DbalParticipationStore($this->connection);
        $store->save($this->participation('7', 'ann'));
        $store->save($this->participation('7 ', 'bo'));

        self::assertSame(2, $store->ofTable(ResourceReference::of('table', '7 '))[0]->agreementPlace);
    }

    public function testTheSignalsOfATableOrOfAParticipantAreNeverThoseOfAnother(): void
    {
        $store = new DbalSignalStore($this->connection);
        $at = new DateTimeImmutable('2026-11-12 20:00 UTC');
        [$table, $spaced] = [ResourceReference::of('table', '7'), ResourceReference::of('table', '7 ')];
        [$ann, $other] = [ResourceReference::of('member', 'ann'), ResourceReference::of('member', 'ann ')];
        $checkIn = new Signal(Signal::newId(), $table, SignalKind::CheckIn, Audience::Table, $at);
        $alert = new Signal(Signal::newId(), $table, SignalKind::XCard, Audience::Table, new DateTimeImmutable('2026-11-12 20:01 UTC'), $ann);
        $answer = new Signal(Signal::newId(), $table, SignalKind::AllGood, Audience::Table, new DateTimeImmutable('2026-11-12 20:02 UTC'), checkIn: $checkIn->id);
        $elsewhere = new Signal(Signal::newId(), $spaced, SignalKind::XCard, Audience::Table, $at);

        foreach ([$checkIn, $alert, $answer, $elsewhere] as $signal) {
            $store->add($signal);
        }

        self::assertNull($store->acknowledge($spaced, $alert->id, $at));
        self::assertEquals([$elsewhere], $store->recent($spaced));
        self::assertCount(3, $store->recent($table));
        self::assertEquals([$elsewhere], $store->unacknowledged($spaced, 10));
        self::assertEquals([$elsewhere], $store->unacknowledged($spaced, 10, $alert->id));
        self::assertEquals([$alert], $store->unacknowledged($table, 10));
        self::assertSame(1, $store->countUnacknowledged($spaced));
        self::assertNull($store->lastCheckIn($spaced));
        self::assertEquals($checkIn, $store->lastCheckIn($table));
        self::assertSame([], $store->countAnswers($spaced, $checkIn->id));
        self::assertSame([SignalKind::AllGood->value => 1], $store->countAnswers($table, $checkIn->id));
        self::assertSame([], $store->ofParticipant($other));
        self::assertSame(0, $store->forgetParticipant($other));
        self::assertEquals([$alert], $store->ofParticipant($ann));
        self::assertSame(1, $store->forgetParticipant($ann));
        self::assertSame($alert->id, $store->acknowledge($table, $alert->id, $at)?->id);
    }

    public function testTheStarsAndWishesOfOneAreNeverThoseOfAnother(): void
    {
        $store = new DbalFeedbackStore($this->connection);
        $given = self::feedback('7', 'ann');
        $store->save($given);

        foreach ([['7', 'ann '], ['7 ', 'ann']] as [$table, $participant]) {
            $this->assertRefused(static fn () => $store->save(self::feedback($table, $participant)));
        }

        self::assertSame([], $store->ofSession(ResourceReference::of('table', '7 '), 's1'));
        self::assertSame([], $store->ofParticipant(ResourceReference::of('member', 'ann ')));
        self::assertSame(0, $store->eraseParticipant(ResourceReference::of('member', 'ann ')));

        self::assertEquals([$given->placed(1)], $store->ofSession($given->table, 's1'));
        $store->save($given);
        self::assertEquals([$given->placed(1)], $store->ofParticipant($given->participant));
    }

    public function testThePurgeReachesEachOfTwoSessionsAndVacatesNoOther(): void
    {
        $store = new DbalFeedbackStore($this->connection);

        foreach ([['7', 'ann'], ['7 ', 'bo'], ['7 ', 'cy'], ['7', 'dee']] as [$table, $participant]) {
            $store->save(self::feedback($table, $participant));
        }

        self::assertSame(1, $store->eraseParticipant(ResourceReference::of('member', 'ann')));
        self::assertSame(1, $store->eraseParticipant(ResourceReference::of('member', 'dee')));
        self::assertSame([], $store->ofSession(ResourceReference::of('table', '7'), 's1'));
        self::assertCount(2, $store->ofSession(ResourceReference::of('table', '7 '), 's1'));

        $store->save(self::feedback('7', 'ann'));
        self::assertSame(3, $store->purge(new DateTimeImmutable('2027-01-01 UTC')));
        self::assertSame(0, (int) $this->connection->executeStatement('DELETE FROM '.TableSafetyTables::FEEDBACK));
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidAnswer $invalidAnswer) {
            self::assertStringContainsString('final spaces', $invalidAnswer->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }

    private function participation(string $table, string $participant): Participation
    {
        $at = new DateTimeImmutable('2026-11-12 20:00 UTC');

        return new Participation(ResourceReference::of('table', $table), ResourceReference::of('member', $participant), LinesAndVeils::none()->with('gore', Boundary::Veil), ConsentChecklist::none(), new Answers(['tone' => 'dark']), $at);
    }

    private static function feedback(string $table, string $participant): Feedback
    {
        return new Feedback(ResourceReference::of('table', $table), 's1', ResourceReference::of('member', $participant), StarsAndWishes::fromArray(['stars' => ['The duel'], 'wishes' => []]), new DateTimeImmutable('2026-11-12 23:00 UTC'));
    }
}
