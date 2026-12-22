<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\TablePresence\Availability;
use Tilttek\TablePresence\Connection;
use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Exception\PresenceConflict;
use Tilttek\TablePresence\Internal\Identifier;
use Tilttek\TablePresence\Internal\Millis;
use Tilttek\TablePresence\Member;
use Tilttek\TablePresence\PresencePolicy;
use Tilttek\TablePresence\Role;
use Tilttek\TablePresence\Store\InMemoryPresenceStore;
use Tilttek\TablePresence\Table;
use Tilttek\TablePresence\TableStatus;
use Tilttek\TablePresence\Visibility;

#[CoversClass(Table::class)]
#[CoversClass(Member::class)]
#[CoversClass(Connection::class)]
#[CoversClass(PresencePolicy::class)]
#[CoversClass(Role::class)]
#[CoversClass(InMemoryPresenceStore::class)]
#[CoversClass(InvalidPresence::class)]
#[CoversClass(PresenceConflict::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Millis::class)]
final class ValuesTest extends TestCase
{
    public function testThePolicyHasItsDefaults(): void
    {
        $policy = new PresencePolicy();

        self::assertSame(45, $policy->timeout);
        self::assertSame(20, $policy->grace);
        self::assertSame(5, $policy->maxConnections);
        self::assertSame(Visibility::Table, $policy->defaultVisibility);
        self::assertSame(45_000, $policy->timeoutMillis());
        self::assertSame(20_000, $policy->graceMillis());
    }

    public function testThePolicyTakesItsBounds(): void
    {
        $low = new PresencePolicy(5, 0, 1);
        $high = new PresencePolicy(600, 600, 16);

        self::assertSame([5, 0, 1], [$low->timeout, $low->grace, $low->maxConnections]);
        self::assertSame([600, 600, 16], [$high->timeout, $high->grace, $high->maxConnections]);
    }

    /**
     * @return iterable<string, array{int, int, int, string}>
     */
    public static function outOfBoundsPolicies(): iterable
    {
        yield 'a timeout too short' => [4, 20, 5, 'The heartbeat timeout is 5 to 600 seconds.'];
        yield 'a timeout too long' => [601, 20, 5, 'The heartbeat timeout is 5 to 600 seconds.'];
        yield 'a negative grace' => [45, -1, 5, 'The grace delay is 0 to 600 seconds.'];
        yield 'a grace too long' => [45, 601, 5, 'The grace delay is 0 to 600 seconds.'];
        yield 'no connection' => [45, 20, 0, 'A member keeps 1 to 16 connections.'];
        yield 'too many connections' => [45, 20, 17, 'A member keeps 1 to 16 connections.'];
    }

