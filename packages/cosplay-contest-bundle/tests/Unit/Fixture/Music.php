<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Override;
use SplFileInfo;
use Tilttek\CosplayContestBundle\Application\Contract\MusicLibrary;

/**
 * The files kept, by reference.
 */
final class Music implements MusicLibrary
{
    /** @var array<string, string> the contest and the entry of each file */
    public array $files = [];

    private int $kept = 0;

    #[Override]
    public function keep(SplFileInfo $file, string $contest, string $entry): string
    {
        $reference = 'music-'.++$this->kept;
        $this->files[$reference] = $contest.'/'.$entry;

        return $reference;
    }

    #[Override]
    public function url(string $reference): ?string
    {
        return isset($this->files[$reference]) ? '/files/'.$reference : null;
    }

    #[Override]
    public function forget(string $reference): void
    {
        unset($this->files[$reference]);
    }
}
