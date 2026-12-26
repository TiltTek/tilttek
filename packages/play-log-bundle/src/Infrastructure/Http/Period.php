<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use DateInterval;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Request;
use Tilttek\PlayLog\PlayQuery;

/**
 * The period of the address, from the first day to the last, both included, in the default time zone. A day that is not
 * one is ignored; two that are not in order are too, and the page says so.
 * A year out of 1900 to 2999 is no day either: some databases refuse the first ones, or those of five digits.
 *
 * @internal
 */
final readonly class Period
{
    private function __construct(
        public ?DateTimeImmutable $first,
        public ?DateTimeImmutable $last,
        public bool $reversed,
    ) {
    }

    public static function of(Request $request): self
    {
        $first = self::day($request->query->getString('from'));
        $last = self::day($request->query->getString('until'));

        return $first instanceof DateTimeImmutable && $last instanceof DateTimeImmutable && $last < $first ? new self(null, null, true) : new self($first, $last, false);
    }

    /**
     * The first moment after the period, which the library leaves out.
     */
    public function end(): ?DateTimeImmutable
    {
        return $this->last?->add(new DateInterval('P1D'));
    }

    public function narrow(PlayQuery $query): PlayQuery
    {
        return $query->between($this->first, $this->end());
    }

    /**
     * What the links of the page keep of it.
     *
     * @return array<string, string>
     */
    public function parameters(): array
    {
        return array_filter(['from' => $this->first?->format('Y-m-d'), 'until' => $this->last?->format('Y-m-d')], static fn (?string $day): bool => null !== $day);
    }

    private static function day(string $day): ?DateTimeImmutable
    {
        if (1 !== preg_match('/^(?:19|2\d)\d{2}-\d{2}-\d{2}$/', $day)) {
            return null;
        }

        $moment = DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        // The thirtieth of February is no day, though PHP reads it as one of March.
        return false !== $moment && $day === $moment->format('Y-m-d') ? $moment : null;
    }
}
