<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Sets\Event\SetCompleted;
use Tilttek\Sets\Event\TierReached;
use Tilttek\Sets\Reward;

/**
 * A dispatcher that writes down the completions of `tilttek/sets` it is told, as `set holder: rewards` or
 * `set/tier holder: rewards`.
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
            $this->told[] = \sprintf(
                '%s %s: %s',
                null === $completion->tier ? $completion->set : $completion->set.'/'.$completion->tier,
                $completion->holder->toString(),
                implode(', ', array_map(static fn (Reward $reward): string => \sprintf('%s %s %d', $reward->kind, $reward->reference, $reward->quantity), $event->rewards)),
            );
        }

        return $event;
    }
}
