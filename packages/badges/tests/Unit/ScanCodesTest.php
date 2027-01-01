<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Badge;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\ScanCodes;
use Tilttek\Badges\Scanned;
use Tilttek\Badges\ScanWindow;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;

#[CoversClass(ScanCodes::class)]
#[CoversClass(ScanWindow::class)]
#[CoversClass(Scanned::class)]
#[CoversClass(Badge::class)]
#[CoversClass(Catalog::class)]
final class ScanCodesTest extends TestCase
{
    private const string KEY = '0123456789abcdef0123456789abcdef';

    private const array MET = ['name' => 'Met', 'criterion' => ['manual' => true], 'scan' => ['since' => '2027-02-13', 'until' => '2027-02-15']];

    private Badges $badges;

    #[Override]
    protected function setUp(): void
    {
        $this->badges = $this->badges([], new Clock());
    }

    public function testACodeGivesItsBadgeOncePerMember(): void
    {
        $codes = $this->codes(['met' => self::MET, 'other' => self::MET]);
        $code = $codes->of('met');

        self::assertSame(substr(hash_hmac('sha256', "tilttek/badges scan\0met\0".'1', self::KEY), 0, 32), $code);
        self::assertNotSame($code, $codes->of('other'));
        self::assertSame('met', $codes->find($code)?->code);

        $scanned = $codes->redeem($this->member('1'), $code);
        self::assertInstanceOf(Scanned::class, $scanned);
        self::assertTrue($scanned->first);
        self::assertSame('met', $scanned->badge->code);
        self::assertSame('scan', $scanned->award->cause);
        self::assertTrue($scanned->award->manual);

        $again = $codes->redeem($this->member('1'), $code);
        self::assertInstanceOf(Scanned::class, $again);
        self::assertFalse($again->first);
        self::assertSame($scanned->award, $again->award);
        self::assertCount(1, $this->badges->awards($this->member('1')));
        self::assertTrue($codes->redeem($this->member('2'), $code)?->first);
    }

