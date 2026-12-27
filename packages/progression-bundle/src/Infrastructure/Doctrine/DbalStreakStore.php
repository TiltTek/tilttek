<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Store\StreakStore;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\Reminder;
use Tilttek\Progression\Streak\SharedStreak;
use Tilttek\Progression\Streak\StreakGesture;
use Tilttek\Progression\Streak\StreakState;
use Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The streaks in seven tables, through a DBAL connection: the gestures, one row per streak and activity; the frozen
 * and the paused units; the state of each member's streak, written over in a transaction; the excuses, by key, with
 * the members they name; the shared streaks, by key, with the run each was last seen on; and the reminders, one per
 * member and streak.
 */
final readonly class DbalStreakStore implements StreakStore
{
    private const string GESTURE_COLUMNS = 'streak, member, activity, unit, occurred_at';

    private const string STATE_COLUMNS = 'streak, member, current_run, best_run, run_start, last_active, timezone, day_start';

    private const string SHARED_COLUMNS = 'share_key, streak, inviter, invitee, invited_at, accepted_at, current_run, last_active';

    private const string EXCUSE_COLUMNS = 'excuse_key, from_at, until_at, streaks, members';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(StreakGesture $gesture): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?)', ProgressionTables::GESTURES, self::GESTURE_COLUMNS), 'streak, activity'),
            [$gesture->streak, $gesture->member->toString(), $gesture->activity, $gesture->unit, Rows::utc($gesture->occurredAt)],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, Types::DATETIME_IMMUTABLE],
        );
    }

    #[Override]
    public function remove(string $activity): array
    {
        return $this->connection->transactional(static function (Connection $connection) use ($activity): array {
            $removed = array_map(
                static fn (array $row): StreakGesture => new StreakGesture(
                    Rows::text($row['streak']),
                    ResourceReference::fromString(Rows::text($row['member'])),
                    Rows::text($row['activity']),
                    Rows::integer($row['unit']),
                    Rows::date($row['occurred_at']),
                ),
                $connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE activity = ? ORDER BY streak', self::GESTURE_COLUMNS, ProgressionTables::GESTURES), [$activity]),
            );
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE activity = ?', ProgressionTables::GESTURES), [$activity]);

            return $removed;
        });
    }

    #[Override]
    public function units(string $streak, ResourceReference $member): array
    {
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT DISTINCT unit FROM %s WHERE %s AND streak = ? ORDER BY unit', ProgressionTables::GESTURES, Rows::same('member')), [$member->toString(), $member->toString(), $streak]));
    }

    #[Override]
    public function freeze(string $streak, ResourceReference $member, int $unit): bool
    {
        $inserted = $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (streak, member, unit) VALUES (?, ?, ?)', ProgressionTables::FREEZES), 'member, streak, unit'),
            [$streak, $member->toString(), $unit],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER],
        );

        if (0 === $inserted) {
            Rows::assertFree($this->connection, ProgressionTables::FREEZES, Rows::near('member').' AND streak = ? AND unit = ?', [$member->toString(), $member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
        }

        return 0 < $inserted;
    }

    #[Override]
    public function thaw(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ? AND unit = ?', ProgressionTables::FREEZES, Rows::same('member')), [$member->toString(), $member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
    }

    #[Override]
    public function frozen(string $streak, ResourceReference $member): array
    {
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT unit FROM %s WHERE %s AND streak = ? ORDER BY unit', ProgressionTables::FREEZES, Rows::same('member')), [$member->toString(), $member->toString(), $streak]));
    }

    #[Override]
    public function pause(string $streak, ResourceReference $member, int $unit): bool
    {
        $inserted = $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (streak, member, unit) VALUES (?, ?, ?)', ProgressionTables::PAUSES), 'member, streak, unit'),
            [$streak, $member->toString(), $unit],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER],
        );

        if (0 === $inserted) {
            Rows::assertFree($this->connection, ProgressionTables::PAUSES, Rows::near('member').' AND streak = ? AND unit = ?', [$member->toString(), $member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
        }

        return 0 < $inserted;
    }

    #[Override]
    public function unpause(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ? AND unit = ?', ProgressionTables::PAUSES, Rows::same('member')), [$member->toString(), $member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
    }

    #[Override]
    public function paused(string $streak, ResourceReference $member): array
    {
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT unit FROM %s WHERE %s AND streak = ? ORDER BY unit', ProgressionTables::PAUSES, Rows::same('member')), [$member->toString(), $member->toString(), $streak]));
    }

    #[Override]
    public function excuse(Excuse $excuse): bool
    {
        $inserted = $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?)', ProgressionTables::EXCUSES, self::EXCUSE_COLUMNS), 'excuse_key'),
            [$excuse->key, Rows::utc($excuse->from), Rows::utc($excuse->until), json_encode($excuse->streaks, \JSON_THROW_ON_ERROR), self::members($excuse)],
            [ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::STRING, ParameterType::STRING],
        );

        if (0 === $inserted) {
            Rows::assertFree($this->connection, ProgressionTables::EXCUSES, Rows::near('excuse_key'), [$excuse->key, $excuse->key]);
        }

        return 0 < $inserted;
    }

    #[Override]
    public function lift(string $key): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ProgressionTables::EXCUSES, Rows::same('excuse_key')), [$key, $key]);
    }

    #[Override]
    public function excuses(): array
    {
        return self::excusesOn($this->connection);
    }

    #[Override]
    public function share(SharedStreak $shared): bool
    {
        $inserted = $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', ProgressionTables::SHARED, self::SHARED_COLUMNS), 'share_key'),
            [$shared->key, $shared->streak, $shared->inviter->toString(), $shared->invitee->toString(), Rows::utc($shared->invitedAt), $shared->acceptedAt instanceof DateTimeImmutable ? Rows::utc($shared->acceptedAt) : null, $shared->current, $shared->lastActive],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::INTEGER, ParameterType::INTEGER],
        );

        if (0 === $inserted) {
            Rows::assertFree($this->connection, ProgressionTables::SHARED, Rows::near('share_key'), [$shared->key, $shared->key]);
        }

        return 0 < $inserted;
    }

    #[Override]
    public function acceptShared(string $key, DateTimeImmutable $at): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('UPDATE %s SET accepted_at = ? WHERE %s AND accepted_at IS NULL', ProgressionTables::SHARED, Rows::same('share_key')), [Rows::utc($at), $key, $key], [Types::DATETIME_IMMUTABLE]);
    }

    #[Override]
    public function unshare(string $key): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ProgressionTables::SHARED, Rows::same('share_key')), [$key, $key]);
    }

    #[Override]
    public function shared(string $key): ?SharedStreak
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT %s FROM %s WHERE %s', self::SHARED_COLUMNS, ProgressionTables::SHARED, Rows::same('share_key')), [$key, $key]);

        return false === $row ? null : $this->hydrateShared($row);
    }

    #[Override]
    public function seeShared(string $key, int $current, ?int $lastActive): void
    {
        $this->connection->executeStatement(\sprintf('UPDATE %s SET current_run = ?, last_active = ? WHERE %s', ProgressionTables::SHARED, Rows::same('share_key')), [$current, $lastActive, $key, $key], [ParameterType::INTEGER, ParameterType::INTEGER]);
    }

    #[Override]
    public function aliveShared(string $streak): array
    {
        return array_map(
            $this->hydrateShared(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE streak = ? AND current_run > 0 ORDER BY share_key', self::SHARED_COLUMNS, ProgressionTables::SHARED), [$streak]),
        );
    }

    #[Override]
    public function sharedWith(ResourceReference $member): array
    {
        return array_map(
            $this->hydrateShared(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE (%s) OR (%s) ORDER BY share_key', self::SHARED_COLUMNS, ProgressionTables::SHARED, Rows::same('inviter'), Rows::same('invitee')), [$member->toString(), $member->toString(), $member->toString(), $member->toString()]),
        );
    }

    #[Override]
    public function remind(Reminder $reminder): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($reminder): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ?', ProgressionTables::REMINDERS, Rows::same('member')), [$reminder->member->toString(), $reminder->member->toString(), $reminder->streak]);
            Rows::assertFree($connection, ProgressionTables::REMINDERS, 'member = ? AND streak = ?', [$reminder->member->toString(), $reminder->streak]);
            $connection->executeStatement(
                \sprintf('INSERT INTO %s (streak, member, minutes, last_unit) VALUES (?, ?, ?, ?)', ProgressionTables::REMINDERS),
                [$reminder->streak, $reminder->member->toString(), $reminder->minutes, $reminder->lastUnit],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, ParameterType::INTEGER],
            );
        });
    }

    #[Override]
    public function markReminded(Reminder $read, int $unit): void
    {
        $this->connection->executeStatement(
            \sprintf('UPDATE %s SET last_unit = ? WHERE %s AND streak = ? AND minutes = ?', ProgressionTables::REMINDERS, Rows::same('member')),
            [$unit, $read->member->toString(), $read->member->toString(), $read->streak, $read->minutes],
            [ParameterType::INTEGER, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER],
        );
    }

    #[Override]
    public function stopReminding(string $streak, ResourceReference $member): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ?', ProgressionTables::REMINDERS, Rows::same('member')), [$member->toString(), $member->toString(), $streak]);
    }

    #[Override]
    public function reminder(string $streak, ResourceReference $member): ?Reminder
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT streak, member, minutes, last_unit FROM %s WHERE %s AND streak = ?', ProgressionTables::REMINDERS, Rows::same('member')), [$member->toString(), $member->toString(), $streak]);

        return false === $row ? null : $this->hydrateReminder($row);
    }

    #[Override]
    public function reminders(string $streak): array
    {
        return array_map(
            $this->hydrateReminder(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT streak, member, minutes, last_unit FROM %s WHERE streak = ? ORDER BY member', ProgressionTables::REMINDERS), [$streak]),
        );
    }

    #[Override]
    public function state(string $streak, ResourceReference $member): ?StreakState
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT %s FROM %s WHERE %s AND streak = ?', self::STATE_COLUMNS, ProgressionTables::STATES, Rows::same('member')), [$member->toString(), $member->toString(), $streak]);

        return false === $row ? null : $this->hydrate($row);
    }

    #[Override]
    public function save(StreakState $state): void
    {
        $this->connection->transactional(function (Connection $connection) use ($state): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ?', ProgressionTables::STATES, Rows::same('member')), [$state->member->toString(), $state->member->toString(), $state->streak]);
            $this->assertStateFree($state->streak, $state->member);
            $connection->executeStatement(
                \sprintf('INSERT INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', ProgressionTables::STATES, self::STATE_COLUMNS),
                [$state->streak, $state->member->toString(), $state->current, $state->best, $state->start, $state->lastActive, $state->timezone, $state->dayStart],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::STRING, ParameterType::INTEGER],
            );
        });
    }

    /**
     * Refuses a member whose identifier differs by final spaces only from one that has this streak.
     *
     * @throws IdentifierTaken
     */
    public function assertStateFree(string $streak, ResourceReference $member): void
    {
        Rows::assertFree($this->connection, ProgressionTables::STATES, Rows::near('member').' AND streak = ?', [$member->toString(), $member->toString(), $streak]);
    }

    #[Override]
    public function discard(string $streak, ResourceReference $member): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s AND streak = ?', ProgressionTables::STATES, Rows::same('member')), [$member->toString(), $member->toString(), $streak]);
    }

    #[Override]
    public function alive(string $streak, int $before): array
    {
        return array_map(
            $this->hydrate(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE streak = ? AND current_run > 0 AND last_active < ? ORDER BY member', self::STATE_COLUMNS, ProgressionTables::STATES), [$streak, $before], [ParameterType::STRING, ParameterType::INTEGER]),
        );
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        if (!$since instanceof DateTimeImmutable) {
            return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s', ProgressionTables::GESTURES)));
        }

        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE occurred_at >= ?', ProgressionTables::GESTURES), [Rows::utc($since)], [Types::DATETIME_IMMUTABLE]));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->connection->transactional(static function (Connection $connection) use ($member): int {
            $erased = Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE (%s) OR (%s)', ProgressionTables::SHARED, Rows::same('inviter'), Rows::same('invitee')), [$member->toString(), $member->toString(), $member->toString(), $member->toString()]));

            // The excuses are the site's, few: read in full, rather than searched in a JSON column each platform reads its own way.
            foreach (self::excusesOn($connection) as $excuse) {
                if (!$excuse->names($member)) {
                    continue;
                }

                $without = $excuse->without($member);
                $erased += $without instanceof Excuse
                    ? Rows::integer($connection->executeStatement(\sprintf('UPDATE %s SET members = ? WHERE %s', ProgressionTables::EXCUSES, Rows::same('excuse_key')), [self::members($without), $excuse->key, $excuse->key]))
                    : Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', ProgressionTables::EXCUSES, Rows::same('excuse_key')), [$excuse->key, $excuse->key]));
            }

            foreach ([ProgressionTables::GESTURES, ProgressionTables::FREEZES, ProgressionTables::PAUSES, ProgressionTables::STATES, ProgressionTables::REMINDERS] as $table) {
                $erased += Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', $table, Rows::same('member')), [$member->toString(), $member->toString()]));
            }

            return $erased;
        });
    }

    /**
     * @return list<Excuse>
     */
    private static function excusesOn(Connection $connection): array
    {
        return array_map(
            static fn (array $row): Excuse => new Excuse(
                Rows::text($row['excuse_key']),
                Rows::date($row['from_at']),
                Rows::date($row['until_at']),
                Rows::names($row['streaks']),
                null === $row['members'] ? [] : array_map(ResourceReference::fromString(...), Rows::names($row['members'])),
            ),
            $connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s ORDER BY from_at, excuse_key', self::EXCUSE_COLUMNS, ProgressionTables::EXCUSES)),
        );
    }

    /**
     * The members an excuse names, as a JSON list of references.
     */
    private static function members(Excuse $excuse): string
    {
        return json_encode(array_map(static fn (ResourceReference $member): string => $member->toString(), $excuse->members), \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateShared(array $row): SharedStreak
    {
        return new SharedStreak(
            Rows::text($row['share_key']),
            Rows::text($row['streak']),
            ResourceReference::fromString(Rows::text($row['inviter'])),
            ResourceReference::fromString(Rows::text($row['invitee'])),
            Rows::date($row['invited_at']),
            null === $row['accepted_at'] ? null : Rows::date($row['accepted_at']),
            Rows::integer($row['current_run']),
            null === $row['last_active'] ? null : Rows::integer($row['last_active']),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateReminder(array $row): Reminder
    {
        return new Reminder(
            Rows::text($row['streak']),
            ResourceReference::fromString(Rows::text($row['member'])),
            Rows::integer($row['minutes']),
            null === $row['last_unit'] ? null : Rows::integer($row['last_unit']),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): StreakState
    {
        return new StreakState(
            Rows::text($row['streak']),
            ResourceReference::fromString(Rows::text($row['member'])),
            Rows::integer($row['current_run']),
            Rows::integer($row['best_run']),
            null === $row['run_start'] ? null : Rows::integer($row['run_start']),
            Rows::integer($row['last_active']),
            Rows::text($row['timezone']),
            Rows::integer($row['day_start']),
        );
    }
}
