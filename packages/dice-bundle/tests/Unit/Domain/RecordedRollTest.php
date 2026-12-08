<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Unit\Domain;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RoundingMode;
use Tilttek\Dice\Parser\DiceParser;
use Tilttek\Dice\Replay\Replayer;
use Tilttek\DiceBundle\Domain\Model\RecordedRoll;
use Tilttek\DiceBundle\Tests\Unit\Fixture\ScriptedEngine;

#[CoversClass(RecordedRoll::class)]
final class RecordedRollTest extends TestCase
{
    public function testARecordedRollKeepsWhatReplaysIt(): void
    {
        $roll = new Replayer()->roll(new DiceParser()->parse('4D6KH3, 1d20'), ScriptedEngine::randomizer(...range(1, 12)));
        $at = new DateTimeImmutable('2026-11-07 03:00:00 UTC');
        $recorded = RecordedRoll::record($roll, ResourceReference::of('member', 'a:b'), $at);

        self::assertSame(['01000000020000000300000004000000', '4d6kh3, 1d20', $roll->seed->hex(), $roll->result->toArray(), 'member:a:b'], [$recorded->id(), $recorded->expression(), $recorded->seed()->hex(), $recorded->result(), $recorded->owner()?->toString()]);
        self::assertEquals($at, $recorded->rolledAt());
        self::assertNull(RecordedRoll::record($roll, null, $at)->owner());
        self::assertSame(RoundingMode::NegativeInfinity, $recorded->rounding());
    }

    public function testARecordedRollKeepsItsRounding(): void
    {
        $at = new DateTimeImmutable('2026-11-07 03:00:00 UTC');

        foreach (RoundingMode::cases() as $mode) {
            $roll = new Replayer()->roll(new DiceParser()->parse('1d6/4'), ScriptedEngine::randomizer(...range(1, 12)), $mode);

            self::assertSame($mode, RecordedRoll::record($roll, null, $at)->rounding());
        }

        $recorded = Closure::bind(static fn (): RecordedRoll => new RecordedRoll(str_repeat('0', 32), '1d6', str_repeat('0', 64), [], null, $at, 'Sideways', null, true), null, RecordedRoll::class)();

        self::assertSame(RoundingMode::NegativeInfinity, $recorded->rounding());
    }

    public function testTheMomentOfARollIsKeptInUtc(): void
    {
        $roll = new Replayer()->roll(new DiceParser()->parse('1d6'), ScriptedEngine::randomizer(...range(1, 12)));
        $recorded = RecordedRoll::record($roll, null, new DateTimeImmutable('2026-11-06 22:00:00', new DateTimeZone('America/Toronto')));

        self::assertSame('2026-11-07T03:00:00.000000+00:00', $recorded->rolledAt()->format('Y-m-d\TH:i:s.uP'));
    }

    public function testAMomentReadBackInAnotherTimeZoneIsTakenAsUtc(): void
    {
        $readBack = new DateTimeImmutable('2026-11-07 03:00:00.250000', new DateTimeZone('Asia/Kathmandu'));
        $recorded = Closure::bind(static fn (): RecordedRoll => new RecordedRoll(str_repeat('0', 32), '1d6', str_repeat('0', 64), [], null, $readBack, 'NegativeInfinity', null, true), null, RecordedRoll::class)();

        self::assertSame('2026-11-07T03:00:00.250000+00:00', $recorded->rolledAt()->format('Y-m-d\TH:i:s.uP'));
    }
}
