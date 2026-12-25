<?php

declare(strict_types=1);

/*
 * The fuzz target of what a search form hands the bundle, run by `phil-dev fuzz`: the input is split on new lines into
 * a day, a start, an end, a time zone and languages separated by commas. Any input gives a search or the library's own
 * exception, never another error. Two copies of an availability share every minute of their slots, at most a week, and
 * every language kept is a tag phil/listings accepts as a choice.
 */
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $parts = explode("\n", $input, 5) + ['', '', '', '', ''];
    [$day, $start, $end, $zone, $languages] = $parts;

    try {
        $timeZone = new DateTimeZone($zone);
    } catch (Exception|ValueError) {
        $timeZone = new DateTimeZone('UTC');
    }

    try {
        $slot = WeeklySlot::on((int) $day, $start, $end);
        $availability = Availability::in($timeZone, [$slot]);
        $search = new TableSearch(PostKind::Table, PlacePreference::online(), languages: '' === $languages ? [] : explode(',', $languages), availability: $availability);
    } catch (InvalidPost) {
        return;
    }

    $overlap = $availability->overlapWith($availability, new DateTimeImmutable('2026-12-09T12:00:00Z'));

    if ($overlap !== $slot->length() || $overlap > Availability::MINUTES_PER_WEEK) {
        throw new LogicException('An availability does not share every minute of its slot with itself.');
    }

    $search->criteria();
});
$config->setMaxLen(200);
