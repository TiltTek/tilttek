<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\FantasyCalendar\Calendar;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The stored form of a timeline, in plain values a JSON column or a file keeps: a version, the identifier of the
 * calendar, and the entries in the order they were added. Reading checks every key, the calendar, each value and each
 * entry against the calendar, and says where a refused value lies.
 *
 * ```
 * ['version' => 1, 'calendar' => 'reckoning', 'entries' => [[
 *     'id' => 'truce', 'title' => 'The truce of the passes', 'start' => '1420-03-15', 'end' => '..',
 *     'audience' => 'everyone' | 'team' | ['faction:north'], 'reveal' => null | ['at' => '2027-07-14T18:00:00Z',
 *     'zone' => 'America/Toronto'], 'links' => ['plot:passes'],
 * ]]]
 * ```
 */
final readonly class TimelineCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'calendar', 'entries'];

    private const array ENTRY_KEYS = ['id', 'title', 'start', 'end', 'audience', 'reveal', 'links'];

    private const array REVEAL_KEYS = ['at', 'zone'];

    /**
     * @return array{version: int, calendar: string, entries: list<array<string, mixed>>}
     */
    public function toArray(Timeline $timeline): array
    {
        return [
            'version' => self::VERSION,
            'calendar' => $timeline->calendar->id,
            'entries' => array_map($this->entry(...), $timeline->entriesAsAdded()),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidLarpTimeline when the form is not one this version writes, names another calendar, or holds a
     *                             value or an entry the library refuses
     */
    public function fromArray(array $data, Calendar $calendar): Timeline
    {
        $this->keys($data, self::KEYS, 'timeline');

        if (self::VERSION !== $data['version']) {
            throw InvalidLarpTimeline::at('version', \sprintf('the stored form is version %d.', self::VERSION));
        }

        if ($calendar->id !== $data['calendar']) {
            throw InvalidLarpTimeline::at('calendar', \sprintf('the timeline is read with the calendar "%s".', $calendar->id));
        }

        $list = $data['entries'];

        if (!\is_array($list) || !array_is_list($list)) {
            throw InvalidLarpTimeline::at('entries', 'a list of entries.');
        }

        $entries = [];

        foreach ($list as $index => $value) {
            $place = \sprintf('entries[%d]', $index);

            try {
                $entries[] = $this->readEntry($value, $place);
            } catch (InvalidLarpTimeline $exception) {
                throw $this->wrapped($exception, $place);
            }
        }

        return Timeline::of($calendar, ...$entries);
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(Entry $entry): array
    {
        return [
            'id' => $entry->id,
            'title' => $entry->title,
            'start' => $entry->start->toString(),
            'end' => $entry->end->toString(),
            'audience' => match ($entry->audience->kind) {
                AudienceKind::Keys => $entry->audience->keys,
                default => $entry->audience->kind->value,
            },
            'reveal' => $entry->revealAt instanceof RevealTime ? ['at' => $entry->revealAt->toString(), 'zone' => $entry->revealAt->zone] : null,
            'links' => array_map(static fn (Link $link): string => $link->toString(), $entry->links),
        ];
    }

    private function readEntry(mixed $value, string $place): Entry
    {
        if (!\is_array($value)) {
            throw InvalidLarpTimeline::at($place, 'an entry is a map.');
        }

        $this->keys($value, self::ENTRY_KEYS, $place);
        $entry = Entry::period(
            self::string($value['id'], $place.'.id'),
            self::string($value['title'], $place.'.title'),
            $this->bound($value['start'], $place.'.start'),
            $this->bound($value['end'], $place.'.end'),
        );

        return $entry
            ->withAudience($this->audience($value['audience'], $place.'.audience'))
            ->withRevealAt($this->reveal($value['reveal'], $place.'.reveal'))
            ->withLinks(...$this->links($value['links'], $place.'.links'));
    }

    private function bound(mixed $value, string $place): Bound
    {
        try {
            return Bound::fromString(self::string($value, $place));
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            throw $this->wrapped($invalidLarpTimeline, $place);
        }
    }

    private function audience(mixed $value, string $place): Audience
    {
        try {
            return match (true) {
                'everyone' === $value => Audience::everyone(),
                'team' === $value => Audience::team(),
                \is_array($value) && array_is_list($value) => Audience::keys(...array_map(static fn (mixed $key): string => self::string($key, $place), $value)),
                default => throw InvalidLarpTimeline::at($place, '"everyone", "team" or a list of keys.'),
            };
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            throw $this->wrapped($invalidLarpTimeline, $place);
        }
    }

    private function reveal(mixed $value, string $place): ?RevealTime
    {
        if (null === $value) {
            return null;
        }

        if (!\is_array($value)) {
            throw InvalidLarpTimeline::at($place, 'null or a map of "at" and "zone".');
        }

        $this->keys($value, self::REVEAL_KEYS, $place);

        try {
            return RevealTime::fromString(self::string($value['at'], $place.'.at'), self::string($value['zone'], $place.'.zone'));
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            throw $this->wrapped($invalidLarpTimeline, $place);
        }
    }

    /**
     * @return list<Link>
     */
    private function links(mixed $value, string $place): array
    {
        if (!\is_array($value) || !array_is_list($value)) {
            throw InvalidLarpTimeline::at($place, 'a list of "kind:id".');
        }

        try {
            return array_map(static fn (mixed $link): Link => Link::fromString(self::string($link, $place)), $value);
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            throw $this->wrapped($invalidLarpTimeline, $place);
        }
    }

    private static function string(mixed $value, string $place): string
    {
        if (!\is_string($value)) {
            throw InvalidLarpTimeline::at($place, 'a text.');
        }

        return $value;
    }

    /**
     * @param array<mixed> $value
     * @param list<string> $keys
     */
    private function keys(array $value, array $keys, string $place): void
    {
        $given = array_keys($value);
        $missing = array_diff($keys, $given);
        $unknown = array_diff($given, $keys);

        if ([] !== $missing || [] !== $unknown) {
            throw InvalidLarpTimeline::at($place, \sprintf('the keys are %s; %s.', implode(', ', $keys), [] !== $missing ? 'missing '.implode(', ', $missing) : 'unknown '.implode(', ', array_map(Text::shown(...), $unknown))));
        }
    }

    private function wrapped(InvalidLarpTimeline $exception, string $place): InvalidLarpTimeline
    {
        return str_starts_with($exception->getMessage(), $place) ? $exception : InvalidLarpTimeline::at($place, $exception->getMessage(), $exception);
    }
}