    #[DataProvider('outOfBoundsPolicies')]
    public function testAPolicyOutOfItsBoundsIsRefused(int $timeout, int $grace, int $connections, string $message): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains($message);
        new PresencePolicy($timeout, $grace, $connections);
    }

    public function testTheLeadsAreTheGameMasterAndTheAssistants(): void
    {
        self::assertTrue(Role::GameMaster->leads());
        self::assertTrue(Role::Assistant->leads());
        self::assertFalse(Role::Player->leads());
        self::assertFalse(Role::Observer->leads());
    }

    public function testAMemberHasItsDefaults(): void
    {
        $member = new Member('ada');

        self::assertSame(Role::Player, $member->role);
        self::assertSame(Visibility::Table, $member->visibility);
        self::assertSame(Availability::Here, $member->availability);
        self::assertNull($member->backAt);
        self::assertSame([], $member->connections);
        self::assertNull($member->departedAt);
        self::assertFalse($member->announced);
        self::assertFalse($member->hasPresence());
        self::assertNull($member->connection('tab-1'));
    }

    public function testAMemberKeepsSixteenConnectionsAtMost(): void
    {
        $connections = array_map(static fn (int $tab): Connection => new Connection('tab-'.$tab, self::at(0)), range(1, PresencePolicy::MAX_CONNECTIONS));
        $member = new Member('ada', connections: $connections);
        self::assertCount(16, $member->connections);
        self::assertSame($connections[3], $member->connection('tab-4'));

        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('A member keeps 16 connections at most.');
        new Member('ada', connections: [...$connections, new Connection('tab-17', self::at(0))]);
    }

    public function testAConnectionComesOnce(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The connection tab-1 comes twice for the member ada.');
        new Member('ada', connections: [new Connection('tab-1', self::at(0)), new Connection('tab-1', self::at(1))]);
    }

    public function testAReturnIsExpectedOnlyOnABreak(): void
    {
        $member = new Member('ada', availability: Availability::OnBreak, backAt: self::at(600));
        self::assertEquals(self::at(600), $member->backAt);

        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('A return is expected only from a member on a break.');
        new Member('ada', availability: Availability::Away, backAt: self::at(600));
    }

    public function testAMemberIdentifierIsChecked(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a member is 1 to 128 letters');
        new Member('ada@example.org');
    }

    public function testAConnectionIdentifierIsChecked(): void
    {
        self::assertSame('tab-1', new Connection('tab-1', self::at(0))->id);

        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a connection is 1 to 128 letters');
        new Connection('1tab', self::at(0));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function identifiers(): iterable
    {
        yield 'a letter' => ['a', true];
        yield 'every allowed character' => ['Ab0_.:-', true];
        yield 'the longest' => ['a'.str_repeat('b', 127), true];
        yield 'too long' => ['a'.str_repeat('b', 128), false];
        yield 'empty' => ['', false];
        yield 'a digit first' => ['0a', false];
        yield 'an at sign' => ['a@b', false];
        yield 'a space' => ['a b', false];
        yield 'a trailing new line' => ["a\n", false];
    }

    #[DataProvider('identifiers')]
    public function testAnIdentifierHasItsShape(string $value, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidPresence::class);
            $this->expectExceptionMessageIsOrContains('The identifier of a table is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        }

        self::assertSame($value, Identifier::check($value, 'a table'));
    }

    public function testAConnectionLivesUntilItsTimeout(): void
    {
        $policy = new PresencePolicy(timeout: 10, grace: 0);
        $member = new Member('ada', connections: [new Connection('tab-1', self::at(0)), new Connection('tab-2', self::at(5))], announced: true);
        $now = Millis::of(self::at(0));

        self::assertCount(2, $member->live($now + 10_000, $policy));
        self::assertSame([$member->connections[1]], $member->live($now + 10_001, $policy));
        self::assertSame([], $member->live($now + 15_001, $policy));
        self::assertTrue($member->isOnline($now + 15_000, $policy));
        self::assertFalse($member->isOnline($now + 15_001, $policy));
        self::assertEquals(self::at(15), $member->lastContact($policy));
    }

    public function testTheGraceDelayRunsFromTheLastContact(): void
    {
        $policy = new PresencePolicy(timeout: 10, grace: 30);
        $member = new Member('ada', departedAt: self::at(100), announced: true);
        $now = Millis::of(self::at(0));

        self::assertEquals(self::at(100), $member->lastContact($policy));
        self::assertTrue($member->isOnline($now + 130_000, $policy));
        self::assertFalse($member->isOnline($now + 130_001, $policy));
        self::assertTrue($member->hasPresence());
    }

    public function testTheLastContactIsTheLatestOfTheDepartureAndTheTimeouts(): void
    {
        $policy = new PresencePolicy(timeout: 10);
        $earlier = new Member('ada', connections: [new Connection('tab-1', self::at(0))], departedAt: self::at(50));
        $later = new Member('ada', connections: [new Connection('tab-1', self::at(60)), new Connection('tab-2', self::at(20))], departedAt: self::at(50));

        self::assertEquals(self::at(50), $earlier->lastContact($policy));
        self::assertEquals(self::at(70), $later->lastContact($policy));
        self::assertNull(new Member('ada')->lastContact($policy));
        self::assertFalse(new Member('ada')->isOnline(Millis::of(self::at(0)), $policy));
    }

    public function testTheLastContactKeepsTheDepartureWhenAHeartbeatEndsInTheSameMillisecond(): void
    {
        $departed = new DateTimeImmutable('2027-01-01 00:00:50.000100', new DateTimeZone('UTC'));
        $member = new Member('ada', connections: [new Connection('tab-1', new DateTimeImmutable('2027-01-01 00:00:40.000900', new DateTimeZone('UTC')))], departedAt: $departed);

        self::assertEquals($departed, $member->lastContact(new PresencePolicy(timeout: 10)));
    }

    public function testATableFindsAMemberByItsIdentifier(): void
    {
        $table = new Table('table', [new Member('ada'), new Member('bo')]);

        self::assertSame($table->members[1], $table->member('bo'));
        self::assertNull($table->member('cy'));
    }

    public function testAMemberHasPresenceToErase(): void
    {
        self::assertTrue(new Member('ada', connections: [new Connection('tab-1', self::at(0))])->hasPresence());
        self::assertTrue(new Member('ada', announced: true)->hasPresence());
        self::assertTrue(new Member('ada', departedAt: self::at(0))->hasPresence());
        self::assertTrue(new Member('ada', availability: Availability::Away)->hasPresence());
        self::assertTrue(new Member('ada', availability: Availability::OnBreak)->hasPresence());
    }

    public function testAMemberChangesIntoAnotherMember(): void
    {
        $member = new Member('ada', Role::Assistant, Visibility::Leads, Availability::OnBreak, self::at(60), [new Connection('tab-1', self::at(0))], self::at(5), true);

        $contact = $member->withContact([], self::at(9), false);
        self::assertSame([Role::Assistant, Visibility::Leads, Availability::OnBreak, [], false], [$contact->role, $contact->visibility, $contact->availability, $contact->connections, $contact->announced]);
        self::assertEquals([self::at(60), self::at(9)], [$contact->backAt, $contact->departedAt]);

        $available = $member->withAvailability(Availability::Away, null);
        self::assertSame([Role::Assistant, Visibility::Leads, Availability::Away, $member->connections, true], [$available->role, $available->visibility, $available->availability, $available->connections, $available->announced]);
        self::assertNull($available->backAt);
        self::assertEquals(self::at(5), $available->departedAt);

        $visible = $member->withVisibility(Visibility::Nobody);
        self::assertSame([Role::Assistant, Visibility::Nobody, Availability::OnBreak, $member->connections, true], [$visible->role, $visible->visibility, $visible->availability, $visible->connections, $visible->announced]);
        self::assertEquals([self::at(60), self::at(5)], [$visible->backAt, $visible->departedAt]);

        $forgotten = $member->forgotten();
        self::assertSame(['ada', Role::Assistant, Visibility::Leads, Availability::Here, [], false], [$forgotten->id, $forgotten->role, $forgotten->visibility, $forgotten->availability, $forgotten->connections, $forgotten->announced]);
        self::assertNull($forgotten->backAt);
        self::assertNull($forgotten->departedAt);
    }

    public function testATableHasItsDefaults(): void
    {
        $table = new Table('table', [new Member('ada')]);

        self::assertEquals(new PresencePolicy(), $table->policy);
        self::assertSame(TableStatus::Gathering, $table->status);
        self::assertSame('', $table->label);
        self::assertFalse($table->closed);
        self::assertSame(0, $table->version);
        self::assertNull($table->member('bo'));
    }

    public function testATableHasOneToFortyMembers(): void
    {
        $members = array_map(static fn (int $seat): Member => new Member('member-'.$seat), range(1, Table::MAX_MEMBERS));
        self::assertCount(40, new Table('table', $members)->members);

        foreach ([[], [...$members, new Member('late')]] as $wrong) {
            try {
                new Table('table', $wrong);
                self::fail('A table has 1 to 40 members.');
            } catch (InvalidPresence $invalid) {
                self::assertSame('A table has 1 to 40 members.', $invalid->getMessage());
            }
        }
    }

    public function testAMemberComesOnceAtATable(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The member ada comes twice at the table.');
        new Table('table', [new Member('ada'), new Member('bo'), new Member('ada')]);
    }

    public function testATableIdentifierIsChecked(): void
    {
        $this->expectException(InvalidPresence::class);
        new Table('a table', [new Member('ada')]);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function labels(): iterable
    {
        yield 'empty' => ['', true];
        yield 'a scene' => ['Scene 3', true];
        yield 'accents and an emoji' => ['Pause café ☕', true];
        yield 'the longest' => [str_repeat('é', 80), true];
        yield 'too long' => [str_repeat('é', 81), false];
        yield 'a new line' => ["Scene\n3", false];
        yield 'a trailing new line' => ["Scene 3\n", false];
        yield 'a right-to-left override' => ["Scene \u{202E}3", false];
        yield 'a leading space' => [' Scene 3', false];
        yield 'a trailing space' => ['Scene 3 ', false];
        yield 'not UTF-8' => ["Sc\xE9ne", false];
    }

    #[DataProvider('labels')]
    public function testALabelHasItsShape(string $label, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidPresence::class);
            $this->expectExceptionMessageIsOrContains('The label of a table is up to 80 characters, without control characters or surrounding spaces.');
        }

        self::assertSame($label, new Table('table', [new Member('ada')], label: $label)->label);
    }

    public function testATableVersionIsZeroOrMore(): void
    {
        $this->expectException(InvalidPresence::class);
        $this->expectExceptionMessageIsOrContains('The version of a table is 0 or more.');
        new Table('table', [new Member('ada')], version: -1);
    }

    public function testATableChangesIntoAnotherTable(): void
    {
        $policy = new PresencePolicy(timeout: 30);
        $table = new Table('table', [new Member('ada'), new Member('bo')], $policy, TableStatus::Playing, 'Scene 1', false, 3);

        $members = $table->withMembers([new Member('cy')]);
        self::assertSame(['table', $policy, TableStatus::Playing, 'Scene 1', false, 3], [$members->id, $members->policy, $members->status, $members->label, $members->closed, $members->version]);
        self::assertSame('cy', $members->members[0]->id);

        $changed = $table->withMember(new Member('bo', Role::Assistant));
        self::assertSame(['ada', 'bo'], array_map(static fn (Member $member): string => $member->id, $changed->members));
        self::assertSame(Role::Player, $changed->members[0]->role);
        self::assertSame(Role::Assistant, $changed->members[1]->role);

        $status = $table->withStatus(TableStatus::Paused, 'Scene 2');
        self::assertSame([$table->members, $policy, TableStatus::Paused, 'Scene 2', false, 3], [$status->members, $status->policy, $status->status, $status->label, $status->closed, $status->version]);

        $closed = $table->closedWith([new Member('ada')]);
        self::assertSame([$policy, TableStatus::Playing, 'Scene 1', true, 3], [$closed->policy, $closed->status, $closed->label, $closed->closed, $closed->version]);
        self::assertCount(1, $closed->members);

        $versioned = $closed->withVersion(9);
        self::assertSame([$closed->members, $policy, TableStatus::Playing, 'Scene 1', true, 9], [$versioned->members, $versioned->policy, $versioned->status, $versioned->label, $versioned->closed, $versioned->version]);
    }

    public function testTheStoreKeepsATableAtItsNextVersion(): void
    {
        $store = new InMemoryPresenceStore();
        self::assertNull($store->table('table'));

        $kept = $store->save(new Table('table', [new Member('ada')]));
        self::assertSame(1, $kept->version);
        self::assertSame($kept, $store->table('table'));
        self::assertSame(2, $store->save($kept)->version);

        try {
            $store->save($kept);
            self::fail('A stale table is refused.');
        } catch (PresenceConflict $presenceConflict) {
            self::assertSame('The table table changed since it was read.', $presenceConflict->getMessage());
        }

        $this->expectException(PresenceConflict::class);
        $store->save(new Table('table', [new Member('ada')]));
    }

    public function testMillisAreTheMillisecondsSinceTheEpoch(): void
    {
        self::assertSame(1_798_830_000_250, Millis::of(new DateTimeImmutable('2027-01-01 19:00:00.250', new DateTimeZone('UTC'))));
    }

    private static function at(int $seconds): DateTimeImmutable
    {
        return new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC'))->modify(\sprintf('+%d seconds', $seconds));
    }

    public function testTheLastContactFollowsTheTimeoutWhenTheClocksGoBack(): void
    {
        $seen = new DateTimeImmutable('2026-11-01T01:59:55-04:00')->setTimezone(new DateTimeZone('America/Toronto'));

        self::assertSame($seen->getTimestamp() + 10, new Member('ada', connections: [new Connection('tab-1', $seen)])->lastContact(new PresencePolicy(timeout: 10))?->getTimestamp());
    }
}
