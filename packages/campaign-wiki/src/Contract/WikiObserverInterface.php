<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Contract;

use Tilttek\CampaignWiki\Event\WikiEventInterface;

/**
 * Told of each fact once it is kept, by identifiers only.
 */
interface WikiObserverInterface
{
    public function notify(WikiEventInterface $event): void;
}
