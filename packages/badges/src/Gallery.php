<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Earners;
use Tilttek\Badges\Exception\AccessDenied;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;

/**
 * What the public sees of the badges: the catalog, without an account unless the site closes it — it names no member
 * —, and, for a badge, the members who hold it and show it — never one who keeps it private.
 */
final readonly class Gallery
{
    public const int MAX_PAGE = 100;

    public function __construct(
        private Badges $badges,
        private Earners $earners,
        private bool $public = true,
    ) {
    }

    public function isPublic(): bool
    {
        return $this->public;
    }

    /**
     * The published badges, in the catalog's order; a hidden badge is left out, its criterion with it.
     *
     * @return list<Badge>
     *
     * @throws AccessDenied when the site closed the catalog
     */
    public function catalog(): array
    {
        if (!$this->public) {
            throw AccessDenied::closedCatalog();
        }

        return array_values(array_filter($this->badges->catalog()->published(), static fn (Badge $badge): bool => !$badge->hidden));
    }

    /**
     * Up to `$limit` members who hold the badge and show it, by their reference, after the one given: a member who
     * shows a badge withdrawn since is left out.
     *
     * @return list<ResourceReference>
     *
     * @throws UnknownBadge also for a draft and for a hidden badge
     * @throws AccessDenied when the site closed the catalog
     */
    public function alsoHeldBy(string $code, int $limit = 20, ?ResourceReference $after = null): array
    {
        if ($limit < 1 || $limit > self::MAX_PAGE) {
            throw InvalidBadge::because(\sprintf('A page holds 1 to %d members; %d is not a size.', self::MAX_PAGE, $limit));
        }

        if (!$this->public) {
            throw AccessDenied::closedCatalog();
        }

        $badge = $this->badges->catalog()->get($code);

        if ($badge->draft || $badge->hidden) {
            throw UnknownBadge::named($code);
        }

        $members = [];

        while (true) {
            $page = $this->earners->showing($code, $limit, $after);

            foreach ($page as $member) {
                $after = $member;

                if ($this->badges->has($member, $code)) {
                    $members[] = $member;

                    if (\count($members) === $limit) {
                        return $members;
                    }
                }
            }

            if (\count($page) < $limit) {
                return $members;
            }
        }
    }
}
