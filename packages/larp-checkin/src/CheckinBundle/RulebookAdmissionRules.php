<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\CheckinBundle;

use Override;
use Phil\Checkin\CheckpointId;
use Phil\CheckinBundle\Application\Contract\AdmissionRules;
use Tilttek\LarpCheckin\EntryRulebook;

/**
 * The `AdmissionRules` of phil/checkin-bundle for a LARP: each checkpoint the rulebook guards by the expression of its
 * {@see \Tilttek\LarpCheckin\EntryRules}, evaluated on {@see LarpCredentialAttributes}; one it does not guard admits on
 * the admission policy alone.
 */
final readonly class RulebookAdmissionRules implements AdmissionRules
{
    public function __construct(
        private EntryRulebook $rulebook,
    ) {
    }

    #[Override]
    public function ruleFor(CheckpointId $checkpoint): ?string
    {
        return $this->rulebook->ruleFor($checkpoint);
    }
}
