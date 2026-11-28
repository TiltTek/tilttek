<?php

declare(strict_types=1);

/*
 * The fuzz target of a draft document, run by `phil-dev fuzz`: any text gives a draft that writes back as it was read,
 * or is refused with `InvalidHomebrew`, never another exception.
 */

use Tilttek\HomebrewHub\Codec\DraftJson;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $codec = new DraftJson();
    try {
        $draft = $codec->decode($input);
    } catch (InvalidHomebrew) {
        return;
    }

    if ($codec->decode($codec->encode($draft))->toArray() !== $draft->toArray()) {
        throw new LogicException('The draft written does not read back the same.');
    }
});
$config->setMaxLen(8192);
