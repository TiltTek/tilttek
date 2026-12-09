<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored forms of registrations and of a running order, run by `phil-dev fuzz`: any JSON text
 * gives registrations or the library's own exception, never another error. Registrations written back read back to
 * the same form; the running order drawn from them keeps each division in one block, starts each entry after the one
 * before has left the stage, and reads back from its own form; the public vote and the awards are counted.
 */
use Phil\ProposalReview\Standing;
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\ContestCodec;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Vote;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $data = json_decode($input, true, 16, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    $codec = new ContestCodec();

    try {
        $registrations = $codec->fromArray($data);
    } catch (InvalidCosplayContest) {
        return;
    }

    $written = $codec->toArray($registrations);

    if ($codec->toArray($codec->fromArray($written)) !== $written) {
        throw new LogicException('Registrations written back do not read back to the same form.');
    }

    $order = RunningOrder::draw($registrations, 'fuzz');
    $previous = null;
    $seen = [];

    foreach ($order->slots() as $slot) {
        if (null !== $previous && $slot->startsAt < $previous->endsAt()) {
            throw new LogicException('An entry goes on stage before the one before has left it.');
        }

        if (null !== $previous && $previous->entry->division !== $slot->entry->division && isset($seen[$slot->entry->division])) {
            throw new LogicException('A division is split.');
        }

        $seen[$slot->entry->division] = true;
        $previous = $slot;
    }

    if ($codec->orderToArray($codec->orderFromArray($codec->orderToArray($order), $registrations)) !== $codec->orderToArray($order)) {
        throw new LogicException('A running order written back does not read back to the same form.');
    }

    $registered = $registrations->registered();

    if (count($registered) >= 2 && count($registered) <= PublicVote::MAX_ENTRIES) {
        $vote = PublicVote::of($registrations);
        $votes = array_map(static fn ($entry): Vote => new Vote('b-'.$entry->id, $entry->id), $registered);

        if (count($vote->count($votes)->winners()) !== count($registered)) {
            throw new LogicException('One vote for each entry does not tie them all.');
        }
    }

    $standings = [];

    foreach ($registered as $index => $entry) {
        $standings[$entry->division][] = new Standing($entry->id, 3, ($index % 5) / 4, true, null);
    }

    Awards::decide($registrations, $standings);
});
$config->setMaxLen(4_000);
