<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * Who holds a credential of the game, as the entry rules read them: the participant the rules quiz knows, the role
 * they come as, their faction, whether they are of age and whether their waiver is signed. The application answers
 * it from its own records; the library keeps no name, no birth date and no medical note.
 */
final readonly class Participant
{
    private function __construct(
        public string $credentialId,
        public string $participantId,
        public Role $role,
        public ?string $faction,
        public bool $adult,
        public bool $waiver,
    ) {
    }

    /**
     * @param string      $credentialId  the credential of `phil/checkin` the participant enters with
     * @param string      $participantId the participant as `tilttek/larp-rules-quiz` knows them
     * @param string|null $faction       the faction of the character, null for none
     * @param bool        $adult         whether the participant is of age
     * @param bool        $waiver        whether the participant's waiver is signed
     *
     * @throws InvalidLarpCheckin when an identifier or the faction is not one
     */
    public static function of(
        string $credentialId,
        string $participantId,
        Role $role = Role::Player,
        ?string $faction = null,
        bool $adult = false,
        bool $waiver = false,
    ): self {
        return new self(
            Names::id($credentialId, 'A credential identifier'),
            Names::id($participantId, 'A participant identifier'),
            $role,
            null === $faction ? null : Names::faction($faction),
            $adult,
            $waiver,
        );
    }
}
