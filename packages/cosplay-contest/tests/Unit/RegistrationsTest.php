<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\RegistrationRefused;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;

#[CoversClass(Registrations::class)]
final class RegistrationsTest extends TestCase
{
    public function testEntriesAreRegisteredInTheOrderTheyCome(): void
    {
        $registrations = Masquerade::registrations();

        self::assertSame(['b1', 'b2', 'm1', 'm2', 'g1'], $this->ids($registrations->all()));
        self::assertSame(['b1', 'b2', 'm1', 'm2', 'g1'], $this->ids($registrations->registered()));
        self::assertSame(['m1', 'm2'], $this->ids($registrations->registered('master')));
        self::assertSame([], $registrations->waitlist());
        self::assertSame(Status::Registered, $registrations->statusOf('m1'));
        self::assertSame('Character m1', $registrations->entry('m1')->character);
        self::assertTrue($registrations->has('g1'));
        self::assertFalse($registrations->has('g2'));
        self::assertSame(['g1'], $this->ids($registrations->entriesOf('u6')));
        self::assertSame([], $registrations->entriesOf('u9'));
        self::assertSame([], Registrations::of(Masquerade::contest())->all());
    }

    public function testAFullDivisionWaitlistsAndAWithdrawalGivesThePlaceToTheFirstWaiting(): void
    {
        $registrations = Masquerade::registrations()
            ->register(Masquerade::entry('b3', 'beginner', 'u8'), Masquerade::open())
            ->register(Masquerade::entry('m3', 'master', 'u9'), Masquerade::open())
            ->register(Masquerade::entry('b4', 'beginner', 'u10'), Masquerade::open());

        self::assertSame(Status::Waitlisted, $registrations->statusOf('b3'));
        self::assertSame(Status::Registered, $registrations->statusOf('m3'));
        self::assertSame(['b3', 'b4'], $this->ids($registrations->waitlist('beginner')));
        self::assertSame(['b3', 'b4'], $this->ids($registrations->waitlist()));
        self::assertSame([], $registrations->waitlist('master'));

        $after = $registrations->withdraw('m1');

        self::assertSame(['b3', 'b4'], $this->ids($after->waitlist()));
        self::assertFalse($after->has('m1'));

        $after = $registrations->withdraw('b1');

        self::assertSame(['b2', 'b3'], $this->ids($after->registered('beginner')));
        self::assertSame(['b4'], $this->ids($after->waitlist('beginner')));
        self::assertSame(Status::Registered, $after->statusOf('b3'));
        self::assertSame([], $after->entriesOf('u1'));

        $after = $after->register(Masquerade::entry('b5', 'beginner', 'u1'), Masquerade::open());

        self::assertSame(Status::Waitlisted, $after->statusOf('b5'));

        $after = $after->withdraw('b4')->withdraw('b2');

        self::assertSame(['b3', 'b5'], $this->ids($after->registered('beginner')));

        $after = $after->withdraw('b5');

        self::assertSame(['b3'], $this->ids($after->registered('beginner')));

        $after = $after->register(Masquerade::entry('b6', 'beginner', 'u11'), Masquerade::open());

        self::assertSame(Status::Registered, $after->statusOf('b6'));
        self::assertSame(Status::Waitlisted, $after->register(Masquerade::entry('b7', 'beginner', 'u12'), Masquerade::open())->statusOf('b7'));
    }

    public function testADivisionOfOnePlaceRegistersItsFirstEntry(): void
    {
        $contest = new Contest('c', 'C', [new Division('solo', 'Solo', capacity: 1)], Masquerade::open(), Masquerade::open()->modify('+1 day'));
        $registrations = Registrations::of($contest)
            ->register(Masquerade::entry('s1', 'solo', 'u1'), Masquerade::open())
            ->register(Masquerade::entry('s2', 'solo', 'u2'), Masquerade::open());

        self::assertSame(Status::Registered, $registrations->statusOf('s1'));
        self::assertSame(Status::Waitlisted, $registrations->statusOf('s2'));
        self::assertSame(Status::Registered, Registrations::restore($contest, [[Masquerade::entry('s1', 'solo', 'u1'), Status::Registered]])->statusOf('s1'));
    }

