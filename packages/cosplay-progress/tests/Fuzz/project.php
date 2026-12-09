<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored forms of a project and of a stash, run by `phil-dev fuzz`: any JSON text gives a
 * project, a stash or the library's own exception, never another error. A project written back reads back to the same
 * form; its progress counts its steps, its timeline holds every photo in the order they were taken, and its photos of
 * the steps done are among them. A stash written back reads back to the same form.
 */
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\ProgressCodec;
use Tilttek\CosplayProgress\Step;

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

    $codec = new ProgressCodec();

    if (array_key_exists('materials', $data)) {
        try {
            $stash = $codec->stashFromArray($data);
        } catch (InvalidCosplayProgress) {
            return;
        }

        $written = $codec->stashToArray($stash);

        if ($codec->stashToArray($codec->stashFromArray($written)) !== $written) {
            throw new LogicException('A stash written back does not read back to the same form.');
        }

        return;
    }

    try {
        $project = $codec->fromArray($data);
    } catch (InvalidCosplayProgress) {
        return;
    }

    $written = $codec->toArray($project);

    if ($codec->toArray($codec->fromArray($written)) !== $written) {
        throw new LogicException('A project written back does not read back to the same form.');
    }

    $progress = $project->progress();

    if ($progress->total !== count($project->steps) || $progress->done + $progress->inProgress > $progress->total || $progress->percent() > 100) {
        throw new LogicException('The progress does not count the steps.');
    }

    $timeline = $project->timeline();
    $photos = array_sum(array_map(static fn (Step $step): int => count($step->photos), $project->steps));

    if (count($timeline) !== $photos) {
        throw new LogicException('The timeline does not hold every photo.');
    }

    for ($i = 1; $i < count($timeline); ++$i) {
        if ($timeline[$i]['photo']->takenAt < $timeline[$i - 1]['photo']->takenAt) {
            throw new LogicException('The timeline is not in the order the photos were taken.');
        }
    }

    if (count($project->buildPhotos()) > $photos) {
        throw new LogicException('The photos of the steps done are more than the photos.');
    }
});
$config->setMaxLen(4_000);
