<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\CheckinBundle;

use Override;
use Phil\Checkin\Credential;
use Phil\CheckinBundle\Application\Contract\CredentialAttributes;
use Tilttek\LarpCheckin\LarpAttributes;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;

/**
 * The `CredentialAttributes` of phil/checkin-bundle for a LARP: the {@see LarpAttributes} of each credential under
 * `attributes['larp']`, which the rules of an `EntryRulebook` read. The attributes another service gives are kept
 * beside, under their own names; the key `larp` is the library's. It keeps nothing between two credentials.
 */
final readonly class LarpCredentialAttributes implements CredentialAttributes
{
    /** The key of the library's attributes. */
    public const string KEY = 'larp';

    public function __construct(
        private LarpAttributes $larp,
        private ?CredentialAttributes $others = null,
    ) {
    }

    /**
     * @throws RulesQuizRefused when no quiz has the identifier given
     */
    #[Override]
    public function of(Credential $credential): array
    {
        $attributes = $this->others?->of($credential) ?? [];
        $attributes[self::KEY] = $this->larp->of($credential->id);

        return $attributes;
    }
}
