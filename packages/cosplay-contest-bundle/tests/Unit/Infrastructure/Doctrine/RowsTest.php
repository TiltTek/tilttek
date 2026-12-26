<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(Rows::class)]
final class RowsTest extends TestCase
{
    public function testTheValuesOfEachDriver(): void
    {
        self::assertSame([7, 7, -7, 999_999_999_999_999_999, null, 3], [Rows::integer(7), Rows::integer('7'), Rows::integer('-7'), Rows::integer('999999999999999999'), Rows::nullableInteger(null), Rows::nullableInteger('3')]);
        self::assertSame([true, true, true, true], array_map(Rows::boolean(...), [true, 1, '1', 't']));
        self::assertSame([false, false, false, false], array_map(Rows::boolean(...), [false, 0, '0', 'f']));
        self::assertSame(['', null, 'a'], [Rows::text(''), Rows::nullableText(null), Rows::nullableText('a')]);
        self::assertSame(['{"é":[1]}', ['é' => [1]]], [Rows::json(['é' => [1]]), Rows::decoded('{"é":[1]}')]);
        self::assertNull(Rows::utc(null));
        self::assertNull(Rows::nullableMoment(null, new SQLitePlatform()));
        self::assertSame('2026-05-01T14:00:00.000000+00:00', Rows::utc(new DateTimeImmutable('2026-05-01 10:00 -04:00'))?->format('Y-m-d\TH:i:s.uP'));
        self::assertSame('2026-05-01T14:00:00.000000+00:00', Rows::nullableMoment('2026-05-01 14:00:00', new SQLitePlatform())?->format('Y-m-d\TH:i:s.uP'));
        self::assertSame('text', Rows::kept('text'));
    }

    public function testAValueOfAnotherShapeIsRefused(): void
    {
        $deep = str_repeat('[', 16).str_repeat(']', 16);
        self::assertCount(1, Rows::decoded(substr($deep, 1, -1)));

        foreach ([
            static fn (): int => Rows::integer('7 '), static fn (): int => Rows::integer("7\n"), static fn (): int => Rows::integer('x7'), static fn (): int => Rows::integer('1000000000000000000'), static fn (): int => Rows::integer(1.5), static fn (): int => Rows::integer(null),
            static fn (): bool => Rows::boolean('yes'), static fn (): string => Rows::text(1), static fn (): string => Rows::text(null), static fn (): DateTimeImmutable => Rows::moment('soon', new SQLitePlatform()),
            static fn (): array => Rows::decoded('null'), static fn (): array => Rows::decoded('{'), static fn (): array => Rows::decoded($deep), static fn (): string => Rows::kept("a\0"),
        ] as $read) {
            $this->assertRefused($read);
        }
    }

    /**
     * @param Closure(): mixed $read
     */
    private function assertRefused(Closure $read): void
    {
        try {
            $read();
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertStringContainsString('contest', $invalidCosplayContest->getMessage());

            return;
        }

        self::fail('The value is refused.');
    }
}
