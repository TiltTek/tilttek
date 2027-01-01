<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\TablePresence\Availability;
use Tilttek\TablePresence\Connection;
use Tilttek\TablePresence\Event\AvailabilityChanged;
use Tilttek\TablePresence\Event\MemberAdmitted;
use Tilttek\TablePresence\Event\MemberArrived;
use Tilttek\TablePresence\Event\MemberLeft;
use Tilttek\TablePresence\Event\MemberRemoved;
use Tilttek\TablePresence\Event\PresenceForgotten;
use Tilttek\TablePresence\Event\TableClosed;
use Tilttek\TablePresence\Event\TableOpened;
use Tilttek\TablePresence\Event\TableStatusChanged;
use Tilttek\TablePresence\Event\VisibilityChanged;
use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Exception\PresenceConflict;
use Tilttek\TablePresence\Exception\PresenceException;
use Tilttek\TablePresence\Exception\PresenceNotFound;
use Tilttek\TablePresence\Exception\PresenceRefused;
use Tilttek\TablePresence\Member;
use Tilttek\TablePresence\Presence;
use Tilttek\TablePresence\PresencePolicy;
use Tilttek\TablePresence\PresenceState;
use Tilttek\TablePresence\Role;
use Tilttek\TablePresence\Store\InMemoryPresenceStore;
use Tilttek\TablePresence\Table;
use Tilttek\TablePresence\TableStatus;
use Tilttek\TablePresence\Tests\Unit\Fixture\Blocked;
use Tilttek\TablePresence\Tests\Unit\Fixture\Observed;
use Tilttek\TablePresence\View\MemberPresence;
use Tilttek\TablePresence\View\PresenceView;
use Tilttek\TablePresence\Visibility;

#[CoversClass(Presence::class)]
#[CoversClass(PresenceNotFound::class)]
#[CoversClass(PresenceRefused::class)]
#[CoversClass(PresenceView::class)]
#[CoversClass(MemberPresence::class)]
#[CoversClass(TableOpened::class)]
#[CoversClass(TableClosed::class)]
#[CoversClass(TableStatusChanged::class)]
#[CoversClass(MemberAdmitted::class)]
#[CoversClass(MemberRemoved::class)]
#[CoversClass(MemberArrived::class)]
#[CoversClass(MemberLeft::class)]
#[CoversClass(AvailabilityChanged::class)]
#[CoversClass(VisibilityChanged::class)]
#[CoversClass(PresenceForgotten::class)]
final class PresenceTest extends TestCase
{
    private MockClock $now;

    private Observed $observed;

    private Blocked $blocked;

    private InMemoryPresenceStore $store;

    private Presence $presence;

    protected function setUp(): void
    {
        $this->store = new InMemoryPresenceStore();
        $this->now = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $this->observed = new Observed();
        $this->blocked = new Blocked();
        $this->presence = new Presence($this->store, $this->now, $this->observed, $this->blocked);
    }

    public function testAnOpenedTableHasItsMembersAndNoOneAtIt(): void
    {
        $table = $this->open();

        self::assertSame(1, $table->version);
        self::assertSame(['gm', 'ada', 'bo'], array_map(static fn (Member $member): string => $member->id, $table->members));
        self::assertSame(Role::GameMaster, $table->members[0]->role);
        self::assertSame(Role::Player, $table->members[1]->role);
        self::assertSame(Visibility::Table, $table->members[0]->visibility);
        self::assertSame(TableStatus::Gathering, $table->status);
        self::assertFalse($table->closed);
        self::assertEquals([new TableOpened('table')], $this->observed->take());
        self::assertSame($table, $this->presence->table('table'));
        self::assertSame([], $this->presence->online('table'));
    }

    public function testATableOpensWithItsPolicyAndStatus(): void
    {
        $policy = new PresencePolicy(defaultVisibility: Visibility::Leads);
        $table = $this->presence->open('table', ['gm' => Role::GameMaster, 'ada' => Role::Player], $policy, TableStatus::Playing);

        self::assertSame($policy, $table->policy);
        self::assertSame(TableStatus::Playing, $table->status);
        self::assertSame(Visibility::Leads, $table->members[1]->visibility);
    }

