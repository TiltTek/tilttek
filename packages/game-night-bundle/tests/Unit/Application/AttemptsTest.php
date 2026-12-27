<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNightBundle\Application\Attempts;

#[CoversClass(Attempts::class)]
final class AttemptsTest extends TestCase
{
    use ClockSensitiveTrait;

    public function testAChangeIsMadeAgainWhileTheNightChanges(): void
    {
        self::mockTime();
        $attempts = 0;
        $done = Attempts::run(static function () use (&$attempts): string {
            return 10 === ++$attempts ? 'done' : throw NightConflict::changed('one');
        });

        self::assertSame(['done', 10], [$done, $attempts]);
    }

    public function testItGivesUpAfterTenAttempts(): void
    {
        self::mockTime();
        $attempts = 0;
        $conflict = NightConflict::changed('one');

        try {
            Attempts::run(static function () use (&$attempts, $conflict): never {
                ++$attempts;

                throw $conflict;
            });
        } catch (NightConflict $nightConflict) {
            self::assertSame([$conflict, 10], [$nightConflict, $attempts]);
        }
    }

    public function testAnythingElseIsNotTriedAgain(): void
    {
        $attempts = 0;

        try {
            Attempts::run(static function () use (&$attempts): never {
                ++$attempts;

                throw new RuntimeException('Down.');
            });
        } catch (RuntimeException) {
            self::assertSame(1, $attempts);
        }
    }

    /**
     * Members who sign up at once would otherwise meet again at each attempt.
     */
    public function testThePausesAreDrawnAtRandomWithinABoundThatDoubles(): void
    {
        $clock = self::mockTime();
        $pauses = [];

        for ($run = 0; $run < 500; ++$run) {
            $attempt = 0;
            $before = 0.0;

            try {
                Attempts::run(static function () use ($clock, &$attempt, &$before, &$pauses): never {
                    $now = (float) $clock->now()->format('U.u');
                    if ($attempt > 0) {
                        $pauses[$attempt][] = ($now - $before) * 1_000;
                    }
                    $before = $now;
                    ++$attempt;

                    throw NightConflict::changed('one');
                });
            } catch (NightConflict) {
                self::assertSame(10, $attempt);
            }
        }

        self::assertEqualsWithDelta([0, 25], [min($pauses[1] ?? [-1]), max($pauses[1] ?? [-1])], 0.01);

        foreach ([1 => 25, 50, 100, 200, 400, 400, 400, 400, 400] as $number => $most) {
            $longest = max($pauses[$number] ?? [0]);
            self::assertLessThanOrEqual($most + 0.01, $longest);
            self::assertGreaterThan($most * 0.9, $longest);
            // In whole milliseconds.
            self::assertEqualsWithDelta(round($longest), $longest, 0.01);
        }
    }
}
