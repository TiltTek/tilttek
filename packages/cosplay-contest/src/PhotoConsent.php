<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * What an entry allows of the photos taken of it: none, shown within the contest only — to the jury, on the screen of
 * the hall —, or published.
 */
enum PhotoConsent: string
{
    case None = 'none';
    case Contest = 'contest';
    case Public = 'public';
}