    public function testAnIdentifierIsTakenOnce(): void
    {
        $this->open();

        $this->expectException(PresenceRefused::class);
        $this->expectExceptionMessageIsOrContains('A table has the identifier table.');
        $this->open();
    }

    public function testAnUnknownTableIsNotFound(): void
    {
        $this->expectException(PresenceNotFound::class);
        $this->expectExceptionMessageIsOrContains('No table has the identifier nowhere.');
        $this->presence->table('nowhere');
    }

    public function testATableIdentifierIsChecked(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->presence->table('not an id');
    }

    public function testAnUnknownMemberIsNotFound(): void
    {
        $this->open();

        $this->expectException(PresenceNotFound::class);
        $this->expectExceptionMessageIsOrContains('The table table has no member cy.');
        $this->presence->connect('table', 'cy', 'tab-1');
    }

    public function testAFirstConnectionTellsTheMemberArrivedOnce(): void
    {
        $this->open();
        $this->observed->take();

        $table = $this->presence->connect('table', 'ada', 'tab-1');
        self::assertEquals([new MemberArrived('table', 'ada')], $this->observed->take());
        self::assertTrue($this->member($table, 'ada')->announced);
        self::assertSame(['ada'], $this->presence->online('table'));

        $this->now->sleep(10);
        $table = $this->presence->connect('table', 'ada', 'tab-2');
        self::assertSame([], $this->observed->take());
        self::assertSame(['tab-1', 'tab-2'], $this->connections($table, 'ada'));

        $this->now->sleep(10);
        $table = $this->presence->connect('table', 'ada', 'tab-1');
        self::assertSame([], $this->observed->take());
        self::assertSame(['tab-2', 'tab-1'], $this->connections($table, 'ada'));
        self::assertEquals($this->now->now(), $this->member($table, 'ada')->connection('tab-1')?->lastSeen);
        self::assertSame(4, $table->version);
    }

    public function testAHeartbeatClearsTheMomentOfADeparture(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->disconnect('table', 'ada', 'tab-1');

        $table = $this->presence->connect('table', 'ada', 'tab-2');

        self::assertNull($this->member($table, 'ada')->departedAt);
    }

    public function testPastTheMostConnectionsTheOneSeenTheLongestAgoIsDropped(): void
    {
        $this->presence->open('table', ['ada' => Role::Player], new PresencePolicy(maxConnections: 3));
        $this->presence->connect('table', 'ada', 'tab-1');

        $this->now->sleep(1);
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->now->sleep(1);
        $this->presence->connect('table', 'ada', 'tab-3');
        $this->now->sleep(1);
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->now->sleep(1);

        $table = $this->presence->connect('table', 'ada', 'tab-4');

        self::assertSame(['tab-3', 'tab-1', 'tab-4'], $this->connections($table, 'ada'));
    }

    public function testAtEqualMomentsTheFirstConnectionIsDropped(): void
    {
        $this->presence->open('table', ['ada' => Role::Player], new PresencePolicy(maxConnections: 2));
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->connect('table', 'ada', 'tab-2');

        $table = $this->presence->connect('table', 'ada', 'tab-3');

        self::assertSame(['tab-2', 'tab-3'], $this->connections($table, 'ada'));
    }

    public function testAnIntegerKeyIsNotAMemberIdentifier(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a member');
        $this->presence->open('table', ['12' => Role::Player]);
    }

    public function testTheOldestConnectionIsFoundAnywhereInTheList(): void
    {
        $this->presence->open('table', ['ada' => Role::Player], new PresencePolicy(maxConnections: 2));
        $this->presence->connect('table', 'ada', 'tab-1');

        $this->now->sleep(1);
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->now->sleep(1);
        $table = $this->presence->table('table');
        $member = $this->member($table, 'ada');
        $earlier = new Connection('tab-0', new DateTimeImmutable('2027-01-01 18:00:00', new DateTimeZone('UTC')));
        $this->store->save($table->withMember($member->withContact([$member->connections[0], $earlier], null, true)));

        $table = $this->presence->connect('table', 'ada', 'tab-3');

        self::assertSame(['tab-1', 'tab-3'], $this->connections($table, 'ada'));
    }

