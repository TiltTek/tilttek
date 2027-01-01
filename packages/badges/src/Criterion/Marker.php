<?php

declare(strict_types=1);

namespace Tilttek\Badges\Criterion;

use DateTimeImmutable;
use Tilttek\Activity\Activity;
use Tilttek\Badges\Exception\InvalidBadge;

/**
 * What tells two activities apart for a criterion that counts different values — places, days, sessions — rather than
 * activities: entries read from the activity, and the mark they make, a digest of fixed length whatever they hold.
 *
 * An entry is the name of a context value, `@object` for the activity's object, or `week:<name>` for the ISO week of
 * a context value that holds a date, `2027-03-05`. An activity without one of the entries has no mark and is not
 * counted, unless the entry starts with `?`: its absence is then a value of its own.
 */
final readonly class Marker
{
    public const int MAX_ENTRIES = 8;

    private const string ENTRY = '/^\??(?:@object|(?:week:)?[a-z][a-z0-9_]{0,63})$/D';

    /**
     * @param list<string> $by
     */
    public function __construct(
        public array $by,
    ) {
        if ([] === $by || \count($by) > self::MAX_ENTRIES || array_unique($by) !== $by) {
            throw InvalidBadge::because(\sprintf('Different values are told apart by 1 to %d entries, each named once.', self::MAX_ENTRIES));
        }

        foreach ($by as $entry) {
            if (1 !== preg_match(self::ENTRY, $entry)) {
                throw InvalidBadge::because(\sprintf('"%s" is not an entry to tell values apart by: the name of a context value, "week:" and that name, or "@object", after "?" when it may be missing.', $entry));
            }
        }
    }

    public function mark(Activity $activity): ?string
    {
        $text = '';

        foreach ($this->by as $entry) {
            $value = $this->value(ltrim($entry, '?'), $activity);

            if (null === $value && !str_starts_with($entry, '?')) {
                return null;
            }

            // The type and the length keep two lists of values from writing the same text.
            $text .= get_debug_type($value).':'.\strlen((string) $value).':'.$value.';';
        }

        return hash('sha256', $text);
    }

    private function value(string $entry, Activity $activity): bool|int|string|null
    {
        if ('@object' === $entry) {
            return $activity->object?->toString();
        }

        if (!str_starts_with($entry, 'week:')) {
            return $activity->context->get($entry);
        }

        $day = $activity->context->get(substr($entry, 5));

        if (!\is_string($day)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $day ? $date->format('o-\\WW') : null;
    }
}