    public function testWithdrawingAWaitlistedEntryPromotesNoOne(): void
    {
        $registrations = Masquerade::registrations()
            ->register(Masquerade::entry('b3', 'beginner', 'u8'), Masquerade::open())
            ->register(Masquerade::entry('b4', 'beginner', 'u9'), Masquerade::open())
            ->withdraw('b3');

        self::assertSame(['b4'], $this->ids($registrations->waitlist()));
        self::assertSame(['b1', 'b2'], $this->ids($registrations->registered('beginner')));
        self::assertSame(Status::Waitlisted, $registrations->register(Masquerade::entry('b5', 'beginner', 'u10'), Masquerade::open())->statusOf('b5'));
    }

    public function testRegistrationIsRefusedBeforeTheOpening(): void
    {
        $this->expectException(RegistrationRefused::class);
        $this->expectExceptionMessageIsOrContains('The registrations of contest "spring" are open from 2027-03-01T14:00:00+00:00 to 2027-05-01T04:00:00+00:00.');

        Registrations::of(Masquerade::contest())->register(Masquerade::entry('b1', 'beginner', 'u1'), Masquerade::at('2027-03-01 08:59:59'));
    }

    public function testRegistrationIsRefusedAtTheClosing(): void
    {
        $this->expectException(RegistrationRefused::class);

        Registrations::of(Masquerade::contest())->register(Masquerade::entry('b1', 'beginner', 'u1'), Masquerade::at('2027-05-01 00:00'));
    }

