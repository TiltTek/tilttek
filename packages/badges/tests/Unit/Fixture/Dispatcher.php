<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Sets\Event\SetCompleted;
use Tilttek\Sets\Event\TierReached;

/**
 * A dispatcher that writes down the completions of `tilttek/sets` it is told, as `set holder` or `set/tier holder`.
 */
final class Dispatcher implements EventDispatcherInterface
{
    /**
     * @var list<string>
     */
    public array $told = [];

    #[Override]
    public function dispatch(object $event): object
    {
        if ($event instanceof SetCompleted || $event instanceof TierReached) {
            $completion = $event->completion;
            $this->told[] = (null === $completion->tier ? $completion->set : $completion->set.'/'.$completion->tier).' '.$completion->holder->toString();
        }

        return $event;
    }
}
