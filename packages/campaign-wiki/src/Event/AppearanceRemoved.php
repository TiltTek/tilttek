<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Event;

/**
 * An appearance of a page was taken back.
 */
final readonly class AppearanceRemoved implements WikiEventInterface
{
    public function __construct(public string $page, public string $campaign, public string $kind, public string $reference)
    {
    }
}
