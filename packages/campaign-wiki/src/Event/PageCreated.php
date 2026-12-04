<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Event;

/**
 * A page was created.
 */
final readonly class PageCreated implements WikiEventInterface
{
    public function __construct(public string $page, public string $campaign)
    {
    }
}
