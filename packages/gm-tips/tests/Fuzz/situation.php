<?php

declare(strict_types=1);

/*
 * The fuzz target of the advisor, run by `phil-dev fuzz`: the first byte gives the moment and the limit, each following
 * line a tag of the situation. Any input gives advice or the library's own exception, never another error. The advice
 * holds at most the limit, each tip once, each fitting the moment and sharing with the situation exactly the tags it
 * reports, the tips sharing more tags first.
 */
use Tilttek\GmTips\Advisor;
use Tilttek\GmTips\BuiltInTips;
use Tilttek\GmTips\Exception\InvalidTip;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $moments = Moment::cases();
    $moment = $moments[ord($input[0]) % count($moments)];
    $limit = ord($input[0]) % (Advisor::MAX_LIMIT + 2);

    try {
        $situation = new Situation($moment, explode("\n", substr($input, 1)));
        $advice = new Advisor(BuiltInTips::english())->advise($situation, $limit, $input);
    } catch (InvalidTip) {
        return;
    }

    if (count($advice) > $limit) {
        throw new LogicException('The advisor gives more tips than the limit.');
    }

    $seen = [];
    $previous = \PHP_INT_MAX;

    foreach ($advice as $one) {
        if (isset($seen[$one->tip->id])) {
            throw new LogicException('The advisor gives a tip twice.');
        }

        $seen[$one->tip->id] = true;

        if (!$one->tip->fits($situation->moment) || [] === $one->matchedTags || $one->matchedTags !== $one->tip->tagsAmong($situation->tags)) {
            throw new LogicException('The advisor gives a tip that does not answer the situation.');
        }

        if (count($one->matchedTags) > $previous) {
            throw new LogicException('A tip that shares more tags comes after one that shares fewer.');
        }

        $previous = count($one->matchedTags);
    }
});
$config->setMaxLen(1_200);
