<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Exception;

use Throwable;

/**
 * Every exception of the library: catch it to catch them all. The exceptions of `tilttek/character-sheet` — a sheet
 * that does not exist, rules that are not known — come through as they are.
 */
interface CharacterRetirementExceptionInterface extends Throwable
{
}
