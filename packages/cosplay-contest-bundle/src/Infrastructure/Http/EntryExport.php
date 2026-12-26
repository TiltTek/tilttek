<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContestBundle\Application\Show;

/**
 * The entries of a contest as a CSV file, in the order they registered, for the organisers.
 */
final readonly class EntryExport
{
    private const array COLUMNS = ['id', 'division', 'status', 'character', 'work', 'contestants', 'stage_seconds', 'music', 'photos_shown', 'photos_published', 'position'];

    public function __construct(
        private People $people,
    ) {
    }

    public function csv(Show $show): string
    {
        $names = $this->people->of($show);
        $labels = array_column(array_map(static fn (Division $division): array => [$division->id, $division->label], $show->contest->divisions), 1, 0);
        $positions = array_flip($show->order?->ids() ?? []);
        $lines = [implode(',', self::COLUMNS)];

        foreach ($show->registrations->all() as $entry) {
            $lines[] = implode(',', array_map(self::cell(...), $this->row($show, $entry, $names, $labels, isset($positions[$entry->id]) ? $positions[$entry->id] + 1 : null)));
        }

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @param array<string, string> $names
     * @param array<string, string> $labels
     *
     * @return list<string|int|null>
     */
    private function row(Show $show, Entry $entry, array $names, array $labels, ?int $position): array
    {
        return [
            $entry->id,
            $labels[$entry->division],
            $show->registrations->statusOf($entry->id)->value,
            $entry->character,
            $entry->source,
            implode('; ', array_map(static fn (string $person): string => $names[$person], $entry->contestants)),
            $entry->stageSeconds,
            null === $entry->music ? 0 : 1,
            $entry->photosShown() ? 1 : 0,
            $entry->photosPublished() ? 1 : 0,
            $position,
        ];
    }

    private static function cell(string|int|null $value): string
    {
        if (!\is_string($value)) {
            return (string) $value;
        }

        // A spreadsheet runs a text that starts so as a formula.
        if (1 === preg_match('/^\s*[=+\-@\t\r]/', $value)) {
            $value = "'".$value;
        }

        return '"'.str_replace('"', '""', $value).'"';
    }
}
