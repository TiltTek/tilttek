<?php

declare(strict_types=1);

namespace Tilttek\CardDeck\Tests\Unit\Fixture;

use Override;
use Tilttek\CardDeck\Contract\GestureAccess;
use Tilttek\CardDeck\DeckState;
use Tilttek\CardDeck\Gesture\Discard;
use Tilttek\CardDeck\Gesture\Draw;
use Tilttek\CardDeck\Gesture\Gesture;
use Tilttek\CardDeck\PlayerId;

/**
 * The rules of a small game: the table plays anything, a player draws to their own hand and discards from it. It keeps
 * what it was asked, for the tests to read.
 */
final class HouseRules implements GestureAccess
{
    /**
     * @var list<array{?PlayerId, Gesture, string}> the actor, the gesture and the fingerprint of the state
     */
    public array $asked = [];

    #[Override]
    public function allows(?PlayerId $actor, Gesture $gesture, DeckState $state): bool
    {
        $this->asked[] = [$actor, $gesture, $state->fingerprint()];

        return match (true) {
            !$actor instanceof PlayerId => true,
            $gesture instanceof Draw => $gesture->player->value === $actor->value,
            $gesture instanceof Discard => $state->zoneOf($gesture->card)->isHandOf($actor),
            default => false,
        };
    }
}
