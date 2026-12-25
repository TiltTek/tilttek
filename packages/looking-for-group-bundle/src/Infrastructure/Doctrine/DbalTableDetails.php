<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Exception;
use Override;
use Phil\Listings\ListingId;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\TableSafety\SafetyTool;

/**
 * The details of each post, in `<prefix>details` of {@see LookingForGroupTables}, one row per listing. A weekly slot
 * is kept as `[day, "HH:MM", "HH:MM"]`, as {@see WeeklySlot::on()} takes it. The role of the application needs
 * `SELECT`, `INSERT`, `UPDATE` and `DELETE` on the table.
 */
final readonly class DbalTableDetails implements TableDetailsStore
{
    private const string COLUMNS = 'listing, kind, systems, languages, seats, beginners, safety_tools, time_zone, slots, format, template';

    /** @var non-empty-literal-string */
    private string $table;

    public function __construct(
        private Connection $connection,
        string $prefix = LookingForGroupTables::DEFAULT_PREFIX,
    ) {
        $this->table = LookingForGroupTables::details($prefix);
    }

    #[Override]
    public function save(ListingId $listing, TableDetails $details): void
    {
        $availability = $details->availability;

        StoredRows::upsert($this->connection, $this->table, ['listing' => $listing->value], [
            'kind' => $details->kind->value,
            'systems' => StoredRows::json($details->systems),
            'languages' => StoredRows::json($details->languages),
            'seats' => $details->seats->count,
            'beginners' => $details->forBeginners,
            // A backed enum encodes as its value.
            'safety_tools' => StoredRows::json($details->safetyTools),
            'time_zone' => $availability?->timeZone->getName(),
            'slots' => $availability instanceof Availability ? StoredRows::json(array_map($this->slotRow(...), $availability->slots)) : null,
            'format' => $details->format?->value,
            'template' => $details->template,
        ], ['beginners' => Types::BOOLEAN]);
    }

    #[Override]
    public function get(ListingId $listing): ?TableDetails
    {
        $row = $this->connection->fetchAssociative('SELECT '.self::COLUMNS.' FROM '.$this->table.' WHERE listing = ?', [$listing->value]);

        return false === $row ? null : $this->detailsOf($row);
    }

    #[Override]
    public function getMany(array $listings): array
    {
        if ([] === $listings) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT '.self::COLUMNS.' FROM '.$this->table.' WHERE listing IN (?)',
            [array_map(static fn (ListingId $listing): string => $listing->value, $listings)],
            [ArrayParameterType::STRING],
        );
        $found = [];

        foreach ($rows as $row) {
            $found[StoredRows::text($row, 'listing', $this->table)] = $this->detailsOf($row);
        }

        return $found;
    }

    #[Override]
    public function delete(ListingId $listing): void
    {
        $this->connection->delete($this->table, ['listing' => $listing->value]);
    }

    /**
     * @return array{int, string, string}
     */
    private function slotRow(WeeklySlot $slot): array
    {
        return [$slot->day, $this->time($slot->startMinute), $this->time($slot->endMinute)];
    }

    private function time(int $minute): string
    {
        return \sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function detailsOf(array $row): TableDetails
    {
        $t = $this->table;
        $kind = PostKind::tryFrom(StoredRows::text($row, 'kind', $t)) ?? throw StoredRowUnreadable::column($t, 'kind');
        $format = StoredRows::textOrNull($row, 'format', $t);
        $tools = array_map(
            static fn (string $tool): SafetyTool => SafetyTool::tryFrom($tool) ?? throw StoredRowUnreadable::column($t, 'safety_tools'),
            StoredRows::strings($row, 'safety_tools', $t),
        );

        try {
            return new TableDetails(
                $kind,
                StoredRows::strings($row, 'systems', $t),
                StoredRows::strings($row, 'languages', $t),
                Seats::of(StoredRows::integer($row, 'seats', $t)),
                StoredRows::boolean($row, 'beginners', $t),
                $tools,
                $this->availabilityOf($row),
                null === $format ? null : GameFormat::tryFrom($format) ?? throw StoredRowUnreadable::column($t, 'format'),
                StoredRows::textOrNull($row, 'template', $t),
            );
        } catch (InvalidPost $invalidPost) {
            throw StoredRowUnreadable::row($t, $invalidPost);
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @throws InvalidPost
     */
    private function availabilityOf(array $row): ?Availability
    {
        $t = $this->table;
        $zone = StoredRows::textOrNull($row, 'time_zone', $t);

        if (null === $zone) {
            return null;
        }

        try {
            $timeZone = new DateTimeZone($zone);
        } catch (Exception $exception) {
            throw StoredRowUnreadable::column($t, 'time_zone', $exception);
        }

        $slots = [];

        foreach (StoredRows::list($row, 'slots', $t) as $slot) {
            if (!\is_array($slot) || !\is_int($slot[0] ?? null) || !\is_string($slot[1] ?? null) || !\is_string($slot[2] ?? null) || 3 !== \count($slot)) {
                throw StoredRowUnreadable::column($t, 'slots');
            }

            $slots[] = WeeklySlot::on($slot[0], $slot[1], $slot[2]);
        }

        return Availability::in($timeZone, $slots);
    }
}
