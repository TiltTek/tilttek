<?php

declare(strict_types=1);

namespace Tilttek\InitiativeCards\View;

/**
 * What one viewer may see of an encounter: the round, the slots in turn order — without the hidden combatants, unless
 * the viewer is the game master — the cards left to draw, whether it has ended, and the version it was read at.
 *
 * The cards left and the version are the game master's alone: a hidden combatant drawing its cards shortens the pile,
 * and every change raises the version, so anyone else's view has neither.
 *
 * While a hidden combatant holds the turn, a player's view is the one of a round where everyone has acted: no slot is
 * current. `isWaiting()` covers both, for a page to say that play will continue without telling which.
 */
final readonly class InitiativeView
{
    /**
     * @param list<Slot> $slots
     */
    public function __construct(
        public string $encounter,
        public int $round,
        public array $slots,
        public ?int $drawPile,
        public bool $ended,
        public ?int $version,
    ) {
    }

    /**
     * Whether a round goes on, or was just played, with nobody shown holding the turn: *Waiting for play to continue*.
     */
    public function isWaiting(): bool
    {
        return !$this->ended && 0 < $this->round && array_all($this->slots, static fn (Slot $slot): bool => !$slot->current);
    }

    /**
     * The view as plain data, to send to the viewer.
     *
     * @return array{encounter: string, round: int, slots: list<array{combatant: string, face: ?string, acted: bool, defeated: bool, current: bool, hidden: bool}>, waiting: bool, drawPile: ?int, ended: bool, version: ?int}
     */
    public function toArray(): array
    {
        return [
            'encounter' => $this->encounter,
            'round' => $this->round,
            'slots' => array_map(static fn (Slot $slot): array => $slot->toArray(), $this->slots),
            'waiting' => $this->isWaiting(),
            'drawPile' => $this->drawPile,
            'ended' => $this->ended,
            'version' => $this->version,
        ];
    }
}
