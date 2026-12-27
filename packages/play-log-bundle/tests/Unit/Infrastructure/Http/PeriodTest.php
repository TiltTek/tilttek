<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Infrastructure\Http\Period;

#[CoversClass(Period::class)]
final class PeriodTest extends TestCase
{
    private string $zone = 'UTC';

    #[Override]
    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    /**
     * @return iterable<string, array{string, string, ?string, ?string, bool}>
     */
    public static function periods(): iterable
    {
        yield 'none' => ['', '', null, null, false];
        yield 'one day' => ['2027-03-10', '2027-03-10', '2027-03-10T05:00:00Z', '2027-03-11T05:00:00Z', false];
        yield 'the day a change of time makes shorter' => ['2027-03-14', '2027-03-14', '2027-03-14T05:00:00Z', '2027-03-15T04:00:00Z', false];
        yield 'from only' => ['2027-03-10', '', '2027-03-10T05:00:00Z', null, false];
        yield 'until only' => ['', '2027-03-10', null, '2027-03-11T05:00:00Z', false];
        yield 'reversed' => ['2027-03-11', '2027-03-10', null, null, true];
        yield 'no such day' => ['2027-02-30', '2027-03-10', null, '2027-03-11T05:00:00Z', false];
        yield 'the bounds' => ['1900-01-01', '2999-12-31', '1900-01-01T05:00:00Z', '3000-01-01T05:00:00Z', false];
        yield 'out of the bounds' => ['1899-12-31', '3000-01-01', null, null, false];
        yield 'far out of the bounds' => ['0000-01-01', '9999-12-31', null, null, false];
        yield 'a null byte before, then after' => ["\x002027-03-10", "2027-03-10\0", null, null, false];
        yield 'texts around' => ['x2027-03-10', "2027-03-10\n", null, null, false];
    }

    #[DataProvider('periods')]
    public function testThePeriodOfTheAddress(string $from, string $until, ?string $start, ?string $end, bool $reversed): void
    {
        $period = Period::of(new Request(['from' => $from, 'until' => $until]));
        $query = $period->narrow(PlayQuery::ofMember('ada'));
        $utc = static fn (?DateTimeImmutable $moment): ?string => $moment?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');

        self::assertSame([$start, $end, $reversed], [$utc($period->first), $utc($period->end()), $period->reversed]);
        self::assertEquals([$period->first, $period->end()], [$query->from, $query->until]);
    }

    public function testTheLinksKeepTheDaysThatCount(): void
    {
        self::assertSame(['from' => '2027-03-10', 'until' => '2027-03-12'], Period::of(new Request(['from' => '2027-03-10', 'until' => '2027-03-12']))->parameters());
        self::assertSame(['until' => '2027-03-12'], Period::of(new Request(['from' => 'x', 'until' => '2027-03-12']))->parameters());
        self::assertSame([], Period::of(new Request(['from' => '2027-03-12', 'until' => '2027-03-10']))->parameters());
    }

    public function testAListIsABadRequest(): void
    {
        $this->expectException(BadRequestException::class);

        Period::of(new Request(['from' => ['2027-03-10']]));
    }
}
