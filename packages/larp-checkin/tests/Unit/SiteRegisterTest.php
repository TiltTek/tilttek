<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use DateTimeImmutable;
use Phil\Checkin\Direction;
use Phil\Checkin\ScanOutcome;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Presence;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\SiteRegister;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\CountingLedger;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\Game;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\ListRoster;

#[CoversClass(SiteRegister::class)]
#[CoversClass(Presence::class)]
final class SiteRegisterTest extends TestCase
{
    public function testTheSafetyListHoldsThoseStillInside(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', ScanOutcome::Admitted, '2027-05-01 09:00:00 UTC');
        $game->scan('ticket-ben', ScanOutcome::Admitted, '2027-05-01 09:10:00 UTC');
        $game->scan('ticket-ben', ScanOutcome::CheckedOut, '2027-05-01 12:00:00 UTC');
        $game->scan('ticket-cid', ScanOutcome::WrongCheckpoint);
        $game->scan('ticket-zed', ScanOutcome::Admitted);

        $register = new SiteRegister($game->ledger, $game->roster);

        $onSite = $register->onSite();

        self::assertCount(1, $onSite);
        self::assertSame('member:ana', $onSite[0]->participant->participantId);
        self::assertSame(1, $onSite[0]->entries);
        self::assertTrue($onSite[0]->inside);
        self::assertEquals(new DateTimeImmutable('2027-05-01 09:00:00 UTC'), $onSite[0]->lastEntryAt);
    }

    /**
     * The exit of Ana, scanned offline at another gate, reaches the ledger after her return.
     */
    public function testAParticipantWhoCameBackBeforeTheirExitWasSynchronisedStaysOnTheSafetyList(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-05-01 09:00:00 UTC');
        $game->scan('ticket-ana', at: '2027-05-01 13:00:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::CheckedOut, '2027-05-01 12:00:00 UTC', true);
        $game->scan('ticket-ben', at: '2027-05-01 09:00:00 UTC');
        $game->scan('ticket-ben', ScanOutcome::CheckedOut, '2027-05-01 12:00:00 UTC', true);

        $register = new SiteRegister($game->ledger, $game->roster);
        $onSite = $register->onSite();

        self::assertCount(1, $onSite);
        self::assertSame(['member:ana', false, true], [$onSite[0]->participant->participantId, $onSite[0]->inside, $onSite[0]->toVerify]);
        self::assertSame([true, false, false, false], array_map(static fn (Presence $presence): bool => $presence->toVerify, $register->presences()));

        // The next scan made online settles it.
        $game->scan('ticket-ana', ScanOutcome::CheckedOut, '2027-05-01 18:00:00 UTC');
        self::assertSame([], $register->onSite());
    }

    /**
     * The badge of Ana is revoked while she is on the site: the gate refuses her exit, and she may have left all the same.
     */
    public function testAParticipantWhoseExitWasRefusedIsToVerify(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-05-01 09:00:00 UTC');
        $game->scan('ticket-ben', at: '2027-05-01 09:00:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::Revoked, '2027-05-01 12:00:00 UTC', direction: Direction::Out);

        $onSite = new SiteRegister($game->ledger, $game->roster)->onSite();

        self::assertSame([['member:ana', true], ['member:ben', false]], array_map(static fn (Presence $presence): array => [$presence->participant->participantId, $presence->toVerify], $onSite));
    }

    public function testAnEarlierGameIsLeftOutOnceTheGatesOpen(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-04-01 10:00:00 UTC');
        $game->scan('ticket-ben', at: '2027-05-01 09:00:00 UTC');

        $opensAt = new DateTimeImmutable('2027-05-01 11:00:00 +02:00');

        self::assertSame(['member:ana', 'member:ben'], $this->ids(new SiteRegister($game->ledger, $game->roster)->onSite()));

        $register = new SiteRegister($game->ledger, $game->roster, $opensAt);

        self::assertSame(['member:ben'], $this->ids($register->onSite()));
        self::assertSame(['member:ben'], $this->ids($register->attended()));
        self::assertSame(0, $register->presences()[0]->entries);
        self::assertFalse($register->presences()[0]->inside);
        self::assertNull($register->presences()[0]->lastEntryAt);
    }

    #[DataProvider('scansOfThisGame')]
    public function testAParticipantStillInsideFromAnEarlierGameIsToVerifyOnceAGateSeesThem(ScanOutcome $outcome, Direction $direction): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-04-01 10:00:00 UTC');
        $game->scan('ticket-ana', $outcome, '2027-05-01 10:00:00 UTC', direction: $direction);

        $register = new SiteRegister($game->ledger, $game->roster, new DateTimeImmutable('2027-05-01 09:00:00 UTC'));

        self::assertSame(['member:ana'], $this->ids($register->onSite()));
        self::assertTrue($register->onSite()[0]->toVerify);
        self::assertSame([], $register->attended());
    }

    /**
     * @return iterable<string, array{ScanOutcome, Direction}>
     */
    public static function scansOfThisGame(): iterable
    {
        yield 'an entry refused, the ledger having them inside' => [ScanOutcome::AlreadyAdmitted, Direction::In];
        yield 'an exit refused' => [ScanOutcome::Revoked, Direction::Out];
    }

    public function testAnExitOfThisGameTakesAnEarlyArrivalOffTheList(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-05-01 08:00:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::CheckedOut, '2027-05-01 10:00:00 UTC');

        self::assertSame([], new SiteRegister($game->ledger, $game->roster, new DateTimeImmutable('2027-05-01 09:00:00 UTC'))->onSite());
    }

