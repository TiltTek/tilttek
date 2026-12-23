<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application\Contract;

/**
 * The address a browser plays a sound from, for the source the soundboard holds: the library keeps the application's
 * reference to each audio file and never reads the file.
 */
interface SourceUrls
{
    public function url(string $source): string;
}
