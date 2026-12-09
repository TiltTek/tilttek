<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

/**
 * What a participant comes to the game as: a player with a character, a non-player who plays the roles the team hands
 * out, or the team itself. The entry rules of a checkpoint may admit some roles only.
 */
enum Role: string
{
    case Player = 'player';
    case NonPlayer = 'npc';
    case Staff = 'staff';
}
