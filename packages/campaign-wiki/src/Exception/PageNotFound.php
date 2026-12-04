<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Exception;

use RuntimeException;

/**
 * No page has the identifier, or its reader may not know it exists: a secret page its reader never learned of answers as
 * a page that is not there.
 */
final class PageNotFound extends RuntimeException implements CampaignWikiExceptionInterface
{
    public static function page(string $id): self
    {
        return new self(\sprintf('No page %s.', $id));
    }
}
