<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a timeline, run by `phil-dev fuzz`: any JSON text gives a timeline or the
 * library's own exception, never another error; a timeline written back reads back to the same form, its entries in
 * the order of the world are those added, and each has a status on the first day of its span.
 */
use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\LeapCycle;
use Tilttek\FantasyCalendar\LeapRule;
use Tilttek\FantasyCalendar\Month;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\TimelineCodec;

require getenv('PHIL_DEV_AUTOLOAD');

$calendar = new Calendar('reckoning', 'The Reckoning', [
    new Month('thaw', 'Thaw', 30),
    new Month('festival', 'Festival', 0, 1, false),
    new Month('frost', 'Frost', 30),
], ['One', 'Two', 'Three'], 0, new LeapRule([new LeapCycle(4)]));

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input) use ($calendar): void {
    try {
        $data = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    $codec = new TimelineCodec();

    try {
        $timeline = $codec->fromArray($data, $calendar);
    } catch (InvalidLarpTimeline) {
        return;
    }

    $written = $codec->toArray($timeline);

    if ($codec->toArray($codec->fromArray($written, $calendar)) !== $written) {
        throw new LogicException('A timeline written back does not read back to the same form.');
    }

    $ids = array_map(static fn (Entry $entry): string => $entry->id, $timeline->entries());
    $added = array_map(static fn (Entry $entry): string => $entry->id, $timeline->entriesAsAdded());
    sort($ids);
    sort($added);

    if ($ids !== $added) {
        throw new LogicException('The order of the world lost or added an entry.');
    }

    foreach ($added as $id) {
        $timeline->statusOn($id, $timeline->span($id)->first);
    }
});
$config->setMaxLen(4_000);
