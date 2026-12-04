<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Exception;

use RuntimeException;

/**
 * What is kept changed since it was read — a page saved at another version, a name taken by another request —: nothing
 * is kept, and the call is made again on what is read anew.
 */
final class WikiConflict extends RuntimeException implements CampaignWikiExceptionInterface
{
    public static function page(string $id): self
    {
        return new self(\sprintf('The page %s changed since it was read.', $id));
    }

    public static function name(string $key, string $campaign): self
    {
        return new self(\sprintf('Another page of the campaign %s holds the name "%s".', $campaign, $key));
    }
}
