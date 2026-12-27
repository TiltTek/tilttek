<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameNight\Contract\PlayJournal;
use Tilttek\GameNight\PlayedGame;
use Tilttek\GameNightBundle\Application\Contract\ClubLibrary;

/**
 * The games the club keeps, and those it saw played.
 */
final class Club implements ClubLibrary, PlayJournal
{
    /** @var list<string> */
    public array $library = [];

    /** @var list<PlayedGame> */
    public array $played = [];

    /** The games of the library read so far. */
    public int $read = 0;

    #[Override]
    public function games(): iterable
    {
        foreach ($this->library as $game) {
            ++$this->read;

            yield $game;
        }
    }

    #[Override]
    public function record(PlayedGame $play): void
    {
        if (null === $play->id || !array_any($this->played, static fn (PlayedGame $kept): bool => $kept->id === $play->id)) {
            $this->played[] = $play;
        }
    }
}
