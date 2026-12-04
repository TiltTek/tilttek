<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Exception;

use InvalidArgumentException;

/**
 * A value of a page, of a block or of a call is out of its shape or its bounds.
 */
final class InvalidWiki extends InvalidArgumentException implements CampaignWikiExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
