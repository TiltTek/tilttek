<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * What an entry of a journal tells: a session of a campaign, the days of one character, a game played alone, or a
 * game played around a table, board games included.
 */
enum Genre: string
{
    /** The summary of a session, written by the game master or a player, or assembled from what happened in it. */
    case Session = 'session';

    /** The journal of one character, written by its player; its subject is the character. */
    case Character = 'character';

    /** The journal of a game played alone, its rolls and its oracle answers set among the text. */
    case Solo = 'solo';

    /** What a player remembers of a game recorded in a log of games played; its subject is the recorded play. */
    case Play = 'play';

    /** Whether an entry of this genre names what it is about. */
    public function needsSubject(): bool
    {
        return self::Character === $this || self::Play === $this;
    }
}
