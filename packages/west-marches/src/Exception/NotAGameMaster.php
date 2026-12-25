<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use DomainException;

/**
 * The member may not do this: only an active game master of the campaign takes, hands over or cancels an outing, or
 * corrects a text, and only the one who runs an outing writes its report.
 */
final class NotAGameMaster extends DomainException implements WestMarchesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
