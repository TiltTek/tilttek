<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

/**
 * What a button of the remote control asks for.
 */
enum RemoteAction: string
{
    /** A short sound of the board, for the game master and the players it lets play. */
    case Effect = 'effect';
    /** An ambience, in place of the one playing. */
    case Ambience = 'ambience';
    /** A playlist, in place of the music playing. */
    case Playlist = 'playlist';
    /** One track of a playlist, started by hand. */
    case Track = 'track';
    /** Silence on one channel, or on all of them. */
    case Stop = 'stop';
}