    #[DataProvider('moments')]
    public function testACodeIsAcceptedBetweenItsDatesInTheTimezoneOfTheCatalog(string $now, bool $open): void
    {
        $codes = $this->codes(['met' => self::MET], $now);

        self::assertSame($open, $codes->find($codes->of('met')) instanceof Badge);
        self::assertSame($open, $codes->redeem($this->member('1'), $codes->of('met')) instanceof Scanned);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function moments(): iterable
    {
        yield 'just before' => ['2027-02-13 04:59:59 UTC', false];
        yield 'the first second' => ['2027-02-13 05:00:00 UTC', true];
        yield 'the last second' => ['2027-02-15 04:59:59 UTC', true];
        yield 'the end, excluded' => ['2027-02-15 05:00:00 UTC', false];
    }

    public function testACodeScannedInTimeIsHonouredOnceTheAccountIsCreated(): void
    {
        $codes = $this->codes(['met' => self::MET], '2027-02-20 12:00:00 UTC');

        self::assertNull($codes->redeem($this->member('1'), $codes->of('met')));
        self::assertTrue($codes->redeem($this->member('1'), $codes->of('met'), new DateTimeImmutable('2027-02-14 12:00:00 UTC'))?->first);
        self::assertNull($codes->find($codes->of('met'), new DateTimeImmutable('2027-02-10 12:00:00 UTC')));
    }

    public function testACodeThatGivesNothingIsNullWhateverTheReason(): void
    {
        $codes = $this->codes([
            'met' => self::MET,
            'archived' => ['archived' => true] + self::MET,
            'draft' => ['draft' => true] + self::MET,
            'few' => ['limit' => 1] + self::MET,
            'plain' => ['criterion' => ['manual' => true]],
        ]);

        $this->badges->award($this->member('1'), 'few');

        foreach (['', 'nothing', strtoupper($codes->of('met')), $codes->of('archived'), $codes->of('draft'), $codes->of('few')] as $code) {
            self::assertNull($codes->redeem($this->member('2'), $code));
        }

        self::assertFalse($codes->redeem($this->member('1'), $codes->of('few'))?->first);
        self::assertSame([], $this->badges->awards($this->member('2')));
    }

    public function testARevisionReplacesACodeAndTheDatesKeepIt(): void
    {
        $first = $this->codes(['met' => self::MET])->of('met');
        $moved = $this->codes(['met' => ['scan' => ['since' => '2027-02-13', 'until' => '2027-02-16']] + self::MET]);
        $next = $this->codes(['met' => ['scan' => ['since' => '2027-02-13', 'until' => '2027-02-15', 'revision' => 2]] + self::MET]);

        self::assertSame($first, $moved->of('met'));
        self::assertNotSame($first, $next->of('met'));
        self::assertNull($next->find($first));
    }

    public function testTheFirstCodeOfABadgeIsRevisionOne(): void
    {
        self::assertSame(1, new ScanWindow(new DateTimeImmutable('2027-02-13'), new DateTimeImmutable('2027-02-15'))->revision);
    }

    public function testABadgeWithoutDatesHasNoCode(): void
    {
        $codes = $this->codes(['plain' => ['criterion' => ['manual' => true]]]);

        $this->expectExceptionObject(InvalidBadge::because('The badge "plain" has no scan code: give it the dates of one.'));
        $codes->of('plain');
    }

    public function testAnUnknownBadgeHasNoCode(): void
    {
        $this->expectException(UnknownBadge::class);
        $this->codes([])->of('gold');
    }

    public function testAShortKeyIsRefused(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The key of the scan codes is at least 32 bytes: read it from the secrets vault.'));
        $this->codes([], key: substr(self::KEY, 1));
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('refused')]
    public function testADateThatDoesNotHoldIsRefused(array $values, string $message): void
    {
        $this->expectExceptionObject(InvalidBadge::because($message));
        Catalog::fromArray(['met' => $values + self::MET]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        $since = 'The "since" of the scan code of the badge "met" is a date in quotes, "2027-02-13" or "2027-02-13 09:00".';
        $until = str_replace('since', 'until', $since);
        $shape = 'The scan code of the badge "met" has the dates "since" and "until", and an integer revision.';

        yield 'not values' => [['scan' => true], $shape];
        yield 'a revision in letters' => [['scan' => ['since' => '2027-02-13', 'until' => '2027-02-15', 'revision' => '2']], $shape];
        yield 'no start' => [['scan' => ['until' => '2027-02-15']], $since];
        yield 'a date YAML turned into a number' => [['scan' => ['since' => 1_802_476_800, 'until' => '2027-02-15']], $since];
        yield 'a date that moves' => [['scan' => ['since' => 'today', 'until' => '2027-02-15']], $since];
        yield 'a word before the date' => [['scan' => ['since' => 'Saturday 2027-02-13', 'until' => '2027-02-15']], $since];
        yield 'no end' => [['scan' => ['since' => '2027-02-13']], $until];
        yield 'no such month' => [['scan' => ['since' => '2027-02-13', 'until' => '2027-13-15']], $until];
        yield 'nothing between the dates' => [['scan' => ['since' => '2027-02-13', 'until' => '2027-02-13']], 'The dates of a scan code end after they start.'];
        yield 'revision zero' => [['scan' => ['since' => '2027-02-13', 'until' => '2027-02-15', 'revision' => 0]], 'The revision of a scan code starts at 1; 0 is not one.'];
        yield 'repeatable' => [['repeatable' => true], 'The badge "met" is given once per member by its scan code: it is not repeatable.'];
    }

    /**
     * @param array<string, array<string, mixed>> $badges
     */
    private function codes(array $badges, string $now = '2027-02-14 12:00:00 UTC', string $key = self::KEY): ScanCodes
    {
        $clock = new Clock($now);
        $this->badges = $this->badges($badges, $clock);

        return new ScanCodes($this->badges, $key, $clock);
    }

    /**
     * @param array<string, array<string, mixed>> $badges
     */
    private function badges(array $badges, Clock $clock): Badges
    {
        $progress = new InMemoryProgressStore();
        $awards = new InMemoryAwardStore();

        return new Badges(new Evaluator(Catalog::fromArray($badges, 'America/Toronto'), $progress), $progress, $awards, new InMemoryProfileStore(), new InMemoryGrantStore(), $clock, holders: new InMemoryHolders($awards));
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
