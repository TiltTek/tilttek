<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

/**
 * Where an entry stands on a day of the world: not started, perhaps started — the day lies within a blurred start —,
 * ongoing, perhaps ended, ended, or unknown because its start or its end is.
 */
enum Status: string
{
    case NotStarted = 'not-started';
    case MaybeStarted = 'maybe-started';
    case Ongoing = 'ongoing';
    case MaybeEnded = 'maybe-ended';
    case Ended = 'ended';
    case StartUnknown = 'start-unknown';
    case EndUnknown = 'end-unknown';
}
