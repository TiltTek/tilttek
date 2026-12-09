<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Store;

use Override;
use Tilttek\LarpCheckin\Contract\Roster;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\Participant;

/**
 * A roster held in memory: for the tests, and for a game whose registrations fit in a file read at start-up.
 */
final readonly class InMemoryRoster implements Roster
{
    /** @var array<string, Participant> */
    private array $participants;

    /**
     * @throws InvalidLarpCheckin when two participants share a credential or a participant identifier
     */
    public function __construct(Participant ...$participants)
    {
        $byCredential = [];
        $byParticipant = [];

        foreach ($participants as $participant) {
            if (isset($byCredential[$participant->credentialId]) || isset($byParticipant[$participant->participantId])) {
                throw InvalidLarpCheckin::because(\sprintf('The roster holds the credential "%s" or the participant "%s" twice.', $participant->credentialId, $participant->participantId));
            }

            $byCredential[$participant->credentialId] = $participant;
            $byParticipant[$participant->participantId] = $participant;
        }

        $this->participants = $byCredential;
    }

    #[Override]
    public function find(string $credentialId): ?Participant
    {
        return $this->participants[$credentialId] ?? null;
    }

    #[Override]
    public function all(): iterable
    {
        return array_values($this->participants);
    }
}
