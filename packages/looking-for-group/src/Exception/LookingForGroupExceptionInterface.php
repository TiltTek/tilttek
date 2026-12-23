<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Exception;

use Throwable;

/**
 * Every exception the library and tilttek/looking-for-group-bundle throw: catch this one to catch them all. The steps
 * the bundle leaves to phil/matchmaking-bundle throw that bundle's exceptions and phil/listings'.
 */
interface LookingForGroupExceptionInterface extends Throwable
{
}
