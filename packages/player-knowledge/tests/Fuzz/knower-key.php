<?php

declare(strict_types=1);

/*
 * The fuzz target of the knower keys, run by `phil-dev fuzz`: any text is either refused with the library's own
 * exceptions or gives a knower whose key reads back to the same knower.
 */

use Tilttek\PlayerKnowledge\Exception\PlayerKnowledgeExceptionInterface;
use Tilttek\PlayerKnowledge\Knower;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $knower = Knower::fromKey($input);
    } catch (PlayerKnowledgeExceptionInterface) {
        // The refusals the reader promises for a text it cannot read.
        return;
    }

    if ($knower->key() !== $input || !Knower::fromKey($knower->key())->equals($knower)) {
        throw new LogicException(sprintf('The key "%s" does not read back to its knower.', $input));
    }
});
$config->setMaxLen(160);
