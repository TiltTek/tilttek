<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Exception;

use DomainException;

/**
 * A change the campaign cannot take: an identifier already taken, an element of another campaign, an element already
 * unlocked or destroyed, a sticker on an element the table has not unlocked, an envelope already opened or whose
 * condition is not met, a week started for an empty campaign, a journal another writer appended to first, or an export
 * restored where something is left.
 */
final class LegacyConflict extends DomainException implements LegacyCampaignExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
