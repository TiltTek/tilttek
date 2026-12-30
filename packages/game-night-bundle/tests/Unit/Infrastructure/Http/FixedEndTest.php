<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNightBundle\Infrastructure\Http\FixedEnd;

#[CoversClass(FixedEnd::class)]
final class FixedEndTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>, bool, int}>
     */
    public static function addresses(): iterable
    {
        yield 'nothing asked' => [[], false, 0];
        yield 'a fixed end' => [['fixed' => '1'], true, 0];
        yield 'another value' => [['fixed' => 'yes'], false, 0];
        yield 'minutes kept' => [['fixed' => '1', 'reserved' => '15'], true, 15];
        yield 'minutes without the choice' => [['reserved' => '15'], false, 15];
        yield 'none kept' => [['reserved' => '0'], false, 0];
        yield 'the most' => [['reserved' => '1440'], false, 1440];
        yield 'too many' => [['reserved' => '1441'], false, 1440];
        yield 'far too many' => [['reserved' => '99999'], false, 0];
        yield 'a negative' => [['reserved' => '-5'], false, 0];
        yield 'a number and a text' => [['reserved' => '5x'], false, 0];
        yield 'a line after it' => [['reserved' => "5\n"], false, 0];
    }

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('addresses')]
    public function testTheAddressSaysTheChoice(array $query, bool $chosen, int $reserved): void
    {
        self::assertEquals(new FixedEnd($chosen, $reserved), FixedEnd::asked(new Request($query)));
    }

    public function testAListIsRefused(): void
    {
        $this->expectException(BadRequestException::class);

        FixedEnd::asked(new Request(['reserved' => ['5']]));
    }

    /**
     * @return iterable<string, array{FixedEnd, string, int}>
     */
    public static function times(): iterable
    {
        yield 'an end that may move' => [new FixedEnd(), '20:30', 180];
        yield 'minutes kept for nothing' => [new FixedEnd(false, 15), '20:30', 180];
        yield 'before the night' => [new FixedEnd(true, 15), '12:00', 165];
        yield 'during the night' => [new FixedEnd(true, 15), '20:30', 75];
        yield 'no minute kept' => [new FixedEnd(true), '20:30', 90];
        yield 'the last minute' => [new FixedEnd(true, 89), '20:30', 1];
        yield 'nothing left' => [new FixedEnd(true, 90), '20:30', 0];
        yield 'more kept than there is' => [new FixedEnd(true, 120), '20:30', 0];
        yield 'over' => [new FixedEnd(true), '23:00', 0];
    }

    #[DataProvider('times')]
    public function testTheMinutesToPlayIn(FixedEnd $end, string $now, int $minutes): void
    {
        $night = new GameNight('one', new DateTimeImmutable('2027-03-20 19:00 UTC'), new DateTimeImmutable('2027-03-20 22:00 UTC'), 'club', 'hal');

        self::assertSame($minutes, $end->minutes($night, new DateTimeImmutable('2027-03-20 '.$now.' UTC')));
    }
}
