<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Scan;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\ScanCodes;
use Tilttek\BadgesBundle\Infrastructure\Http\ScanController;
use Twig\Attribute\AsTwigFunction;

/**
 * The address the QR code of a badge holds. Whoever reads it can have the badge: show it to those who hand it out only.
 */
final readonly class ScanLinks
{
    public function __construct(
        private ScanCodes $codes,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @throws UnknownBadge
     * @throws InvalidBadge when the badge has no scan code
     */
    #[AsTwigFunction('tilttek_badges_scan_url')]
    public function url(string $badge): string
    {
        return $this->urls->generate(ScanController::SCREEN, ['code' => $this->codes->of($badge)], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