    public function testAConnectionIdentifierIsChecked(): void
    {
        $this->open();

        $this->expectException(InvalidPresence::class);
        $this->presence->connect('table', 'ada', 'tab 1');
    }

    public function testAClosedConnectionKeepsTheMemberThroughTheGraceDelay(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->observed->take();
        $this->now->sleep(5);

        $table = $this->presence->disconnect('table', 'ada', 'tab-1');

        self::assertSame([], $this->observed->take());
        self::assertSame([], $this->member($table, 'ada')->connections);
        self::assertEquals($this->now->now(), $this->member($table, 'ada')->departedAt);
        self::assertTrue($this->member($table, 'ada')->announced);

        $this->now->sleep(20);
        self::assertSame(['ada'], $this->presence->online('table'));
        self::assertSame($table, $this->presence->sweep('table'));

        $this->now->sleep(0.001);
        self::assertSame([], $this->presence->online('table'));
        $swept = $this->presence->sweep('table');
        self::assertEquals([new MemberLeft('table', 'ada')], $this->observed->take());
        self::assertFalse($this->member($swept, 'ada')->announced);
        self::assertNull($this->member($swept, 'ada')->departedAt);
    }

    public function testAReloadWithinTheGraceDelayTellsNothing(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->observed->take();
        $this->presence->disconnect('table', 'ada', 'tab-1');
        $this->now->sleep(2);

        $this->presence->connect('table', 'ada', 'tab-2');
        $this->now->sleep(60);
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->presence->sweep('table');

        self::assertSame([], $this->observed->take());
    }

    public function testClosingOneOfTwoConnectionsKeepsTheMember(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->connect('table', 'ada', 'tab-2');

        $table = $this->presence->disconnect('table', 'ada', 'tab-1');

        self::assertSame(['tab-2'], $this->connections($table, 'ada'));
        self::assertTrue($this->member($table, 'ada')->announced);
    }

    public function testClosingAConnectionKeepsWhetherTheTableHeardOfTheMember(): void
    {
        $table = $this->open();
        $ada = $this->member($table, 'ada');
        $this->store->save($table->withMember($ada->withContact([new Connection('tab-1', $this->now->now())], null, false)));

        $closed = $this->presence->disconnect('table', 'ada', 'tab-1');

        self::assertFalse($this->member($closed, 'ada')->announced);
    }

    public function testAnUnknownConnectionClosesNothing(): void
    {
        $this->open();
        $before = $this->presence->connect('table', 'ada', 'tab-1');

        self::assertSame($before, $this->presence->disconnect('table', 'ada', 'tab-9'));
    }

    public function testAConnectionLivesUntilItsTimeoutThenTheGraceDelayRuns(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->observed->take();

        $this->now->sleep(45);
        $kept = $this->presence->sweep('table');
        self::assertSame(['tab-1'], $this->connections($kept, 'ada'));
        self::assertSame(2, $kept->version);

        $this->now->sleep(0.001);
        $swept = $this->presence->sweep('table');
        self::assertSame([], $this->connections($swept, 'ada'));
        self::assertEquals(new DateTimeImmutable('2027-01-01 19:00:45', new DateTimeZone('UTC')), $this->member($swept, 'ada')->departedAt);
        self::assertTrue($this->member($swept, 'ada')->announced);
        self::assertSame([], $this->observed->take());

        $this->now->sleep(19.999);
        self::assertSame($swept, $this->presence->sweep('table'));

        $this->now->sleep(0.001);
        $left = $this->presence->sweep('table');
        self::assertEquals([new MemberLeft('table', 'ada')], $this->observed->take());
        self::assertFalse($this->member($left, 'ada')->announced);
    }

