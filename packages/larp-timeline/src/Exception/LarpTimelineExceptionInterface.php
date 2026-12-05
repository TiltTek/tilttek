<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Exception;

use Throwable;

/**
 * Every exception the library throws: catch this one to catch them all. The refusals of tilttek/fantasy-calendar come
 * back wrapped, their cause kept as the previous exception.
 */
interface LarpTimelineExceptionInterface extends Throwable
{
}
