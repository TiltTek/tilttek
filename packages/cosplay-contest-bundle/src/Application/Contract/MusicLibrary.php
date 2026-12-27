<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application\Contract;

use SplFileInfo;

/**
 * Where the application keeps the music handed in beforehand.
 */
interface MusicLibrary
{
    /**
     * Keeps the file, already checked for its size and its type, and gives the reference the entry keeps: one line of 200
     * characters at most, new each time.
     */
    public function keep(SplFileInfo $file, string $contest, string $entry): string;

    /**
     * The address an organiser downloads the file from, or null when it is gone. Give one that others cannot open.
     */
    public function url(string $reference): ?string;

    /**
     * Deletes the file; nothing happens when it is already gone.
     */
    public function forget(string $reference): void;
}
