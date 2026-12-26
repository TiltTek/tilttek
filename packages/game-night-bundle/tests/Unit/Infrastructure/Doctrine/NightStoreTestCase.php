<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\RegistrationStatus;
use Tilttek\GameNight\Table;

/**
 * What every store of nights does, whatever keeps them.
 */
abstract class NightStoreTestCase extends TestCase
{
    abstract protected function store(): NightStore;

    public function testANightComesBackAsItWasKept(): void
    {
        $store = $this->store();
        $night = self::full();
        $kept = $store->save($night);

        self::assertSame(1, $kept->version);
        self::assertSame(self::values($night->withVersion(1)), self::values($store->night('one')));

        $bare = $store->save(self::night('two'));
        self::assertSame(self::values($bare), self::values($store->night('two')));
    }

    public function testAChangeReplacesWhatTheNightHeld(): void
    {
        $store = $this->store();
        $other = $store->save(self::full('other'));
        $kept = $store->save(self::full());

        $changed = $store->save(new GameNight(
            'one',
            new DateTimeImmutable('2027-04-01 18:00 UTC'),
            new DateTimeImmutable('2027-04-01 20:00 UTC'),
            'cafe',
            'ivy',
            [new Table('second', 4), new Table('first', 3, 'chess')],
            NightStatus::Cancelled,
            [new Registration('cleo', false, RegistrationStatus::Confirmed, 'first'), new Registration('ada')],
            ['azul', 'chess'],
            ['ada' => 'chess'],
            $kept->version,
        ));

        self::assertSame(2, $changed->version);
        self::assertSame(self::values($changed), self::values($store->night('one')));
        self::assertSame(self::values($other), self::values($store->night('other')));

        $emptied = $store->save(self::night(version: 2));
        self::assertSame(self::values($emptied), self::values($store->night('one')));
    }

    public function testTheOrderOfTheSignUpsIsThatOfTheNight(): void
    {
        $store = $this->store();
        $night = $store->save(self::night(registrations: ['ada', 'bob', 'cleo', 'dan']));

        foreach ([
            'one in the middle leaves' => ['ada', 'cleo', 'dan'],
            'and signs up again, last' => ['ada', 'cleo', 'dan', 'bob'],
            'the first leaves, two come' => ['cleo', 'dan', 'bob', 'eve', 'ada'],
            'another tool turned them round' => ['ada', 'eve', 'bob', 'dan', 'cleo'],
            'nobody' => [],
            'all again' => ['dan', 'ada'],
        ] as $what => $members) {
            $night = $store->save(self::night(registrations: $members, version: $night->version));
            self::assertSame($members, array_map(static fn (Registration $registration): string => $registration->member, $store->night('one')->registrations), $what);
        }
    }

    public function testAnotherVersionOrATakenIdentifierIsAConflict(): void
    {
        $store = $this->store();
        $first = $store->save(self::full());
        $second = $store->save($first);

        self::assertConflict(static fn (): GameNight => $store->save($first));
        self::assertConflict(static fn (): GameNight => $store->save(self::night()));
        self::assertConflict(static fn (): GameNight => $store->save(self::night(version: 3)));
        self::assertConflict(static fn (): GameNight => $store->save(self::night('gone', version: 1)));
        self::assertSame(self::values($second), self::values($store->night('one')));
    }

    public function testANightNobodyPlannedIsNotFound(): void
    {
        $store = $this->store();
        $store->save(self::night());

        foreach (['two', 'One', "one\0", 'one '] as $id) {
            try {
                $store->night($id);
                self::fail('There is no such night.');
            } catch (NightNotFound $notFound) {
                self::assertEquals(NightNotFound::withId($id), $notFound);
            }
        }
    }

    public function testMembersThatDifferByCaseAreTwo(): void
    {
        $store = $this->store();
        $store->save(new GameNight('one', self::start(), self::start('+1 hour'), 'club', 'hal', [new Table('a', 3), new Table('A', 3)], NightStatus::Published, [new Registration('Alix', table: 'a'), new Registration('alix', table: 'A')], ['azul', 'Azul'], ['Alix' => 'azul', 'alix' => 'Azul']));
        $store->save(self::night('ONE'));

        $night = $store->night('one');
        self::assertSame([['Alix' => 'azul', 'alix' => 'Azul'], ['a', 'A'], ['azul', 'Azul']], [$night->ballots, array_map(static fn (Table $table): string => $table->id, $night->tables), $night->candidates]);
        self::assertSame([], $store->night('ONE')->registrations);
    }

    /**
     * A night with something in each of its parts.
     */
    protected static function full(string $id = 'one'): GameNight
    {
        return new GameNight(
            $id,
            new DateTimeImmutable('2027-03-20 23:30:15 America/Toronto'),
            new DateTimeImmutable('2027-03-21 02:30:45 America/Toronto'),
            'club',
            'hal',
            [new Table('first', 4, 'game@2', 'ada'), new Table('second', 1)],
            NightStatus::Published,
            [new Registration('bob', true, RegistrationStatus::Confirmed, 'first'), new Registration('ada', false, RegistrationStatus::Confirmed), new Registration('cleo', true, RegistrationStatus::Waitlisted)],
            ['game@2', 'azul'],
            ['bob' => 'azul', 'cleo' => 'game@2'],
        );
    }

    /**
     * @param list<string> $registrations the members
     */
    protected static function night(string $id = 'one', string $at = '2027-03-20 19:00 UTC', string $host = 'hal', NightStatus $status = NightStatus::Published, array $registrations = [], int $version = 0, ?string $leader = null): GameNight
    {
        return new GameNight($id, self::start(at: $at), self::start('+3 hours', $at), 'club', $host, [new Table('first', 9, null, $leader)], $status, array_map(static fn (string $member): Registration => new Registration($member), $registrations), version: $version);
    }

    /**
     * What a night holds, its moments as instants.
     *
     * @return array<string, mixed>
     */
    protected static function values(GameNight $night): array
    {
        $ballots = $night->ballots;
        ksort($ballots);

        return [
            'id' => $night->id, 'version' => $night->version, 'status' => $night->status,
            'at' => [$night->startsAt->getTimestamp(), $night->endsAt->getTimestamp()],
            'where' => [$night->venue, $night->host],
            'tables' => array_map(get_object_vars(...), $night->tables),
            'registrations' => array_map(get_object_vars(...), $night->registrations),
            'candidates' => $night->candidates, 'ballots' => $ballots,
        ];
    }

    /**
     * @param Closure(): mixed $write
     */
    protected static function assertConflict(Closure $write): void
    {
        try {
            $write();
            self::fail('The night changed meanwhile.');
        } catch (NightConflict $nightConflict) {
            self::assertStringContainsString('changed', $nightConflict->getMessage());
        }
    }

    private static function start(string $after = '+0 hours', string $at = '2027-03-20 19:00 UTC'): DateTimeImmutable
    {
        return new DateTimeImmutable($at)->modify($after);
    }
}
