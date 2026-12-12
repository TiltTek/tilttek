<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use DomainException;

/**
 * A badge the member has not earned, asked to be shown, featured, worn as a title, shared or issued; or the points a
 * badge opens against, which the member does not have.
 */
final class NotEarned extends DomainException implements BadgesException
{
    public static function badge(string $code, string $member): self
    {
        return new self(\sprintf('%s has not earned the badge "%s".', $member, $code));
    }

    public static function points(string $code, string $member, int $amount): self
    {
        return new self(\sprintf('%s does not have the %d points the badge "%s" opens against.', $member, $amount, $code));
    }
}
