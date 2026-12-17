<?php

declare(strict_types=1);

namespace Tilttek\SecretRolls\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\SecretRolls\RollMode;

#[CoversClass(RollMode::class)]
final class RollModeTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?RollMode}>
     */
    public static function commands(): iterable
    {
        yield '/publicroll' => ['/publicroll', RollMode::Public];
        yield '/pr' => ['/pr', RollMode::Public];
        yield '/gmroll' => ['/gmroll', RollMode::GameMaster];
        yield '/gmr' => ['/gmr', RollMode::GameMaster];
        yield '/blindroll' => ['/blindroll', RollMode::Blind];
        yield '/broll' => ['/broll', RollMode::Blind];
        yield '/br' => ['/br', RollMode::Blind];
        yield '/selfroll' => ['/selfroll', RollMode::SelfOnly];
        yield '/sr' => ['/sr', RollMode::SelfOnly];
        yield 'in capitals, with spaces' => ['  /GMRoll ', RollMode::GameMaster];
        yield '/roll, the default mode' => ['/roll', null];
        yield 'without its slash' => ['gmroll', null];
        yield 'nothing' => ['', null];
    }

    #[DataProvider('commands')]
    public function testAChatCommandNamesItsMode(string $command, ?RollMode $mode): void
    {
        self::assertSame($mode, RollMode::fromCommand($command));
    }

    public function testEachModeWritesTheCommandThatReadsIt(): void
    {
        self::assertSame(['/publicroll', '/gmroll', '/blindroll', '/selfroll'], array_map(static fn (RollMode $mode): string => $mode->command(), RollMode::cases()));

        foreach (RollMode::cases() as $mode) {
            self::assertSame($mode, RollMode::fromCommand($mode->command()));
        }
    }

    /**
     * @return iterable<string, array{RollMode, bool, bool, bool}>
     */
    public static function viewers(): iterable
    {
        foreach ([[false, false], [true, false], [false, true], [true, true]] as [$gameMaster, $roller]) {
            $who = ($gameMaster ? 'game master' : 'player').($roller ? ' who rolled' : '');
            yield 'public, '.$who => [RollMode::Public, $gameMaster, $roller, true];
            yield 'gm, '.$who => [RollMode::GameMaster, $gameMaster, $roller, $gameMaster || $roller];
            yield 'blind, '.$who => [RollMode::Blind, $gameMaster, $roller, false];
            yield 'self, '.$who => [RollMode::SelfOnly, $gameMaster, $roller, $roller];
        }
    }

    #[DataProvider('viewers')]
    public function testAModeTellsWhoSeesTheRollBeforeTheReveal(RollMode $mode, bool $gameMaster, bool $roller, bool $shown): void
    {
        self::assertSame($shown, $mode->shows($gameMaster, $roller));
    }
}
