<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Contract;

use Tilttek\LarpCheckin\Participant;

/**
 * The participants of one game, by the credential each enters with: the registrations of the application, read
 * before the gates open. A participant has one credential for the game, and a credential one participant.
 */
interface Roster
{
    /**
     * The participant who holds a credential, or null for a credential of no one in this game.
     */
    public function find(string $credentialId): ?Participant;

    /**
     * Every participant of the game, each once.
     *
     * @return iterable<Participant>
     */
    public function all(): iterable;
}
