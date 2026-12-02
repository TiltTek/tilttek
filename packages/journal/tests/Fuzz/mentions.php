<?php

declare(strict_types=1);

/*
 * The fuzz target of the mentions, run by `phil-dev fuzz`: any text is either refused with the library's own exceptions
 * or cut into pieces that join back to the text read, no two plain pieces in a row, each mention made of names.
 */

use Tilttek\Journal\Exception\JournalExceptionInterface;
use Tilttek\Journal\Mention;
use Tilttek\Journal\Mentions;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $parts = Mentions::split($input);
    } catch (JournalExceptionInterface) {
        // The refusal the reader promises for a text that is not UTF-8.
        return;
    }

    $joined = '';
    $previousWasText = false;

    foreach ($parts as $part) {
        $isText = is_string($part);

        if ($isText && ($previousWasText || '' === $part)) {
            throw new LogicException('Two plain pieces follow each other, or one is empty.');
        }

        if ($part instanceof Mention && ('' === $part->name || '' === $part->label)) {
            throw new LogicException(sprintf('The mention "%s" has an empty name or text.', $part->source));
        }

        $joined .= $isText ? $part : $part->source;
        $previousWasText = $isText;
    }

    if ($joined !== $input) {
        throw new LogicException('The pieces do not join back to the text read.');
    }
});
$config->setMaxLen(400);
