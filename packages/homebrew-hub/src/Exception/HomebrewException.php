<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Exception;

use Throwable;

/**
 * Every exception of the library: catch it to catch them all. The services that write to a table's rules also let the
 * exceptions of `tilttek/table-rules` through, under `TableRulesException`.
 */
interface HomebrewException extends Throwable
{
}
