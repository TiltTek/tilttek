<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Scan;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The codes that gave nothing, counted per signed-in member, or per address for a visitor. Only those count: at an
 * event, a whole room scans the good code from one address.
 */
final readonly class ScanAttempts
{
    public function __construct(
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    /**
     * When the next code is read, if too many gave nothing; null when one may be read now.
     */
    public function blockedUntil(Request $request, ?ResourceReference $member): ?DateTimeImmutable
    {
        $limit = $this->of($request, $member)->consume(0);

        return 0 < $limit->getRemainingTokens() ? null : $limit->getRetryAfter();
    }

    public function failed(Request $request, ?ResourceReference $member): void
    {
        $this->of($request, $member)->consume();
    }

    private function of(Request $request, ?ResourceReference $member): LimiterInterface
    {
        return $this->limiter->create($member instanceof ResourceReference ? 'member '.$member->toString() : 'address '.$request->getClientIp());
    }
}
