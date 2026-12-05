<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Exception;

use Throwable;

/**
 * Every exception the library throws on purpose; `UnknownCurrency` of tilttek/points, a configuration error, is let
 * through as it is.
 */
interface LarpEconomyExceptionInterface extends Throwable
{
}
