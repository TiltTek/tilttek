<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\UnknownBadge;

/**
 * Badges handed out in person by a code everyone scans: one code per badge with a `ScanWindow`, accepted between its
 * dates, once per member.
 *
 * A code is 128 bits of the HMAC-SHA-256 of the badge and its revision under the application's key: nothing is stored,
 * and the code of one badge says nothing of another's. Moving the dates keeps the code already printed.
 *
 * A code that gives nothing is null, whatever the reason — unknown, not open yet, closed, replaced, its badge archived or
 * a draft, its last place taken —, so that an answer never tells a code that exists from one that does not.
 */
final readonly class ScanCodes
{
    public const int MIN_KEY_LENGTH = 32;

    /**
     * The cause of an award made by a scan.
     */
    public const string CAUSE = 'scan';

    private const string CONTEXT = "tilttek/badges scan\0";

    private const int CODE_LENGTH = 32;

    public function __construct(
        private Badges $badges,
        #[SensitiveParameter]
        private string $key,
        private ClockInterface $clock,
    ) {
        if (\strlen($key) < self::MIN_KEY_LENGTH) {
            throw InvalidBadge::because(\sprintf('The key of the scan codes is at least %d bytes: read it from the secrets vault.', self::MIN_KEY_LENGTH));
        }
    }

    /**
     * The code to print for a badge, 32 hexadecimal digits, whatever the date.
     *
     * @throws UnknownBadge
     * @throws InvalidBadge when the badge has no scan code
     */
    public function of(string $badge): string
    {
        $found = $this->badges->catalog()->get($badge);

        if (!$found->scan instanceof ScanWindow) {
            throw InvalidBadge::because(\sprintf('The badge "%s" has no scan code: give it the dates of one.', $badge));
        }

        return $this->code($found->code, $found->scan);
    }

    /**
     * The badge the code gives at this moment — now, unless another is given —, or null.
     */
    public function find(#[SensitiveParameter] string $code, ?DateTimeImmutable $at = null): ?Badge
    {
        $at ??= $this->clock->now();
        $found = null;

        // Every code is compared, so that the time taken says nothing of the badge found.
        foreach ($this->badges->catalog()->published() as $badge) {
            if ($badge->scan instanceof ScanWindow && hash_equals($this->code($badge->code, $badge->scan), $code) && $badge->scan->contains($at)) {
                $found = $badge;
            }
        }

        return $found;
    }

    /**
     * Gives the member the badge of the code, or the award they already hold; null when the code gives nothing.
     *
     * @param DateTimeImmutable|null $at when the code was scanned, for a visitor who created their account since; now when null
     */
    public function redeem(ResourceReference $member, #[SensitiveParameter] string $code, ?DateTimeImmutable $at = null): ?Scanned
    {
        $badge = $this->find($code, $at);

        if (!$badge instanceof Badge) {
            return null;
        }

        $first = !$this->badges->has($member, $badge->code);

        try {
            return new Scanned($badge, $this->badges->award($member, $badge->code, self::CAUSE), $first);
        } catch (LimitReached) {
            return null;
        }
    }

    private function code(string $badge, ScanWindow $window): string
    {
        return substr(hash_hmac('sha256', self::CONTEXT.$badge."\0".$window->revision, $this->key), 0, self::CODE_LENGTH);
    }
}
