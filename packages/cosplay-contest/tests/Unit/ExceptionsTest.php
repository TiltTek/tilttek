<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use Phil\Poll\Exception\InvalidPoll;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Exception\CosplayContestExceptionInterface;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Exception\VoteRefused;

#[CoversClass(InvalidCosplayContest::class)]
#[CoversClass(RegistrationRefused::class)]
#[CoversClass(UnknownEntry::class)]
#[CoversClass(VoteRefused::class)]
final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionIsOfTheLibrary(): void
    {
        self::assertInstanceOf(CosplayContestExceptionInterface::class, InvalidCosplayContest::because('a'));
        self::assertInstanceOf(CosplayContestExceptionInterface::class, RegistrationRefused::because('a'));
        self::assertInstanceOf(CosplayContestExceptionInterface::class, UnknownEntry::named('spring', 'x'));
        self::assertInstanceOf(CosplayContestExceptionInterface::class, VoteRefused::because('a'));
        self::assertSame('a', RegistrationRefused::because('a')->getMessage());
        self::assertSame('a', VoteRefused::because('a')->getMessage());
        self::assertSame('entries[0]: a map.', InvalidCosplayContest::at('entries[0]', 'a map.')->getMessage());
        self::assertSame('Contest "spring" holds no entry "x".', UnknownEntry::named('spring', 'x')->getMessage());
        self::assertSame('Contest "spring" holds no division "x".', UnknownEntry::division('spring', 'x')->getMessage());
    }

    public function testARefusalOfAnotherPackageKeepsItsMessage(): void
    {
        $refusal = InvalidPoll::because('A poll has 2 to 100 options, not 1.');
        $wrapped = InvalidCosplayContest::from($refusal);

        self::assertSame('A poll has 2 to 100 options, not 1.', $wrapped->getMessage());
        self::assertSame($refusal, $wrapped->getPrevious());
        self::assertSame(0, $wrapped->getCode());
    }
}
