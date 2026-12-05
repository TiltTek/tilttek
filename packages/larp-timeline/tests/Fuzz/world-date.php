<?php

declare(strict_types=1);

/*
 * The fuzz target of the world dates read from text, run by `phil-dev fuzz`: any text gives a date or the library's
 * own exception, never another error; a date written back reads back to the same date, and the days it covers in a
 * calendar run forward, or the calendar's refusal comes back wrapped.
 */

use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\LeapCycle;
use Tilttek\FantasyCalendar\LeapRule;
use Tilttek\FantasyCalendar\Month;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\WorldDate;

require getenv('PHIL_DEV_AUTOLOAD');

$calendar = new Calendar('reckoning', 'The Reckoning', [
    new Month('thaw', 'Thaw', 30),
    new Month('festival', 'Festival', 0, 1, false),
    new Month('frost', 'Frost', 30),
], ['One', 'Two', 'Three'], 0, new LeapRule([new LeapCycle(4)]));

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input) use ($calendar): void {
    try {
        $date = WorldDate::fromString($input);
    } catch (InvalidLarpTimeline) {
        return;
    }

    $text = $date->toString();

    if (WorldDate::fromString($text) !== $date || WorldDate::fromString($text)->toString() !== $text) {
        throw new LogicException('A world date written back does not read back to the same date.');
    }

    try {
        $span = $date->range($calendar);
    } catch (InvalidLarpTimeline) {
        return;
    }

    if ($span->last->number < $span->first->number || ($date->isExact() && 1 !== $span->days())) {
        throw new LogicException('The days of a world date do not run forward.');
    }
});
$config->setMaxLen(64);