    public function testASweepKeepsTheLatestOfTheDepartureAndTheTimeouts(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->now->sleep(30);
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->presence->disconnect('table', 'ada', 'tab-2');

        $this->now->sleep(20);

        $swept = $this->presence->sweep('table');

        self::assertEquals(new DateTimeImmutable('2027-01-01 19:00:45', new DateTimeZone('UTC')), $this->member($swept, 'ada')->departedAt);
        self::assertSame(['ada'], $this->presence->online('table'));
    }

    public function testAMemberWhoLeftIsHereAgainAtTheirNextStay(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::Away);
        $this->presence->setVisibility('table', 'ada', Visibility::Leads);

        $this->now->sleep(120);

        $swept = $this->presence->sweep('table');

        self::assertSame(Availability::Here, $this->member($swept, 'ada')->availability);
        self::assertSame(Visibility::Leads, $this->member($swept, 'ada')->visibility);
    }

    public function testASweepOfAQuietTableChangesNothing(): void
    {
        $table = $this->open();

        self::assertSame($table, $this->presence->sweep('table'));
    }

    public function testASweepOfAClosedTableChangesNothing(): void
    {
        $this->open();
        $closed = $this->presence->close('table');

        self::assertSame($closed, $this->presence->sweep('table'));
    }

    public function testASweepLeavesAClosedTableAsItIs(): void
    {
        $this->store->save(new Table('table', [new Member('ada', connections: [new Connection('tab-1', $this->now->now())], announced: true)], closed: true));
        $this->now->sleep(3600);
        $before = $this->presence->table('table');

        self::assertSame($before, $this->presence->sweep('table'));
        self::assertSame($before->version, $this->presence->table('table')->version);
    }

    public function testTheOnlineMembersAreAllListed(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->connect('table', 'bo', 'tab-1');

        self::assertSame(['ada', 'bo'], $this->presence->online('table'));
    }

    public function testAMemberSaysWhereTheyAre(): void
    {
        $this->open();
        $this->observed->take();

        $away = $this->presence->setAvailability('table', 'ada', Availability::Away);
        self::assertSame(Availability::Away, $this->member($away, 'ada')->availability);
        self::assertEquals([new AvailabilityChanged('table', 'ada', Availability::Away)], $this->observed->take());

        self::assertSame($away, $this->presence->setAvailability('table', 'ada', Availability::Away));
        self::assertSame([], $this->observed->take());

        $break = $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 15);
        self::assertSame(Availability::OnBreak, $this->member($break, 'ada')->availability);
        self::assertEquals(new DateTimeImmutable('2027-01-01 19:15:00', new DateTimeZone('UTC')), $this->member($break, 'ada')->backAt);

        $again = $this->presence->setAvailability('table', 'ada', Availability::OnBreak);
        self::assertNull($this->member($again, 'ada')->backAt);
        self::assertSame($again, $this->presence->setAvailability('table', 'ada', Availability::OnBreak));

        $longer = $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 5);
        $later = $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 5);
        self::assertSame($longer->version + 1, $later->version);
    }

    public function testBreakMinutesAreBounded(): void
    {
        $this->open();

        $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 1);
        $table = $this->presence->setAvailability('table', 'ada', Availability::OnBreak, Presence::MAX_BREAK_MINUTES);
        self::assertEquals(new DateTimeImmutable('2027-01-01 23:00:00', new DateTimeZone('UTC')), $this->member($table, 'ada')->backAt);

        foreach ([[Availability::OnBreak, 0], [Availability::OnBreak, 241], [Availability::Away, 5], [Availability::Here, 5]] as [$availability, $minutes]) {
            try {
                $this->presence->setAvailability('table', 'ada', $availability, $minutes);
                self::fail(\sprintf('%s for %d minutes is refused.', $availability->value, $minutes));
            } catch (InvalidPresence $invalid) {
                self::assertSame('The minutes until a return go with a break only, from 1 to 240.', $invalid->getMessage());
            }
        }
    }

    public function testAMemberChoosesWhoSeesThem(): void
    {
        $this->open();
        $this->observed->take();

        $table = $this->presence->setVisibility('table', 'ada', Visibility::Nobody);

        self::assertSame(Visibility::Nobody, $this->member($table, 'ada')->visibility);
        self::assertEquals([new VisibilityChanged('table', 'ada', Visibility::Nobody)], $this->observed->take());
        self::assertSame($table, $this->presence->setVisibility('table', 'ada', Visibility::Nobody));
        self::assertSame([], $this->observed->take());
    }

    public function testTheTableSetsItsStatusAndLabel(): void
    {
        $this->open();
        $this->observed->take();

        $table = $this->presence->setStatus('table', TableStatus::Playing, '  Scene 3 ');
        self::assertSame(TableStatus::Playing, $table->status);
        self::assertSame('Scene 3', $table->label);
        self::assertEquals([new TableStatusChanged('table', TableStatus::Playing)], $this->observed->take());

        self::assertSame($table, $this->presence->setStatus('table', TableStatus::Playing, 'Scene 3'));
        self::assertSame([], $this->observed->take());

        $relabelled = $this->presence->setStatus('table', TableStatus::Playing, 'Scene 4');
        self::assertSame('Scene 4', $relabelled->label);
        self::assertSame(TableStatus::Paused, $this->presence->setStatus('table', TableStatus::Paused, 'Scene 4')->status);
        self::assertSame('', $this->presence->setStatus('table', TableStatus::Paused)->label);
    }

    public function testAMemberIsAdmittedOnce(): void
    {
        $this->open();
        $this->observed->take();

        $table = $this->presence->admit('table', 'cy');
        self::assertSame(['gm', 'ada', 'bo', 'cy'], array_map(static fn (Member $member): string => $member->id, $table->members));
        self::assertSame(Role::Player, $this->member($table, 'cy')->role);
        self::assertSame(Visibility::Table, $this->member($table, 'cy')->visibility);
        self::assertEquals([new MemberAdmitted('table', 'cy')], $this->observed->take());

        $table = $this->presence->admit('table', 'di', Role::Observer, Visibility::Nobody);
        self::assertSame(Role::Observer, $this->member($table, 'di')->role);
        self::assertSame(Visibility::Nobody, $this->member($table, 'di')->visibility);

        $this->expectException(PresenceRefused::class);
        $this->expectExceptionMessageIsOrContains('The member cy is admitted already.');
        $this->presence->admit('table', 'cy');
    }

    public function testAnAdmittedMemberIsShownAsThePolicySays(): void
    {
        $this->presence->open('table', ['gm' => Role::GameMaster], new PresencePolicy(defaultVisibility: Visibility::Leads));

        $table = $this->presence->admit('table', 'ada');

        self::assertSame(Visibility::Leads, $this->member($table, 'ada')->visibility);
    }

    public function testAFullTableAdmitsNoOneMore(): void
    {
        $members = [];
        foreach (range(1, Table::MAX_MEMBERS) as $seat) {
            $members['member-'.$seat] = Role::Player;
        }

        $this->presence->open('table', $members);

        $this->expectException(InvalidPresence::class);
        $this->presence->admit('table', 'late');
    }

    public function testARemovedMemberIsToldGoneFirstWhenTheyWereThere(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->observed->take();

        $table = $this->presence->remove('table', 'ada');
        self::assertSame(['gm', 'bo'], array_map(static fn (Member $member): string => $member->id, $table->members));
        self::assertEquals([new MemberLeft('table', 'ada'), new MemberRemoved('table', 'ada')], $this->observed->take());

        $this->presence->remove('table', 'bo');
        self::assertEquals([new MemberRemoved('table', 'bo')], $this->observed->take());
    }

    public function testTheLastMemberIsNotRemoved(): void
    {
        $this->presence->open('table', ['gm' => Role::GameMaster]);

        $this->expectException(PresenceRefused::class);
        $this->expectExceptionMessageIsOrContains('The last member of a table is not removed: close the table.');
        $this->presence->remove('table', 'gm');
    }

    public function testAMemberPresenceIsErased(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 10);
        $this->presence->setVisibility('table', 'ada', Visibility::Leads);

        $this->observed->take();

        $table = $this->presence->forget('table', 'ada');
        $ada = $this->member($table, 'ada');

        self::assertEquals([new MemberLeft('table', 'ada'), new PresenceForgotten('table', 'ada')], $this->observed->take());
        self::assertSame([], $ada->connections);
        self::assertNull($ada->departedAt);
        self::assertNull($ada->backAt);
        self::assertFalse($ada->announced);
        self::assertSame(Availability::Here, $ada->availability);
        self::assertSame(Visibility::Leads, $ada->visibility);
        self::assertSame($table, $this->presence->forget('table', 'ada'));
        self::assertSame([], $this->observed->take());
    }

    public function testAnAwayMemberWithoutAConnectionIsErasedWithoutALeave(): void
    {
        $this->open();
        $this->presence->setAvailability('table', 'ada', Availability::Away);
        $this->observed->take();

        $this->presence->forget('table', 'ada');

        self::assertEquals([new PresenceForgotten('table', 'ada')], $this->observed->take());
    }

    public function testAClosedTableTellsWhoLeftAndChangesNoMore(): void
    {
        $this->open();
        $this->presence->connect('table', 'bo', 'tab-1');
        $this->presence->connect('table', 'gm', 'tab-1');

        $this->observed->take();

        $table = $this->presence->close('table');

        self::assertTrue($table->closed);
        self::assertEquals([new MemberLeft('table', 'gm'), new MemberLeft('table', 'bo'), new TableClosed('table')], $this->observed->take());
        self::assertSame([], $this->member($table, 'gm')->connections);
        self::assertFalse($this->member($table, 'bo')->announced);
        self::assertSame([], $this->presence->online('table'));

        $calls = [
            fn (): Table => $this->presence->connect('table', 'ada', 'tab-1'),
            fn (): Table => $this->presence->disconnect('table', 'ada', 'tab-1'),
            fn (): Table => $this->presence->admit('table', 'cy'),
            fn (): Table => $this->presence->remove('table', 'ada'),
            fn (): Table => $this->presence->setAvailability('table', 'ada', Availability::Away),
            fn (): Table => $this->presence->setVisibility('table', 'ada', Visibility::Nobody),
            fn (): Table => $this->presence->setStatus('table', TableStatus::Playing),
            fn (): Table => $this->presence->forget('table', 'ada'),
            fn (): Table => $this->presence->close('table'),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                self::fail('A closed table changes no more.');
            } catch (PresenceRefused $refused) {
                self::assertSame('The table table is closed.', $refused->getMessage());
            }
        }
    }

    public function testAStaleTableIsRefused(): void
    {
        $this->open();
        $stale = $this->presence->table('table');
        $this->presence->connect('table', 'ada', 'tab-1');

        $this->expectException(PresenceConflict::class);
        $this->store->save($stale);
    }

    public function testTheViewerSeesEachMemberAsTheyShowThemselves(): void
    {
        $this->open();
        $this->presence->connect('table', 'gm', 'tab-1');
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->presence->setAvailability('table', 'ada', Availability::Away);
        $this->presence->setStatus('table', TableStatus::OnBreak, 'Back at 21:00');

        $view = $this->presence->view('table', 'bo');

        self::assertSame('table', $view->table);
        self::assertSame('bo', $view->viewer);
        self::assertSame(TableStatus::OnBreak, $view->status);
        self::assertSame('Back at 21:00', $view->label);
        self::assertFalse($view->closed);
        self::assertSame(2, $view->present);
        self::assertEquals(new MemberPresence('gm', Role::GameMaster, PresenceState::Online, false), $view->member('gm'));
        self::assertEquals(new MemberPresence('ada', Role::Player, PresenceState::Away, false), $view->member('ada'));
        self::assertEquals(new MemberPresence('bo', Role::Player, PresenceState::Offline, true, null, 0), $view->member('bo'));
        self::assertNull($view->member('cy'));
        self::assertSame([
            'table' => 'table',
            'viewer' => 'bo',
            'status' => 'on-break',
            'label' => 'Back at 21:00',
            'closed' => false,
            'present' => 2,
            'members' => [
                ['member' => 'gm', 'role' => 'game-master', 'state' => 'online', 'self' => false, 'backIn' => null, 'connections' => null],
                ['member' => 'ada', 'role' => 'player', 'state' => 'away', 'self' => false, 'backIn' => null, 'connections' => null],
                ['member' => 'bo', 'role' => 'player', 'state' => 'offline', 'self' => true, 'backIn' => null, 'connections' => 0],
            ],
        ], $view->toArray());

        self::assertSame(2, $this->presence->view('table', 'ada')->member('ada')?->connections);
    }

    public function testAHiddenMembersActivityLeavesTheViewUnchanged(): void
    {
        $this->open();
        $this->presence->setVisibility('table', 'ada', Visibility::Nobody);
        $before = $this->presence->view('table', 'bo')->toArray();

        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::Away);
        $this->presence->disconnect('table', 'ada', 'tab-1');

        self::assertSame($before, $this->presence->view('table', 'bo')->toArray());
    }

    public function testTheViewerCountsOnlyTheirLiveConnections(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->now->sleep(40);
        $this->presence->connect('table', 'ada', 'tab-2');
        $this->now->sleep(10);

        self::assertSame(1, $this->presence->view('table', 'ada')->member('ada')?->connections);
    }

    public function testABreakShowsTheSecondsUntilTheReturn(): void
    {
        $this->presence->open('table', ['ada' => Role::Player, 'bo' => Role::Player], new PresencePolicy(timeout: 600));
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 2);

        self::assertSame(120, $this->seenBy('bo', 'ada')->backIn);
        $this->now->sleep(0.001);
        self::assertSame(120, $this->seenBy('bo', 'ada')->backIn);
        $this->now->sleep(0.999);
        self::assertSame(119, $this->seenBy('bo', 'ada')->backIn);
        $this->now->sleep(118.999);
        self::assertSame(1, $this->seenBy('bo', 'ada')->backIn);
        self::assertSame(PresenceState::OnBreak, $this->seenBy('bo', 'ada')->state);
        $this->now->sleep(0.001);
        self::assertNull($this->seenBy('bo', 'ada')->backIn);
    }

    public function testABreakWithoutAReturnShowsNoSeconds(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::OnBreak);

        $ada = $this->presence->view('table', 'bo')->member('ada');

        self::assertSame(PresenceState::OnBreak, $ada?->state);
        self::assertNull($ada->backIn);
    }

    public function testAnOfflineMemberOnABreakShowsNoReturn(): void
    {
        $this->open();
        $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 10);

        $ada = $this->presence->view('table', 'bo')->member('ada');

        self::assertSame(PresenceState::Offline, $ada?->state);
        self::assertNull($ada->backIn);
    }

    public function testAMemberShownToTheLeadsIsOfflineToThePlayers(): void
    {
        $this->presence->open('table', ['gm' => Role::GameMaster, 'helper' => Role::Assistant, 'ada' => Role::Player, 'bo' => Role::Player, 'eve' => Role::Observer]);
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setVisibility('table', 'ada', Visibility::Leads);

        self::assertSame(PresenceState::Online, $this->presence->view('table', 'gm')->member('ada')?->state);
        self::assertSame(PresenceState::Online, $this->presence->view('table', 'helper')->member('ada')?->state);
        self::assertSame(PresenceState::Offline, $this->presence->view('table', 'bo')->member('ada')?->state);
        self::assertSame(PresenceState::Offline, $this->presence->view('table', 'eve')->member('ada')?->state);
        self::assertSame(PresenceState::Online, $this->presence->view('table', 'ada')->member('ada')?->state);
        self::assertSame(0, $this->presence->view('table', 'bo')->present);
        self::assertSame(['ada'], $this->presence->online('table'));
    }

    public function testHidingMidBreakTakesTheCountdownFromThePlayersOnly(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 1);

        $this->now->sleep(30);
        self::assertSame(30, $this->seenBy('bo', 'ada')->backIn);

        $this->presence->setVisibility('table', 'ada', Visibility::Leads);

        self::assertEquals(new MemberPresence('ada', Role::Player, PresenceState::Offline, false), $this->seenBy('bo', 'ada'));
        self::assertSame(0, $this->presence->view('table', 'bo')->present);
        self::assertSame(30, $this->seenBy('gm', 'ada')->backIn);
    }

    public function testAMemberShownToNobodyIsOfflineToEveryoneButThemselves(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->presence->setVisibility('table', 'ada', Visibility::Nobody);

        self::assertSame(PresenceState::Offline, $this->presence->view('table', 'gm')->member('ada')?->state);
        self::assertSame(PresenceState::Online, $this->presence->view('table', 'ada')->member('ada')?->state);
        self::assertSame(1, $this->presence->view('table', 'ada')->present);
    }

    public function testABlockedViewerSeesTheMemberOffline(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->blocked->pairs[] = ['ada', 'bo'];

        self::assertSame(PresenceState::Offline, $this->presence->view('table', 'bo')->member('ada')?->state);
        self::assertSame(PresenceState::Online, $this->presence->view('table', 'gm')->member('ada')?->state);
        self::assertSame(PresenceState::Online, $this->presence->view('table', 'ada')->member('ada')?->state);
    }

    public function testAMemberWhoBlockedThemselvesStillSeesThemselves(): void
    {
        $this->open();
        $this->presence->connect('table', 'ada', 'tab-1');
        $this->blocked->pairs[] = ['ada', 'ada'];

        self::assertSame(PresenceState::Online, $this->presence->view('table', 'ada')->member('ada')?->state);
    }

    public function testAServiceWithoutABlockListShowsEveryMember(): void
    {
        $presence = new Presence($this->store, $this->now);
        $presence->open('table', ['gm' => Role::GameMaster, 'ada' => Role::Player]);
        $presence->connect('table', 'ada', 'tab-1');

        self::assertSame(PresenceState::Online, $presence->view('table', 'gm')->member('ada')?->state);
    }

    public function testOnlyAMemberViewsTheTable(): void
    {
        $this->open();

        $this->expectException(PresenceNotFound::class);
        $this->presence->view('table', 'stranger');
    }

    public function testAClosedTableIsViewedClosed(): void
    {
        $this->open();
        $this->presence->close('table');

        self::assertTrue($this->presence->view('table', 'gm')->closed);
    }

    public function testEveryExceptionIsAPresenceException(): void
    {
        $this->expectException(PresenceException::class);
        $this->presence->table('nowhere');
    }

    private function seenBy(string $viewer, string $member): MemberPresence
    {
        $seen = $this->presence->view('table', $viewer)->member($member);
        self::assertInstanceOf(MemberPresence::class, $seen);

        return $seen;
    }

    private function open(): Table
    {
        return $this->presence->open('table', ['gm' => Role::GameMaster, 'ada' => Role::Player, 'bo' => Role::Player]);
    }

    private function member(Table $table, string $id): Member
    {
        $member = $table->member($id);
        self::assertInstanceOf(Member::class, $member);

        return $member;
    }

    /**
     * @return list<string>
     */
    private function connections(Table $table, string $member): array
    {
        return array_map(static fn (Connection $connection): string => $connection->id, $this->member($table, $member)->connections);
    }

    public function testABreakLastsItsMinutesWhenTheClocksGoBack(): void
    {
        $clock = new MockClock('2026-11-01 01:45:00', 'America/Toronto');
        $this->presence = new Presence($this->store, $clock, $this->observed, $this->blocked);
        $this->open();

        $table = $this->presence->setAvailability('table', 'ada', Availability::OnBreak, 30);

        self::assertSame($clock->now()->getTimestamp() + 1_800, $this->member($table, 'ada')->backAt?->getTimestamp());
    }
}
