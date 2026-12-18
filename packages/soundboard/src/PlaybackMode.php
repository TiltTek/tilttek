<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

/**
 * How a playlist plays its tracks, after Foundry VTT's playlists.
 */
enum PlaybackMode: string
{
    /** One track after another, in the order given. */
    case Sequential = 'sequential';
    /** One track after another, in an order drawn anew at each pass. */
    case Shuffle = 'shuffle';
    /** Every track at once: a storm and its rain. */
    case Simultaneous = 'simultaneous';
    /** No track on its own: the game master starts each one. */
    case OnDemand = 'on-demand';
}
