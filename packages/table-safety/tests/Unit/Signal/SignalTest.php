<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Tests\Unit\Signal;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\TableSafety\Exception\InvalidAnswer;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\CheckInTally;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;

#[CoversClass(Signal::class)]
#[CoversClass(CheckInTally::class)]
final class SignalTest extends TestCase
{
    private const string ID = '0123456789abcdef0123456789abcdef';

    public function testAnAnonymousSignal(): void
    {
        $signal = new Signal(self::ID, ResourceReference::of('table', '7'), SignalKind::XCard, Audience::Table, new DateTimeImmutable('2026-11-12 20:00:00+00:00'));

        self::assertTrue($signal->isAnonymous());
        self::assertFalse($signal->isAcknowledged());
        self::assertSame([
            'id' => self::ID,
            'table' => 'table:7',
            'kind' => 'x-card',
            'audience' => 'table',
            'raised_at' => '2026-11-12T20:00:00+00:00',
            'raised_by' => null,
            'acknowledged_at' => null,
            'check_in' => null,
        ], $signal->toArray());
    }

    public function testANamedSignalIsAcknowledgedAndForgotten(): void
    {
        $signal = new Signal(self::ID, ResourceReference::of('table', '7'), SignalKind::OpenDoor, Audience::GameMaster, new DateTimeImmutable('2026-11-12 20:00:00+00:00'), ResourceReference::of('member', 'ana'));

        self::assertFalse($signal->isAnonymous());

        $seen = $signal->acknowledge(new DateTimeImmutable('2026-11-12 20:01:00+00:00'));
        self::assertTrue($seen->isAcknowledged());
        self::assertFalse($signal->isAcknowledged());
        self::assertSame('member:ana', $seen->toArray()['raised_by']);
        self::assertSame('2026-11-12T20:01:00+00:00', $seen->toArray()['acknowledged_at']);

        $forgotten = $seen->anonymous();
        self::assertTrue($forgotten->isAnonymous());
        self::assertTrue($forgotten->isAcknowledged());
        self::assertSame([...$seen->toArray(), 'raised_by' => null], $forgotten->toArray());
    }

    public function testANewIdentifierIsRandom(): void
    {
        $id = Signal::newId();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $id);
        self::assertNotSame($id, Signal::newId());
    }

    public function testAnIdentifierHas32HexadecimalCharacters(): void
    {
        foreach (['', '0123456789abcdef0123456789abcde', '0123456789abcdef0123456789abcdeF', self::ID."\n", '0123456789abcdef0123456789abcdef0'] as $id) {
            try {
                new Signal($id, ResourceReference::of('table', '7'), SignalKind::XCard, Audience::Table, new DateTimeImmutable());
                self::fail(\sprintf('"%s" is refused.', $id));
            } catch (InvalidAnswer $invalidAnswer) {
                self::assertSame('A signal is identified by 32 hexadecimal characters.', $invalidAnswer->getMessage());
            }
        }
    }

    public function testTheAnswersToACheckInAreCounted(): void
    {
        $tally = CheckInTally::counted($this->signal(SignalKind::CheckIn, '20:00'), [SignalKind::AllGood->value => 2, SignalKind::Unsure->value => 1, SignalKind::XCard->value => 4]);

        self::assertEquals(new DateTimeImmutable('2026-11-12 20:00'), $tally->askedAt);
        self::assertSame(2, $tally->allGood);
        self::assertSame(1, $tally->unsure);
        self::assertSame(0, $tally->notOkay);
        self::assertSame(3, $tally->answers());
        self::assertTrue($tally->needsAttention());
    }

    public function testNothingIsCountedWithoutACheckIn(): void
    {
        $tally = CheckInTally::counted(null, [SignalKind::AllGood->value => 1, SignalKind::NotOkay->value => 1]);

        self::assertNull($tally->askedAt);
        self::assertSame(0, $tally->answers());
        self::assertFalse($tally->needsAttention());
    }

    public function testAllGoodNeedsNoAttention(): void
    {
        $checkIn = $this->signal(SignalKind::CheckIn, '19:00');
        $tally = CheckInTally::counted($checkIn, [SignalKind::AllGood->value => 1]);

        self::assertSame(1, $tally->answers());
        self::assertFalse($tally->needsAttention());
        self::assertTrue(CheckInTally::counted($checkIn, [SignalKind::NotOkay->value => 1])->needsAttention());
        $notOkay = CheckInTally::counted($checkIn, [SignalKind::NotOkay->value => 1]);
        self::assertSame([0, 0, 1, 1], [$notOkay->allGood, $notOkay->unsure, $notOkay->notOkay, $notOkay->answers()]);
    }

    public function testOnlyAnAnswerNamesACheckIn(): void
    {
        $table = ResourceReference::of('table', '7');
        $answer = new Signal(self::ID, $table, SignalKind::Unsure, Audience::Table, new DateTimeImmutable(), checkIn: self::ID);

        self::assertSame(self::ID, $answer->checkIn);
        self::assertSame(self::ID, $answer->toArray()['check_in']);
        self::assertSame(self::ID, $answer->acknowledge(new DateTimeImmutable())->checkIn);
        self::assertSame(self::ID, $answer->anonymous()->checkIn);
        self::assertNull(new Signal(self::ID, $table, SignalKind::Unsure, Audience::Table, new DateTimeImmutable())->toArray()['check_in']);

        foreach ([[SignalKind::XCard, self::ID], [SignalKind::AllGood, 'ABCDEF0123456789abcdef0123456789'], [SignalKind::NotOkay, self::ID."\n"]] as [$kind, $checkIn]) {
            try {
                new Signal(self::ID, $table, $kind, Audience::Table, new DateTimeImmutable(), checkIn: $checkIn);
                self::fail(\sprintf('A "%s" naming "%s" is refused.', $kind->value, $checkIn));
            } catch (InvalidAnswer $invalidAnswer) {
                self::assertSame('Only an answer names a check-in, by its 32 hexadecimal characters.', $invalidAnswer->getMessage());
            }
        }
    }

    private function signal(SignalKind $kind, string $at): Signal
    {
        return new Signal(Signal::newId(), ResourceReference::of('table', '7'), $kind, Audience::Table, new DateTimeImmutable('2026-11-12 '.$at));
    }
}
