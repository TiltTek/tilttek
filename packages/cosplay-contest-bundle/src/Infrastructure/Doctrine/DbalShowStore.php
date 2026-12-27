<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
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

    private const string OF_CONTEST = ' WHERE entry IN (SELECT seq FROM '.EntryRecord::TABLE.' WHERE contest = ?%s)';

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

                if ($revision === $this->revision($contest)) {
                    return $show;
                }
            } catch (InvalidCosplayContest) {
                // Two versions mixed, or a row that something else broke: the read under the lock tells which.
            }
        }

        return $this->change($contest, static fn (Show $show): Show => $show);
    }

    #[Override]
    public function create(Show $show): void
    {
        try {
            Atomic::run($this->connection, function () use ($show): void {
                $this->connection->insert(ContestRecord::TABLE, ['id' => $show->contest->id, 'revision' => 1] + $this->contestRow($show), self::CONTEST_TYPES);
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
            $before = $this->locked($contest);
            $after = $work($before);

            if ($after !== $before) {
                $this->write($before, $after);
            }

            return $after;
        });
    }

    #[Override]
    public function delete(string $contest): Show
    {
        return Atomic::run($this->connection, function () use ($contest): Show {
            $show = $this->locked($contest);

            // The rows that name others go first: SQLite ignores the foreign keys unless told otherwise.
            foreach ([ContestantRecord::TABLE, ScoreRecord::TABLE, RecusalRecord::TABLE] as $table) {
                $this->connection->executeStatement('DELETE FROM '.$table.' WHERE entry IN (SELECT seq FROM '.EntryRecord::TABLE.' WHERE contest = ?)', [$contest]);
            }

            foreach ([EntryRecord::TABLE, DivisionRecord::TABLE, JudgeRecord::TABLE, VoteRecord::TABLE] as $table) {
                $this->connection->delete($table, ['contest' => $contest]);
            }

            $this->connection->delete(ContestRecord::TABLE, ['id' => $contest]);

            return $show;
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
        // The driver of PostgreSQL cuts a text at its first null character: it would find somebody else.
        if (str_contains($person, "\0")) {
            return [];
        }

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
        } catch (ForeignKeyConstraintViolationException) {
            throw ContestNotFound::withId($contest);
        }
    }

    #[Override]
    public function votes(string $contest): iterable
    {
        foreach ($this->connection->iterateAssociative('SELECT badge, entry FROM '.VoteRecord::TABLE.' WHERE contest = ?', [$contest]) as $row) {
            yield new Vote(Rows::text($row['badge']), Rows::text($row['entry']));
        }
    }

    /**
     * The contest once every other change of it is done, its row locked until the transaction ends.
     */
    private function locked(string $contest): Show
    {
        $this->connection->executeStatement('UPDATE '.ContestRecord::TABLE.' SET revision = revision + 1 WHERE id = ?', [$this->exact($contest)]);

        return $this->read($contest, $this->lock());
    }

    /**
     * What the reads of a change end with: on MySQL, a transaction that already read something keeps its snapshot, older
     * than the lock.
     */
    private function lock(): string
    {
        return $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform ? ' FOR UPDATE' : '';
    }

    private function revision(string $contest): int
    {
        $revision = $this->connection->fetchOne('SELECT revision FROM '.ContestRecord::TABLE.' WHERE id = ?', [$this->exact($contest)]);

        return false === $revision ? throw ContestNotFound::withId($contest) : Rows::integer($revision);
    }

    /**
     * The driver of PostgreSQL cuts a text at its first null character: it would find another contest.
     */
    private function exact(string $contest): string
    {
        return str_contains($contest, "\0") ? throw ContestNotFound::withId($contest) : $contest;
    }

    private function read(string $contest, string $lock = ''): Show
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM '.ContestRecord::TABLE.' WHERE id = ?'.$lock, [$contest]);

        if (false === $row) {
            throw ContestNotFound::withId($contest);
        }

        $divisions = array_map(static fn (array $division): Division => new Division(Rows::text($division['id']), Rows::text($division['label']), Rows::nullableInteger($division['capacity']), Rows::integer($division['stage_seconds'])), $this->connection->fetchAllAssociative('SELECT id, label, capacity, stage_seconds FROM '.DivisionRecord::TABLE.' WHERE contest = ? ORDER BY position'.$lock, [$contest]));
        $moment = fn (string $column): ?DateTimeImmutable => Rows::nullableMoment($row[$column], $this->connection->getDatabasePlatform());
        $rules = new Contest(Rows::text($row['id']), Rows::text($row['name']), $divisions, $moment('opens_at') ?? throw InvalidCosplayContest::because('A contest opens.'), $moment('closes_at') ?? throw InvalidCosplayContest::because('A contest closes.'), Rows::integer($row['entries_per_person']), Rows::integer($row['changeover_seconds']));
        [$registrations, $registrants, $sequences, $unconfirmed] = $this->registrations($rules, $lock);
        $order = null;

        if (null !== $row['running_order']) {
            $kept = Rows::decoded($row['running_order']);
            $order = RunningOrder::of($registrations, $this->texts($kept['entries'] ?? null), Rows::integer($kept['breakSeconds'] ?? null));
        }

        $judges = [];

        foreach ($this->connection->fetchAllAssociative('SELECT division, person FROM '.JudgeRecord::TABLE.' WHERE contest = ? ORDER BY division, person'.$lock, [$contest]) as $judge) {
            $judges[Rows::text($judge['division'])][] = Rows::text($judge['person']);
        }

        $scores = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, judge, scores, given_at FROM '.ScoreRecord::TABLE.\sprintf(self::OF_CONTEST, $lock).' ORDER BY entry, judge'.$lock, [$contest]) as $score) {
            $scores[$this->known($sequences, $score['entry'])][Rows::text($score['judge'])] = new ScoreSheet($this->grid($score['scores']), Rows::moment($score['given_at'], $this->connection->getDatabasePlatform()));
        }

        $recusals = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, judge FROM '.RecusalRecord::TABLE.\sprintf(self::OF_CONTEST, $lock).' ORDER BY entry, judge'.$lock, [$contest]) as $recusal) {
            $recusals[$this->known($sequences, $recusal['entry'])][] = Rows::text($recusal['judge']);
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
            null === $row['awards'] ? null : $this->awards(Rows::decoded($row['awards'])),
            $unconfirmed,
        );
    }

    /**
     * @return array{Registrations, array<string, string>, array<int, string>, list<string>} the registrations, who registered each entry, the entries by sequence, and those whose guardian's agreement is to confirm
     */
    private function registrations(Contest $contest, string $lock): array
    {
        $people = [];

        foreach ($this->connection->fetchAllAssociative('SELECT entry, person FROM '.ContestantRecord::TABLE.\sprintf(self::OF_CONTEST, $lock).' ORDER BY entry, position'.$lock, [$contest->id]) as $row) {
            $people[Rows::integer($row['entry'])][] = Rows::text($row['person']);
        }

        $entries = [];
        $registrants = [];
        $sequences = [];
        $unconfirmed = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM '.EntryRecord::TABLE.' WHERE contest = ? ORDER BY seq'.$lock, [$contest->id]) as $row) {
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

            if (Rows::boolean($row['guardian_unconfirmed'])) {
                $unconfirmed[] = $id;
            }
        }

        sort($unconfirmed);

        return [Registrations::restore($contest, $entries), $registrants, $sequences, $unconfirmed];
    }

    private function write(Show $before, Show $after): void
    {
        $contest = $after->contest;
        $this->connection->update(ContestRecord::TABLE, $this->contestRow($after), ['id' => $contest->id], self::CONTEST_TYPES);

        if ($this->divisionRows($before->contest) !== $this->divisionRows($contest)) {
            $this->connection->delete(DivisionRecord::TABLE, ['contest' => $contest->id]);
            $this->writeDivisions($contest);
        }

        $sequences = [];

        foreach ($this->connection->fetchAllAssociative('SELECT seq, id FROM '.EntryRecord::TABLE.' WHERE contest = ?'.$this->lock(), [$contest->id]) as $row) {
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

            if ($isKept && $before->registrations->entry($entry->id)->contestants === $entry->contestants && $this->entryRow($before, $entry->id) === $this->entryRow($after, $entry->id)) {
                continue;
            }

            $sequences[$entry->id] = $this->writeEntry($after, $entry, $isKept ? $sequences[$entry->id] : null);
        }

        $this->writeJury($before, $after, $sequences);
    }

    private function writeEntry(Show $show, Entry $entry, ?int $sequence): int
    {
        $values = $this->entryRow($show, $entry->id);
        $types = ['minor' => Types::BOOLEAN, 'guardian_consent' => Types::BOOLEAN, 'guardian_unconfirmed' => Types::BOOLEAN];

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

            if (($before->scores[$entry] ?? []) !== $sheets) {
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
        foreach ($this->divisionRows($contest) as $row) {
            $this->connection->insert(DivisionRecord::TABLE, $row);
        }
    }

    /**
     * @return list<non-empty-array<literal-string, string|int|null>>
     */
    private function divisionRows(Contest $contest): array
    {
        $rows = [];

        foreach ($contest->divisions as $position => $division) {
            $rows[] = ['contest' => $contest->id, 'id' => $division->id, 'position' => $position, 'label' => Rows::kept($division->label), 'capacity' => $division->capacity, 'stage_seconds' => $division->maxStageSeconds];
        }

        return $rows;
    }

    /**
     * @return non-empty-array<literal-string, string|int|bool|null>
     */
    private function entryRow(Show $show, string $id): array
    {
        $entry = $show->registrations->entry($id);

        return [
            'contest' => $show->contest->id,
            'division' => $entry->division,
            'registered_by' => $show->registrants[$id],
            'persona' => Rows::kept($entry->character),
            'work' => Rows::kept($entry->source),
            'stage_seconds' => $entry->stageSeconds,
            'music' => null === $entry->music ? null : Rows::kept($entry->music),
            'photos' => $entry->photos->value,
            'minor' => $entry->minor,
            'guardian_consent' => $entry->guardianConsent,
            'guardian_unconfirmed' => $show->isUnconfirmed($id),
            'status' => $show->registrations->statusOf($id)->value,
        ];
    }

    /**
     * @return non-empty-array<literal-string, mixed>
     */
    private function contestRow(Show $show): array
    {
        return [
            'name' => Rows::kept($show->contest->name),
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
            'seed' => null === $show->seed ? null : Rows::kept($show->seed),
            'running_order' => $show->order instanceof RunningOrder ? Rows::json(['entries' => $show->order->ids(), 'breakSeconds' => $show->order->breakSeconds]) : null,
            'order_published' => $show->orderPublished,
            'awards' => null === $show->awards ? null : Rows::json(array_map(static fn (Award $award): array => ['kind' => $award->kind->value, 'division' => $award->division, 'entries' => $award->entries, 'score' => $award->score], $show->awards)),
        ];
    }

    /**
     * @param array<mixed> $rows
     *
     * @return list<Award>
     */
    private function awards(array $rows): array
    {
        $awards = [];

        foreach ($rows as $row) {
            $kind = \is_array($row) ? AwardKind::tryFrom(Rows::text($row['kind'] ?? null)) : null;
            $entries = \is_array($row) ? $this->texts($row['entries'] ?? null) : [];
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
    private function known(array $sequences, mixed $sequence): string
    {
        return $sequences[Rows::integer($sequence)] ?? throw InvalidCosplayContest::because('A row of the jury names an entry of the contest.');
    }

    /**
     * @return array<string, int>
     */
    private function grid(mixed $json): array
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
    private function texts(mixed $values): array
    {
        return \is_array($values) ? array_map(Rows::text(...), array_values($values)) : throw InvalidCosplayContest::because('A row of the contests holds a list of entries.');
    }
}
