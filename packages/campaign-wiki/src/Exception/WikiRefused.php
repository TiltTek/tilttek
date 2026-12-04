<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Exception;

use DomainException;

/**
 * A call well formed but not allowed: a name another page holds, a secret of another campaign, a campaign or a page
 * full.
 */
final class WikiRefused extends DomainException implements CampaignWikiExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
