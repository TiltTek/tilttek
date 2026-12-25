<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Tilttek\SessionSchedulerBundle\Application\Contract\FeedStore;

/**
 * The secret address of a member's calendar, which their calendar application reads without signing in. The secret is
 * shown once, when it is drawn; the database holds its digest, found by an index rather than compared here.
 */
final readonly class CalendarFeeds
{
    public function __construct(
        private FeedStore $store,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Draws a secret in place of the one the member had, which no longer opens anything.
     */
    public function issue(string $member): string
    {
        $secret = sodium_bin2base64(random_bytes(32), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        $this->store->keep($member, $this->digest($secret), $this->clock->now());

        return $secret;
    }

    public function revoke(string $member): void
    {
        $this->store->remove($member);
    }

    /**
     * When the member's secret was drawn, or null when they have none.
     */
    public function givenAt(string $member): ?DateTimeImmutable
    {
        return $this->store->givenAt($member);
    }

    public function memberOf(#[SensitiveParameter] string $secret): ?string
    {
        return 1 === preg_match('/^[A-Za-z0-9_-]{43}$/D', $secret) ? $this->store->memberOf($this->digest($secret)) : null;
    }

    private function digest(#[SensitiveParameter] string $secret): string
    {
        return hash('sha256', $secret);
    }
}
