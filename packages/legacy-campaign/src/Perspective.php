<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

/**
 * Who reads a sheet, a journal or an export: the game master sees everything; the players see only what the table has
 * unlocked, and the outside of the envelopes still sealed.
 */
enum Perspective: string
{
    case GameMaster = 'game-master';
    case Players = 'players';
}
