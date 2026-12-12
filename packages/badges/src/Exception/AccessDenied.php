<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use RuntimeException;

/**
 * Another application asked for a member's badges without the member's consent, or after the member withdrew it; a
 * member compared their badges with someone who is not their friend; or the public catalog is closed.
 */
final class AccessDenied extends RuntimeException implements BadgesException
{
    public static function to(string $client, string $member): self
    {
        return new self(\sprintf('%s has not allowed "%s" to read their badges.', $member, $client));
    }

    public static function notFriends(string $member, string $other): self
    {
        return new self(\sprintf('%s and %s are not friends: they do not compare their badges.', $member, $other));
    }

    public static function closedCatalog(): self
    {
        return new self('The catalog of badges is not public on this site.');
    }
}
