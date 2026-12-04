<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Identifier;

/**
 * Where a page appears outside the wiki — the summary of a session, a handout, a quest —: what holds it, its
 * reference there, and the secret a reader must know to see it, or none. The library keeps the reference, never the
 * text.
 */
final readonly class Appearance
{
    /**
     * @param string      $kind      what holds it, such as "session", "handout" or "summary"
     * @param string      $reference its identifier there
     * @param string|null $secret    the secret a reader must know to see the appearance, or null for every reader
     *
     * @throws InvalidWiki when the kind, the reference or the secret is not an identifier
     */
    public function __construct(public string $kind, public string $reference, public ?string $secret = null)
    {
        Identifier::check($kind, 'the kind of an appearance');
        Identifier::check($reference, 'the reference of an appearance');

        if (null !== $secret) {
            Identifier::check($secret, 'a secret');
        }
    }

    /** Whether both name the same place: the same kind and reference, whatever their secret. */
    public function sameAs(self $other): bool
    {
        return $this->kind === $other->kind && $this->reference === $other->reference;
    }
}