    public function testAnEntryIsRegisteredOnce(): void
    {
        $this->expectException(RegistrationRefused::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" already holds the entry "b1".');

        Masquerade::registrations()->register(Masquerade::entry('b1', 'master', 'u20'), Masquerade::open());
    }

    public function testAContestantIsPartOfAsManyEntriesAsTheContestAllows(): void
    {
        $registrations = Registrations::of(Masquerade::contest(entriesPerPerson: 2))
            ->register(Masquerade::entry('b1', 'beginner', 'u1'), Masquerade::open())
            ->register(Entry::of('g1', 'group', ['u2', 'u1'], 'C', 'S'), Masquerade::open());

        self::assertSame(['b1', 'g1'], $this->ids($registrations->entriesOf('u1')));

        $this->expectException(RegistrationRefused::class);
        $this->expectExceptionMessageIsOrContains('Contestant "u1" is already part of 2 entries of contest "spring", the most it allows.');

        $registrations->register(Entry::of('g2', 'group', ['u3', 'u1'], 'C', 'S'), Masquerade::open());
    }

    public function testAWithdrawalFreesTheContestants(): void
    {
        $registrations = Masquerade::registrations()->withdraw('g1')
            ->register(Entry::of('g2', 'group', ['u5', 'u6'], 'C', 'S'), Masquerade::open());

        self::assertSame(['g2'], $this->ids($registrations->entriesOf('u5')));
    }

    public function testAnEntryOfAnUnknownDivisionIsRefused(): void
    {
        $this->expectException(UnknownEntry::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" holds no division "elders".');

        Masquerade::registrations()->register(Masquerade::entry('x', 'elders', 'u20'), Masquerade::open());
    }

    public function testAnEntryAskingMoreThanItsDivisionGivesIsRefused(): void
    {
        $registrations = Masquerade::registrations()->register(Masquerade::entry('m3', 'master', 'u20')->withStageSeconds(180), Masquerade::open());

        self::assertSame(180, $registrations->entry('m3')->stageSeconds);

        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('Entry "m4" asks 181 seconds on stage; division "master" gives 180 at most.');

        $registrations->register(Masquerade::entry('m4', 'master', 'u21')->withStageSeconds(181), Masquerade::open());
    }

    public function testAContestHolds5000EntriesAtMost(): void
    {
        $entries = [];

        for ($i = 0; $i < 5_000; ++$i) {
            $entries[] = [Masquerade::entry('e'.$i, 'group', 'u'.$i), Status::Registered];
        }

        $registrations = Registrations::restore(Masquerade::contest(), $entries);

        self::assertCount(5_000, $registrations->all());

        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" holds 5000 entries at most.');

        $registrations->register(Masquerade::entry('e5000', 'group', 'u5000'), Masquerade::open());
    }

    public function testRestoringKeepsTheStatusesOutsideTheWindow(): void
    {
        $registrations = Registrations::restore(Masquerade::contest(), [
            [Masquerade::entry('b1', 'beginner', 'u1'), Status::Registered],
            [Masquerade::entry('b2', 'beginner', 'u2'), Status::Waitlisted],
            [Masquerade::entry('b3', 'beginner', 'u3'), Status::Registered],
        ]);

        self::assertSame(['b1', 'b3'], $this->ids($registrations->registered()));
        self::assertSame(['b2'], $this->ids($registrations->waitlist()));
        self::assertSame(Status::Waitlisted, $registrations->register(Masquerade::entry('b4', 'beginner', 'u4'), Masquerade::open())->statusOf('b4'));
    }

    public function testRestoringRefusesMoreRegisteredEntriesThanTheCapacity(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('entries[2]: Division "beginner" registers 2 entries at most.');

        Registrations::restore(Masquerade::contest(), [
            [Masquerade::entry('b1', 'beginner', 'u1'), Status::Registered],
            [Masquerade::entry('b2', 'beginner', 'u2'), Status::Registered],
            [Masquerade::entry('b3', 'beginner', 'u3'), Status::Registered],
        ]);
    }

    public function testRestoringRefusesAnEntryTwiceUnderTheLibrarysInvalidException(): void
    {
        try {
            Registrations::restore(Masquerade::contest(), [
                [Masquerade::entry('b1', 'beginner', 'u1'), Status::Registered],
                [Masquerade::entry('b1', 'master', 'u2'), Status::Registered],
            ]);
            self::fail('A duplicate entry was restored.');
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertSame('entries[1]: Contest "spring" already holds the entry "b1".', $invalidCosplayContest->getMessage());
        }
    }

    public function testRestoringRefusesAnUnknownDivisionUnderTheLibrarysInvalidException(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('entries[0]: Contest "spring" holds no division "elders".');

        Registrations::restore(Masquerade::contest(), [[Masquerade::entry('x', 'elders', 'u1'), Status::Registered]]);
    }

    public function testAnUnknownEntryIsNamed(): void
    {
        $registrations = Masquerade::registrations();

        foreach ([static fn (): Entry => $registrations->entry('x'), static fn (): Status => $registrations->statusOf('x'), static fn (): Registrations => $registrations->withdraw('x')] as $call) {
            try {
                $call();
                self::fail('An unknown entry was found.');
            } catch (UnknownEntry $unknownEntry) {
                self::assertSame('Contest "spring" holds no entry "x".', $unknownEntry->getMessage());
            }
        }
    }

    public function testANumericIdentifierIsKeptAsText(): void
    {
        $registrations = Registrations::of(Masquerade::contest())
            ->register(Masquerade::entry('17', 'group', '42'), Masquerade::open())
            ->register(Masquerade::entry('18', 'group', '43'), Masquerade::open())
            ->withdraw('17');

        self::assertSame(['18'], $this->ids($registrations->registered()));
        self::assertSame(Status::Registered, $registrations->statusOf('18'));
    }

    /**
     * @param list<Entry> $entries
     *
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(static fn (Entry $entry): string => $entry->id, $entries);
    }
}
