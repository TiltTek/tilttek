<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\AwardKind;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContest\Vote;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\ScoreSheet;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Domain\Model\ContestantRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ContestRecord;
use Tilttek\CosplayContestBundle\Domain\Model\DivisionRecord;
use Tilttek\CosplayContestBundle\Domain\Model\EntryRecord;
use Tilttek\CosplayContestBundle\Domain\Model\JudgeRecord;
use Tilttek\CosplayContestBundle\Domain\Model\RecusalRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ScoreRecord;
use Tilttek\CosplayContestBundle\Domain\Model\VoteRecord;

/**
 * The contests, through a DBAL connection.
 *
 * A change starts by writing the revision of the contest, which locks its row on every platform: the entries sent at the
 * same second wait for one another, and each is given the last place left by the one before. It then reads the contest,
 * and writes the entries that differ only. The votes take no lock: their key refuses a second one. The store keeps
 * nothing between two calls.
 */
final readonly class DbalShowStore implements ShowStore
{
    /** How many times a contest is read without its lock. */
    private const int READS = 3;

    private const string OF_CONTEST = ' WHERE entry IN (SELECT seq FROM '.EntryRecord::TABLE.' WHERE contest = ?)';

    private const array CONTEST_TYPES = [
        'opens_at' => Types::DATETIME_IMMUTABLE,
        'closes_at' => Types::DATETIME_IMMUTABLE,
        'published' => Types::BOOLEAN,
        'best_in_show' => Types::BOOLEAN,
        'show_at' => Types::DATETIME_IMMUTABLE,
        'judging_opens_at' => Types::DATETIME_IMMUTABLE,
        'judging_closes_at' => Types::DATETIME_IMMUTABLE,
        'vote_opens_at' => Types::DATETIME_IMMUTABLE,
        'vote_closes_at' => Types::DATETIME_IMMUTABLE,
        'order_published' => Types::BOOLEAN,
    ];

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function get(string $contest): Show
    {
        // A read is several statements: one that a change crossed is done again, the last time under the lock.
        for ($attempt = 0; $attempt < self::READS; ++$attempt) {
            $revision = $this->revision($contest);

            try {
                $show = $this->read($contest);
            } catch (InvalidCosplayContest $invalid) {
                if ($revision === $this->revision($contest)) {
                    throw $invalid;
                }

                continue;
            }

            if ($revision === $this->revision($contest)) {
                return $show;
            }
        }

        return $this->change($contest, static fn (Show $show): Show => $show);
    }

    #[Override]
    public function create(Show $show): void
    {
        try {
            Atomic::run($this->connection, function () use ($show): void {
                $this->connection->insert(ContestRecord::TABLE, ['id' => $show->contest->id, 'revision' => 1] + self::contestRow($show), self::CONTEST_TYPES);
                $this->writeDivisions($show->contest);
            });
        } catch (UniqueConstraintViolationException) {
            throw ContestRefused::taken($show->contest->id);
        }
    }

    #[Override]
    public function change(string $contest, callable $work): Show
    {
        return Atomic::run($this->connection, function () use ($contest, $work): Show {
            if (1 !== (int) $this->connection->executeStatement('UPDATE '.ContestRecord::TABLE.' SET revision = revision + 1 WHERE id = ?', [$contest])) {
                throw ContestNotFound::withId($contest);
            }

            $before = $this->read($contest);
            $after = $work($before);

            if ($after !== $before) {
                $this->write($before, $after);
            }

            return $after;
        });
    }

    #[Override]
    public function delete(string $contest): void
    {
        Atomic::run($this->connection, function () use ($contest): void {
            // The rows that name others go first: SQLite ignores the foreign keys unless told otherwise.
            foreach ([ContestantRecord::TABLE, ScoreRecord::TABLE, RecusalRecord::TABLE] as $table) {
                $this->connection->executeStatement('DELETE FROM '.$table.self::OF_CONTEST, [$contest]);
            }

            foreach ([EntryRecord::TABLE, DivisionRecord::TABLE, JudgeRecord::TABLE, VoteRecord::TABLE] as $table) {
                $this->connection->delete($table, ['contest' => $contest]);
            }

            if (1 !== (int) $this->connection->delete(ContestRecord::TABLE, ['id' => $contest])) {
                throw ContestNotFound::withId($contest);
            }
        });
    }

    #[Override]
    public function names(bool $published, int $offset, int $limit): array
    {
        $builder = $this->connection->createQueryBuilder()
            ->select('id', 'name')
            ->from(ContestRecord::TABLE)
            ->where('published = :published')
            ->setParameter('published', $published, Types::BOOLEAN)
            ->orderBy('opens_at', 'DESC')
            ->addOrderBy('id')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $names = [];

        foreach ($builder->executeQuery()->fetchAllAssociative() as $row) {
            $names[Rows::text($row['id'])] = Rows::text($row['name']);
        }

        return $names;
    }

    #[Override]
    public function count(bool $published): int
    {
        return Rows::integer($this->connection->fetchOne('SELECT COUNT(*) FROM '.ContestRecord::TABLE.' WHERE published = ?', [$published], [Types::BOOLEAN]));
    }

    #[Override]
    public function of(string $person): array
    {
        return array_map(Rows::text(...), $this->connection->fetchFirstColumn(
            'SELECT contest FROM '.EntryRecord::TABLE.' WHERE registered_by = ?'
            .' UNION SELECT e.contest FROM '.EntryRecord::TABLE.' e INNER JOIN '.ContestantRecord::TABLE.' c ON c.entry = e.seq WHERE c.person = ?'
            .' UNION SELECT contest FROM '.JudgeRecord::TABLE.' WHERE person = ?'
            .' UNION SELECT e.contest FROM '.EntryRecord::TABLE.' e INNER JOIN '.ScoreRecord::TABLE.' s ON s.entry = e.seq WHERE s.judge = ?'
            .' UNION SELECT e.contest FROM '.EntryRecord::TABLE.' e INNER JOIN '.RecusalRecord::TABLE.' r ON r.entry = e.seq WHERE r.judge = ?',
            [$person, $person, $person, $person, $person],
        ));
    }

    #[Override]
    public function vote(string $contest, Vote $vote): void
    {
        try {
            // Its own savepoint, so that a second vote leaves the transaction of the application usable on PostgreSQL.
            Atomic::run($this->connection, fn (): int|string => $this->connection->insert(VoteRecord::TABLE, ['contest' => $contest, 'badge' => $vote->badge, 'entry' => $vote->entry]));
        } catch (UniqueConstraintViolationException) {
            throw ContestRefused::voted();
        }
    }

    #[Override]
    public function votes(string $contest): iterable
    {
        foreach ($this->connection->iterateAssociative('SELECT badge, entry FROM '.VoteRecord::TABLE.' WHERE contest = ?', [$contest]) as $row) {
            yield new Vote(Rows::text($row['badge']), Rows::text($row['entry']));
        }
    }

    private function revision(string $contest): int
    {
        $revision = $this->connection->fetchOne('SELECT revision FROM '.ContestRecord::TABLE.' WHERE id = ?', [$contest]);

        return false === $revision ? throw ContestNotFound::withId($contest) : Rows::integer($revision);
    }

    private function read(string $contest): Show
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM '.ContestRecord::TABLE.' WHERE id = ?', [$contest]);

        if (false === $row) {
            throw ContestNotFound::withId($contest);
        }

        $divisions = array_map(static fn (array $division): Division => new Division(Rows::text($division['id']), Rows::text($division['label']), Rows::nullableInteger($division['capacity']), Rows::integer($division['stage_seconds'])), $this->connection->fetchAllAssociative('SELECT id, label, capacity, stage_seconds FROM '.DivisionRecord::TABLE.' WHERE contest = ? ORDER BY position', [$contest]));
        $moment = fn (string $column): ?DateTimeImmutable => Rows::nullableMoment($row[$column], $this->connection->getDatabasePlatform());
        $rules = new Contest(Rows::text($row['id']), Rows::text($row['name']), $divisions, $moment('opens_at') ?? throw InvalidCosplayContest::because('A contest opens.'), $moment('closes_at') ?? throw InvalidCosplayContest::because('A contest closes.'), Rows::integer($row['entries_per_person']), Rows::integer($row['changeover_seconds']));
        [$registrations, $registrants, $sequences] = $this->registrations($rules);
        $order = null;

        if (null !== $row['running_order']) {
            $kept = Rows::decoded($row['running_order']);
            $order = RunningOrder::of($registrations, self::texts($kept['entries'] ?? null), Rows::integer($kept['breakSeconds'] ?? null));
        }

        $judges = [];

        foreach ($this->connection->fetchAllAssociative('SELECT division, person FROM '.JudgeRecord::TABLE.' WHERE contest = ? ORDER BY division, person', [$contest]) as $judge) {
            $judges[Rows::text($judge['division'])][] = Rows::text($judge['person']);
        }

        $scores = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, judge, scores, given_at FROM '.ScoreRecord::TABLE.self::OF_CONTEST.' ORDER BY entry, judge', [$contest]) as $score) {
            $scores[self::known($sequences, $score['entry'])][Rows::text($score['judge'])] = new ScoreSheet(self::grid($score['scores']), Rows::moment($score['given_at'], $this->connection->getDatabasePlatform()));
        }

        $recusals = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, judge FROM '.RecusalRecord::TABLE.self::OF_CONTEST.' ORDER BY entry, judge', [$contest]) as $recusal) {
            $recusals[self::known($sequences, $recusal['entry'])][] = Rows::text($recusal['judge']);
        }

        return new Show(
            $registrations,
            new Timetable($moment('show_at'), $moment('judging_opens_at'), $moment('judging_closes_at'), $moment('vote_opens_at'), $moment('vote_closes_at')),
            Rows::boolean($row['published']),
            Rows::boolean($row['best_in_show']),
            $registrants,
            $judges,
            $scores,
            $recusals,
            Rows::nullableText($row['seed']),
            $order,
            Rows::boolean($row['order_published']),
            null === $row['awards'] ? null : self::awards(Rows::decoded($row['awards'])),
        );
    }

    /**
     * @return array{Registrations, array<string, string>, array<int, string>} the registrations, who registered each entry, and the entries by sequence
     */
    private function registrations(Contest $contest): array
    {
        $people = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, person FROM '.ContestantRecord::TABLE.self::OF_CONTEST.' ORDER BY entry, position', [$contest->id]) as $row) {
            $people[Rows::integer($row['entry'])][] = Rows::text($row['person']);
        }

        $entries = [];
        $registrants = [];
        $sequences = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM '.EntryRecord::TABLE.' WHERE contest = ? ORDER BY seq', [$contest->id]) as $row) {
            $sequence = Rows::integer($row['seq']);
            $id = Rows::text($row['id']);
            $entries[] = [
                Entry::restore(
                    $id,
                    Rows::text($row['division']),
                    $people[$sequence] ?? [],
                    Rows::text($row['persona']),
                    Rows::text($row['work']),
                    Rows::integer($row['stage_seconds']),
                    Rows::nullableText($row['music']),
                    PhotoConsent::tryFrom(Rows::text($row['photos'])) ?? throw InvalidCosplayContest::because('A row of the entries holds an unknown consent.'),
                    Rows::boolean($row['minor']),
                    Rows::boolean($row['guardian_consent']),
                ),
                Status::tryFrom(Rows::text($row['status'])) ?? throw InvalidCosplayContest::because('A row of the entries holds an unknown status.'),
            ];
            $registrants[$id] = Rows::text($row['registered_by']);
            $sequences[$sequence] = $id;
        }

        return [Registrations::restore($contest, $entries), $registrants, $sequences];
    }

    private function write(Show $before, Show $after): void
    {
        $contest = $after->contest;
        $this->connection->update(ContestRecord::TABLE, self::contestRow($after), ['id' => $contest->id], self::CONTEST_TYPES);

        if (self::divisionRows($before->contest) !== self::divisionRows($contest)) {
            $this->connection->delete(DivisionRecord::TABLE, ['contest' => $contest->id]);
            $this->writeDivisions($contest);
        }

        $sequences = [];

        foreach ($this->connection->fetchAllAssociative('SELECT seq, id FROM '.EntryRecord::TABLE.' WHERE contest = ?', [$contest->id]) as $row) {
            $sequences[Rows::text($row['id'])] = Rows::integer($row['seq']);
        }

        foreach ($before->registrations->all() as $entry) {
            if (!$after->registrations->has($entry->id)) {
                $this->deleteEntry($sequences[$entry->id]);
                unset($sequences[$entry->id]);
            }
        }

        foreach ($after->registrations->all() as $entry) {
            $isKept = $before->registrations->has($entry->id);

            if ($isKept && $before->registrations->entry($entry->id)->contestants === $entry->contestants && self::entryRow($before, $entry->id) === self::entryRow($after, $entry->id)) {
                continue;
            }

            $sequences[$entry->id] = $this->writeEntry($after, $entry, $isKept ? $sequences[$entry->id] : null);
        }

        $this->writeJury($before, $after, $sequences);
    }

    private function writeEntry(Show $show, Entry $entry, ?int $sequence): int
    {
        $values = self::entryRow($show, $entry->id);
        $types = ['minor' => Types::BOOLEAN, 'guardian_consent' => Types::BOOLEAN];

        if (null === $sequence) {
            $this->connection->insert(EntryRecord::TABLE, ['id' => $entry->id] + $values, $types);
            $sequence = Rows::integer($this->connection->fetchOne('SELECT seq FROM '.EntryRecord::TABLE.' WHERE contest = ? AND id = ?', [$show->contest->id, $entry->id]));
        } else {
            $this->connection->update(EntryRecord::TABLE, $values, ['seq' => $sequence], $types);
            $this->connection->delete(ContestantRecord::TABLE, ['entry' => $sequence]);
        }

        foreach ($entry->contestants as $position => $person) {
            $this->connection->insert(ContestantRecord::TABLE, ['entry' => $sequence, 'person' => $person, 'position' => $position]);
        }

        return $sequence;
    }

    private function deleteEntry(int $sequence): void
    {
        foreach ([ContestantRecord::TABLE, ScoreRecord::TABLE, RecusalRecord::TABLE] as $table) {
            $this->connection->delete($table, ['entry' => $sequence]);
        }

        $this->connection->delete(EntryRecord::TABLE, ['seq' => $sequence]);
    }

    /**
     * @param array<string, int> $sequences by entry
     */
    private function writeJury(Show $before, Show $after, array $sequences): void
    {
        $contest = $after->contest->id;

        if ($before->judges !== $after->judges) {
            $this->connection->delete(JudgeRecord::TABLE, ['contest' => $contest]);

            foreach ($after->judges as $division => $judges) {
                foreach ($judges as $judge) {
                    $this->connection->insert(JudgeRecord::TABLE, ['contest' => $contest, 'division' => (string) $division, 'person' => $judge]);
                }
            }
        }

        foreach ($sequences as $entry => $sequence) {
            $sheets = $after->scores[$entry] ?? [];

            if (self::scoreRows($before->scores[$entry] ?? []) !== self::scoreRows($sheets)) {
                $this->connection->delete(ScoreRecord::TABLE, ['entry' => $sequence]);

                foreach ($sheets as $judge => $sheet) {
                    $this->connection->insert(ScoreRecord::TABLE, ['entry' => $sequence, 'judge' => (string) $judge, 'scores' => Rows::json($sheet->scores), 'given_at' => Rows::utc($sheet->givenAt)], ['given_at' => Types::DATETIME_IMMUTABLE]);
                }
            }

            $judges = $after->recusals[$entry] ?? [];

            if (($before->recusals[$entry] ?? []) !== $judges) {
                $this->connection->delete(RecusalRecord::TABLE, ['entry' => $sequence]);

                foreach ($judges as $judge) {
                    $this->connection->insert(RecusalRecord::TABLE, ['entry' => $sequence, 'judge' => $judge]);
                }
            }
        }
    }

    private function writeDivisions(Contest $contest): void
    {
        foreach (self::divisionRows($contest) as $row) {
            $this->connection->insert(DivisionRecord::TABLE, $row);
        }
    }

    /**
     * @return list<non-empty-array<literal-string, string|int|null>>
     */
    private static function divisionRows(Contest $contest): array
    {
        $rows = [];

        foreach ($contest->divisions as $position => $division) {
            $rows[] = ['contest' => $contest->id, 'id' => $division->id, 'position' => $position, 'label' => $division->label, 'capacity' => $division->capacity, 'stage_seconds' => $division->maxStageSeconds];
        }

        return $rows;
    }

    /**
     * @return non-empty-array<literal-string, string|int|bool|null>
     */
    private static function entryRow(Show $show, string $id): array
    {
        $entry = $show->registrations->entry($id);

        return [
            'contest' => $show->contest->id,
            'division' => $entry->division,
            'registered_by' => $show->registrants[$id],
            'persona' => $entry->character,
            'work' => $entry->source,
            'stage_seconds' => $entry->stageSeconds,
            'music' => $entry->music,
            'photos' => $entry->photos->value,
            'minor' => $entry->minor,
            'guardian_consent' => $entry->guardianConsent,
            'status' => $show->registrations->statusOf($id)->value,
        ];
    }

    /**
     * @param array<array-key, ScoreSheet> $sheets
     *
     * @return array<array-key, array{array<string, int>, int}>
     */
    private static function scoreRows(array $sheets): array
    {
        return array_map(static fn (ScoreSheet $sheet): array => [$sheet->scores, $sheet->givenAt->getTimestamp()], $sheets);
    }

    /**
     * @return non-empty-array<literal-string, mixed>
     */
    private static function contestRow(Show $show): array
    {
        return [
            'name' => $show->contest->name,
            'opens_at' => $show->contest->opens,
            'closes_at' => $show->contest->closes,
            'entries_per_person' => $show->contest->entriesPerPerson,
            'changeover_seconds' => $show->contest->changeoverSeconds,
            'published' => $show->published,
            'best_in_show' => $show->bestInShow,
            'show_at' => Rows::utc($show->timetable->showAt),
            'judging_opens_at' => Rows::utc($show->timetable->judgingOpens),
            'judging_closes_at' => Rows::utc($show->timetable->judgingCloses),
            'vote_opens_at' => Rows::utc($show->timetable->voteOpens),
            'vote_closes_at' => Rows::utc($show->timetable->voteCloses),
            'seed' => $show->seed,
            'running_order' => null === $show->order ? null : Rows::json(['entries' => $show->order->ids(), 'breakSeconds' => $show->order->breakSeconds]),
            'order_published' => $show->orderPublished,
            'awards' => null === $show->awards ? null : Rows::json(array_map(static fn (Award $award): array => ['kind' => $award->kind->value, 'division' => $award->division, 'entries' => $award->entries, 'score' => $award->score], $show->awards)),
        ];
    }

    /**
     * @param array<mixed> $rows
     *
     * @return list<Award>
     */
    private static function awards(array $rows): array
    {
        $awards = [];

        foreach ($rows as $row) {
            $kind = \is_array($row) ? AwardKind::tryFrom(Rows::text($row['kind'] ?? null)) : null;
            $entries = \is_array($row) ? self::texts($row['entries'] ?? null) : [];
            $score = \is_array($row) ? $row['score'] ?? null : null;

            if (!\is_array($row) || null === $kind || [] === $entries || (!\is_int($score) && !\is_float($score))) {
                throw InvalidCosplayContest::because('A row of the contests holds awards of another shape.');
            }

            $awards[] = new Award($kind, Rows::nullableText($row['division'] ?? null), $entries, $score);
        }

        return $awards;
    }

    /**
     * @param array<int, string> $sequences
     */
    private static function known(array $sequences, mixed $sequence): string
    {
        return $sequences[Rows::integer($sequence)] ?? throw InvalidCosplayContest::because('A row of the jury names an entry of the contest.');
    }

    /**
     * @return array<string, int>
     */
    private static function grid(mixed $json): array
    {
        $scores = [];

        foreach (Rows::decoded($json) as $criterion => $value) {
            $scores[(string) $criterion] = Rows::integer($value);
        }

        return $scores;
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $values): array
    {
        return \is_array($values) ? array_map(Rows::text(...), array_values($values)) : throw InvalidCosplayContest::because('A row of the contests holds a list of entries.');
    }
}
