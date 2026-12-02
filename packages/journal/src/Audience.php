<?php

declare(strict_types=1);

namespace Tilttek\Journal;

/**
 * Who reads an entry or a block, before its secret is looked at: every reader of the journal, the game master and the
 * author, or the author alone.
 */
enum Audience: string
{
    /** Every reader of the journal. */
    case Everyone = 'everyone';

    /** The game master — a reader whose snapshot knows everything — and the author. */
    case GameMaster = 'game-master';

    /** The author alone: a player's private notes, which the game master does not read either. */
    case Author = 'author';
}
