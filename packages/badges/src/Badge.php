<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Tilttek\Badges\Criterion\Criterion;
use Tilttek\Badges\Exception\InvalidBadge;

/**
 * A recognition a member earns: a code, a name and a description — texts or translation keys, the application's —,
 * an image, and the criterion that awards it.
 *
 * A badge is earned once, unless it is repeatable: each time its target is reached again is another award. It is
 * withdrawn when the activity that earned it is cancelled, if it is revocable. A hidden badge is shown, and its
 * criterion with it, only once earned. A tier links it to the other badges of a series, and a set to the badges
 * completed together.
 *
 * An archived badge is no longer awarded nor required by its set; those who hold it keep it and may still show it. A
 * draft badge is seen and earned by the team only, and counts in no set and no rarity.
 *
 * A limit keeps the badge for the first members who earn it — founders, as the site announces it. A price opens it
 * against earned points, by the member's gesture or as soon as they have earned enough. A requestable badge is asked
 * for, a nominable one proposed by a peer; both wait for a person to approve them. A badge with a scan window has a code
 * handed out in person, accepted between its dates.
 */
final readonly class Badge
{
    /**
     * The path of the root of a badge's criterion; the paths of the criteria under a combination follow it, `r.0`,
     * `r.1.2`.
     */
    public const string ROOT = 'r';

    public const int MAX_TEXT_LENGTH = 255;

    public function __construct(
        public string $code,
        public string $name,
        public Criterion $criterion,
        public string $description = '',
        public ?string $image = null,
        public bool $repeatable = false,
        public bool $hidden = false,
        public bool $revocable = false,
        public ?Tier $tier = null,
        public ?string $set = null,
        public bool $archived = false,
        public bool $draft = false,
        public ?int $limit = null,
        public ?PointsPrice $price = null,
        public bool $requestable = false,
        public bool $nominable = false,
        public ?ScanWindow $scan = null,
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $code)) {
            throw InvalidBadge::because(\sprintf('"%s" is not a badge code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $code));
        }

        if ('' === trim($name) || mb_strlen($name) > self::MAX_TEXT_LENGTH) {
            throw InvalidBadge::because(\sprintf('The name of the badge "%s" is 1 to %d characters.', $code, self::MAX_TEXT_LENGTH));
        }

        if (mb_strlen($description) > 4 * self::MAX_TEXT_LENGTH) {
            throw InvalidBadge::because(\sprintf('The description of the badge "%s" is at most %d characters.', $code, 4 * self::MAX_TEXT_LENGTH));
        }

        if (null !== $set && 1 !== preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $set)) {
            throw InvalidBadge::because(\sprintf('"%s" is not a set code: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.', $set));
        }

        // A draft was never published, so there is nothing yet to archive.
        if ($archived && $draft) {
            throw InvalidBadge::because(\sprintf('The badge "%s" is a draft or archived, not both.', $code));
        }

        // A badge is bought once: the key of its spending names the badge and the member, not an award number.
        if ($price instanceof PointsPrice && $repeatable) {
            throw InvalidBadge::because(\sprintf('The badge "%s" opens against points once: it is not repeatable.', $code));
        }

        // The same code is scanned again and again: a repeatable badge would be awarded each time.
        if ($scan instanceof ScanWindow && $repeatable) {
            throw InvalidBadge::because(\sprintf('The badge "%s" is given once per member by its scan code: it is not repeatable.', $code));
        }

        if (null !== $limit && $limit < 1) {
            throw InvalidBadge::because(\sprintf('The badge "%s" goes to at least one member; %d is not a limit.', $code, $limit));
        }
    }

    /**
     * Whether the badge is in the catalog for everyone: neither a draft nor archived.
     */
    public function isPublished(): bool
    {
        return !$this->archived && !$this->draft;
    }
}
