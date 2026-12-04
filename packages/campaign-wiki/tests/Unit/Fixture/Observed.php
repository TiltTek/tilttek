<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit\Fixture;

use Override;
use Tilttek\CampaignWiki\Contract\WikiObserverInterface;
use Tilttek\CampaignWiki\Event\WikiEventInterface;

/**
 * An observer that keeps the events it is told, in order.
 */
final class Observed implements WikiObserverInterface
{
    /** @var list<WikiEventInterface> */
    public array $events = [];

    #[Override]
    public function notify(WikiEventInterface $event): void
    {
        $this->events[] = $event;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
