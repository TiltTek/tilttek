<?php

declare(strict_types=1);

namespace Tilttek\CardDeck\Contract;

use Tilttek\CardDeck\DeckState;
use Tilttek\CardDeck\Gesture\Gesture;
use Tilttek\CardDeck\PlayerId;

/**
 * The rules of the game on who plays what: `CardTable` asks them before it applies a gesture. The library knows neither
 * whose turn it is nor which card a player may move, so the application answers, and refuses what its rules do not
 * name.
 */
interface GestureAccess
{
    /**
     * Whether the actor may play this gesture now.
     *
     * @param PlayerId|null $actor the signed-in player who asks for the gesture, never one read from the gesture itself;
     *                             null for the table: the server dealing or shuffling on its own
     * @param DeckState     $state the game before the gesture, every hidden card included: it never leaves the server
     */
    public function allows(?PlayerId $actor, Gesture $gesture, DeckState $state): bool;
}
