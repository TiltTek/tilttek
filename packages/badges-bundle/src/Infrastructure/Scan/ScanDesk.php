<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Scan;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Tilttek\Badges\ScanCodes;
use Tilttek\Badges\Scanned;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;

/**
 * Gives a member the badge of a code, and tells the application of it with `BadgeAwarded`. For a visitor, the session
 * keeps the code and the moment they asked for its badge, until `claim()` gives it to the account they signed in to or
 * created: the dates of the code are checked against that moment, not against the sign-in's.
 */
final readonly class ScanDesk
{
    public const string SESSION_KEY = '_tilttek_badges.scan';

    public function __construct(
        private ScanCodes $codes,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {
    }

    public function redeem(ResourceReference $member, #[SensitiveParameter] string $code, ?DateTimeImmutable $at = null): ?Scanned
    {
        $scanned = $this->codes->redeem($member, $code, $at);

        if (true === $scanned?->first) {
            $this->dispatcher->dispatch(new BadgeAwarded($scanned->award, $scanned->badge));
        }

        return $scanned;
    }

    public function keep(SessionInterface $session, #[SensitiveParameter] string $code): void
    {
        $session->set(self::SESSION_KEY, ['code' => $code, 'at' => $this->clock->now()->getTimestamp()]);
    }

    /**
     * Gives the member the badge the session keeps, once; null when it keeps none, or when its code gives nothing.
     */
    public function claim(SessionInterface $session, ResourceReference $member): ?Scanned
    {
        $kept = $session->get(self::SESSION_KEY);

        if (!\is_array($kept) || !\is_string($kept['code'] ?? null) || !\is_int($kept['at'] ?? null)) {
            return null;
        }

        $scanned = $this->redeem($member, $kept['code'], DateTimeImmutable::createFromTimestamp($kept['at']));
        $session->remove(self::SESSION_KEY);

        return $scanned;
    }
}
