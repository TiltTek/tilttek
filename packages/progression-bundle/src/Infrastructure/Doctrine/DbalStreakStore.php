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

/**
 * The streaks in seven tables, through a DBAL connection: the gestures, one row per streak and activity; the frozen
 * and the paused units; the state of each member's streak, written over in a transaction; the excuses and the shared
 * streaks, by key; and the reminders, one per member and streak.
 */
final readonly class DbalStreakStore implements StreakStore
{
    private const string GESTURE_COLUMNS = 'streak, member, activity, unit, occurred_at';

    private const string STATE_COLUMNS = 'streak, member, current_run, best_run, run_start, last_active, timezone, day_start';

    private const string SHARED_COLUMNS = 'share_key, streak, inviter, invitee, invited_at, accepted_at';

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
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT DISTINCT unit FROM %s WHERE member = ? AND streak = ? ORDER BY unit', ProgressionTables::GESTURES), [$member->toString(), $streak]));
    }

    #[Override]
    public function freeze(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (streak, member, unit) VALUES (?, ?, ?)', ProgressionTables::FREEZES), 'member, streak, unit'),
            [$streak, $member->toString(), $unit],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER],
        );
    }

    #[Override]
    public function thaw(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ? AND unit = ?', ProgressionTables::FREEZES), [$member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
    }

    #[Override]
    public function frozen(string $streak, ResourceReference $member): array
    {
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT unit FROM %s WHERE member = ? AND streak = ? ORDER BY unit', ProgressionTables::FREEZES), [$member->toString(), $streak]));
    }

    #[Override]
    public function pause(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (streak, member, unit) VALUES (?, ?, ?)', ProgressionTables::PAUSES), 'member, streak, unit'),
            [$streak, $member->toString(), $unit],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER],
        );
    }

    #[Override]
    public function unpause(string $streak, ResourceReference $member, int $unit): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ? AND unit = ?', ProgressionTables::PAUSES), [$member->toString(), $streak, $unit], [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER]);
    }

    #[Override]
    public function paused(string $streak, ResourceReference $member): array
    {
        return array_map(static fn (array $row): int => Rows::integer($row['unit']), $this->connection->fetchAllAssociative(\sprintf('SELECT unit FROM %s WHERE member = ? AND streak = ? ORDER BY unit', ProgressionTables::PAUSES), [$member->toString(), $streak]));
    }

    #[Override]
    public function excuse(Excuse $excuse): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (excuse_key, from_at, until_at, streaks) VALUES (?, ?, ?, ?)', ProgressionTables::EXCUSES), 'excuse_key'),
            [$excuse->key, Rows::utc($excuse->from), Rows::utc($excuse->until), json_encode($excuse->streaks, \JSON_THROW_ON_ERROR)],
            [ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE, ParameterType::STRING],
        );
    }

    #[Override]
    public function lift(string $key): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE excuse_key = ?', ProgressionTables::EXCUSES), [$key]);
    }

    #[Override]
    public function excuses(): array
    {
        return array_map(
            static fn (array $row): Excuse => new Excuse(Rows::text($row['excuse_key']), Rows::date($row['from_at']), Rows::date($row['until_at']), Rows::names($row['streaks'])),
            $this->connection->fetchAllAssociative(\sprintf('SELECT excuse_key, from_at, until_at, streaks FROM %s ORDER BY from_at, excuse_key', ProgressionTables::EXCUSES)),
        );
    }

    #[Override]
    public function share(SharedStreak $shared): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?)', ProgressionTables::SHARED, self::SHARED_COLUMNS), 'share_key'),
            [$shared->key, $shared->streak, $shared->inviter->toString(), $shared->invitee->toString(), Rows::utc($shared->invitedAt), $shared->acceptedAt instanceof DateTimeImmutable ? Rows::utc($shared->acceptedAt) : null],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE],
        );
    }

    #[Override]
    public function acceptShared(string $key, DateTimeImmutable $at): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('UPDATE %s SET accepted_at = ? WHERE share_key = ? AND accepted_at IS NULL', ProgressionTables::SHARED), [Rows::utc($at), $key], [Types::DATETIME_IMMUTABLE, ParameterType::STRING]);
    }

    #[Override]
    public function unshare(string $key): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE share_key = ?', ProgressionTables::SHARED), [$key]);
    }

    #[Override]
    public function shared(string $key): ?SharedStreak
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT %s FROM %s WHERE share_key = ?', self::SHARED_COLUMNS, ProgressionTables::SHARED), [$key]);

        return false === $row ? null : $this->hydrateShared($row);
    }

    #[Override]
    public function sharedWith(ResourceReference $member): array
    {
        return array_map(
            $this->hydrateShared(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE inviter = ? OR invitee = ? ORDER BY share_key', self::SHARED_COLUMNS, ProgressionTables::SHARED), [$member->toString(), $member->toString()]),
        );
    }

    #[Override]
    public function remind(Reminder $reminder): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($reminder): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ?', ProgressionTables::REMINDERS), [$reminder->member->toString(), $reminder->streak]);
            $connection->executeStatement(
                \sprintf('INSERT INTO %s (streak, member, minutes, last_unit) VALUES (?, ?, ?, ?)', ProgressionTables::REMINDERS),
                [$reminder->streak, $reminder->member->toString(), $reminder->minutes, $reminder->lastUnit],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, ParameterType::INTEGER],
            );
        });
    }

    #[Override]
    public function stopReminding(string $streak, ResourceReference $member): bool
    {
        return 0 < $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ?', ProgressionTables::REMINDERS), [$member->toString(), $streak]);
    }

    #[Override]
    public function reminder(string $streak, ResourceReference $member): ?Reminder
    {
        $row = $this->connection->fetchAssociative(\sprintf('SELECT streak, member, minutes, last_unit FROM %s WHERE member = ? AND streak = ?', ProgressionTables::REMINDERS), [$member->toString(), $streak]);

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
        $row = $this->connection->fetchAssociative(\sprintf('SELECT %s FROM %s WHERE member = ? AND streak = ?', self::STATE_COLUMNS, ProgressionTables::STATES), [$member->toString(), $streak]);

        return false === $row ? null : $this->hydrate($row);
    }

    #[Override]
    public function save(StreakState $state): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($state): void {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ?', ProgressionTables::STATES), [$state->member->toString(), $state->streak]);
            $connection->executeStatement(
                \sprintf('INSERT INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', ProgressionTables::STATES, self::STATE_COLUMNS),
                [$state->streak, $state->member->toString(), $state->current, $state->best, $state->start, $state->lastActive, $state->timezone, $state->dayStart],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::STRING, ParameterType::INTEGER],
            );
        });
    }

    #[Override]
    public function discard(string $streak, ResourceReference $member): void
    {
        $this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ? AND streak = ?', ProgressionTables::STATES), [$member->toString(), $streak]);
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
            $erased = Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE inviter = ? OR invitee = ?', ProgressionTables::SHARED), [$member->toString(), $member->toString()]));

            foreach ([ProgressionTables::GESTURES, ProgressionTables::FREEZES, ProgressionTables::PAUSES, ProgressionTables::STATES, ProgressionTables::REMINDERS] as $table) {
                $erased += Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE member = ?', $table), [$member->toString()]));
            }

            return $erased;
        });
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