    public function testAnEarlyEntrySynchronisedAfterAnExitOfThisGameIsToVerify(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-05-01 07:00:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::CheckedOut, '2027-05-01 10:00:00 UTC');
        $game->scan('ticket-ana', at: '2027-05-01 08:00:00 UTC', offline: true);

        $onSite = new SiteRegister($game->ledger, $game->roster, new DateTimeImmutable('2027-05-01 09:00:00 UTC'))->onSite();

        self::assertCount(1, $onSite);
        self::assertTrue($onSite[0]->toVerify);
    }

    public function testAnEntryRefusedNowWithAnExitContradictedKeepsTheParticipantToVerify(): void
    {
        $game = new Game();
        $game->scan('ticket-ana', at: '2027-05-01 08:00:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::AlreadyAdmitted, '2027-05-01 10:30:00 UTC');
        $game->scan('ticket-ana', ScanOutcome::CheckedOut, '2027-05-01 10:00:00 UTC', true);

        $onSite = new SiteRegister($game->ledger, $game->roster, new DateTimeImmutable('2027-05-01 09:00:00 UTC'))->onSite();

        self::assertCount(1, $onSite);
        self::assertTrue($onSite[0]->toVerify);
    }

    public function testThePresencesOnTheSafetyListAreThoseInsideOrToVerify(): void
    {
        $ana = Participant::of('ticket-ana', 'member:ana');

        self::assertTrue(new Presence($ana, 2, false, null, true)->mayBeOnSite());
        self::assertTrue(new Presence($ana, 1, true, null)->mayBeOnSite());
        self::assertFalse(new Presence($ana, 1, false, null)->mayBeOnSite());
    }

    public function testAttendanceIsEveryoneWhoCameInOfTheRolesAsked(): void
    {
        $game = new Game();
        $game->scan('ticket-ana');
        $game->scan('ticket-ben');
        $game->scan('ticket-ben', ScanOutcome::CheckedOut);
        $game->scan('ticket-dee');

        $register = new SiteRegister($game->ledger, $game->roster);

        $ids = static fn (array $presences): array => array_map(static fn (Presence $presence): string => $presence->participant->participantId, $presences);

        self::assertSame(['member:ana', 'member:ben', 'member:dee'], $ids($register->attended()));
        self::assertSame(['member:ana', 'member:ben'], $ids($register->attended(Role::Player)));
        self::assertSame(['member:ana', 'member:ben', 'member:dee'], $ids($register->attended(Role::Player, Role::Staff)));
        self::assertSame([], $ids($register->attended(Role::NonPlayer)));
        self::assertSame(['member:ana', 'member:dee'], $ids($register->onSite()));
    }

    public function testEveryParticipantHasAPresenceInTheOrderOfTheRoster(): void
    {
        $game = new Game();
        $game->scan('ticket-cid');

        $presences = new SiteRegister($game->ledger, $game->roster)->presences();

        self::assertSame(['member:ana', 'member:ben', 'member:cid', 'member:dee'], array_map(static fn (Presence $presence): string => $presence->participant->participantId, $presences));
        self::assertSame([0, 0, 1, 0], array_map(static fn (Presence $presence): int => $presence->entries, $presences));
        self::assertNull($presences[0]->lastEntryAt);
        self::assertFalse($presences[0]->inside);
    }

    public function testTheLedgerIsAskedByBatches(): void
    {
        $participants = array_map(static fn (int $i): Participant => Participant::of('t'.$i, 'p'.$i), range(1, 1_001));
        $ledger = new CountingLedger();
        $presences = new SiteRegister($ledger, new ListRoster($participants))->presences();

        self::assertCount(1_001, $presences);
        self::assertSame([500, 500, 1], $ledger->asked);
        self::assertSame('p1001', $presences[1_000]->participant->participantId);
    }

    public function testANumericCredentialIsAskedAsItIs(): void
    {
        $game = new Game(Participant::of('42', 'p42'));
        $game->scan('42');

        self::assertCount(1, new SiteRegister($game->ledger, $game->roster)->onSite());
    }

    public function testARosterThatListsACredentialTwiceIsRefused(): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('The roster holds the credential "t1" twice.');

        new SiteRegister(new CountingLedger(), new ListRoster([Participant::of('t1', 'p1'), Participant::of('t1', 'p2')]))->presences();
    }

    public function testARosterTooLargeIsRefused(): void
    {
        $participants = array_map(static fn (int $i): Participant => Participant::of('t'.$i, 'p'.$i), range(1, SiteRegister::MAX_PARTICIPANTS));

        self::assertCount(SiteRegister::MAX_PARTICIPANTS, new SiteRegister(new CountingLedger(), new ListRoster($participants))->presences());

        $participants[] = Participant::of('extra', 'extra');

        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains('A roster holds 20000 participants at most.');

        new SiteRegister(new CountingLedger(), new ListRoster($participants))->presences();
    }

    /**
     * @param list<Presence> $presences
     *
     * @return list<string>
     */
    private function ids(array $presences): array
    {
        return array_map(static fn (Presence $presence): string => $presence->participant->participantId, $presences);
    }
}
