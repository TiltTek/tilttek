<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Phil\Checkin\CheckpointId;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;

/**
 * What the volunteer at a gate asks when the desk refuses someone with `wrong_checkpoint`: which entry rule of the
 * checkpoint keeps them out, so that they go and sign the waiver or take the rules quiz rather than argue at the
 * gate. It reads the same attributes and the same rules as the bundle, and keeps nothing between two calls.
 */
final readonly class EntryDesk
{
    public function __construct(
        private EntryRulebook $rulebook,
        private LarpAttributes $attributes,
    ) {
    }

    /**
     * Why the holder of a credential may not pass a checkpoint now; none when the checkpoint's rules admit them, or
     * when the rulebook does not guard it.
     *
     * @return list<EntryRefusal>
     *
     * @throws RulesQuizRefused when the rules quiz of the attributes does not exist
     */
    public function refusals(string $credentialId, CheckpointId $checkpoint): array
    {
        $rules = $this->rulebook->rulesOf($checkpoint);

        return $rules instanceof EntryRules ? $rules->refusals($this->attributes->of($credentialId)) : [];
    }
}
