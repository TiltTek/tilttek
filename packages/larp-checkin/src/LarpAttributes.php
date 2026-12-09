<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Tilttek\LarpCheckin\Contract\Roster;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;
use Tilttek\LarpRulesQuiz\RulesQuizzes;

/**
 * What the entry rules read of a LARP participant: whether the credential is one of the game's, the participant, their
 * role and faction, whether they are of age, whether their waiver is signed, and whether they passed the rules quiz on
 * the current version of the rules.
 *
 * ```
 * {known, participant, role, faction, adult, waiver, rules_quiz}
 * ```
 *
 * A credential of no one in the game has every key, `known` false and the others false or null: a rule that reads
 * them refuses it without a warning. `CheckinBundle\LarpCredentialAttributes` gives them to phil/checkin-bundle under
 * `attributes['larp']`. It keeps nothing between two credentials.
 */
final readonly class LarpAttributes
{
    /**
     * @param string $quiz the rules quiz a participant passes before they play
     */
    public function __construct(
        private Roster $roster,
        private RulesQuizzes $quizzes,
        private string $quiz,
    ) {
    }

    /**
     * The attributes of the holder of a credential.
     *
     * @return array{known: bool, participant: ?string, role: ?string, faction: ?string, adult: bool, waiver: bool, rules_quiz: bool}
     *
     * @throws RulesQuizRefused when no quiz has the identifier given
     */
    public function of(string $credentialId): array
    {
        $participant = $this->roster->find($credentialId);

        if (!$participant instanceof Participant) {
            return ['known' => false, 'participant' => null, 'role' => null, 'faction' => null, 'adult' => false, 'waiver' => false, 'rules_quiz' => false];
        }

        return [
            'known' => true,
            'participant' => $participant->participantId,
            'role' => $participant->role->value,
            'faction' => $participant->faction,
            'adult' => $participant->adult,
            'waiver' => $participant->waiver,
            'rules_quiz' => $this->quizzes->clearance($this->quiz, $participant->participantId)->isCleared(),
        ];
    }
}
