<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

/**
 * Why the entry rules of a checkpoint keep a participant out, for the volunteer at the gate: the bundle answers
 * `wrong_checkpoint` alone, this says what to fix.
 */
enum EntryRefusal: string
{
    case UnknownParticipant = 'unknown_participant';
    case RulesQuiz = 'rules_quiz';
    case Waiver = 'waiver';
    case Adult = 'adult';
    case Role = 'role';
    case Faction = 'faction';

    /**
     * What the volunteer tells the participant, in English; an application translates it by the case's value.
     */
    public function explain(): string
    {
        return match ($this) {
            self::UnknownParticipant => 'This credential is not registered for the game.',
            self::RulesQuiz => 'The rules quiz is not passed on the current rules.',
            self::Waiver => 'The waiver is not signed.',
            self::Adult => 'This checkpoint admits adults only.',
            self::Role => 'This checkpoint does not admit this role.',
            self::Faction => 'This checkpoint does not admit this faction.',
        };
    }
}
