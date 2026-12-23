<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Mercure;

use Override;
use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\Exception\RuntimeException;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Tilttek\SoundboardBundle\Application\Contract\CuePublisher;
use Tilttek\SoundboardBundle\Application\PlayerCue;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;

/**
 * Pushes each cue to the private topic of its table on a Mercure hub, as the JSON of `PlayerCue::toArray()`: only the
 * listeners the application authorized for that topic receive it. A hub that cannot be reached is logged and does not
 * fail the remote control; without a hub, nothing is pushed.
 */
final readonly class MercureCuePublisher implements CuePublisher
{
    public function __construct(
        private ?HubInterface $hub,
        private SoundboardTopics $topics,
        private ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function publish(ResourceReference $table, PlayerCue $cue): void
    {
        if (!$this->hub instanceof HubInterface) {
            return;
        }

        try {
            $this->hub->publish(new Update($this->topics->topic($table), json_encode($cue->toArray(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE), true));
        } catch (RuntimeException $runtimeException) {
            $this->logger?->warning('The {action} cue of the soundboard of "{table}" could not be pushed to Mercure: {message}', [
                'action' => $cue->action->value,
                'table' => $table->toString(),
                'message' => $runtimeException->getMessage(),
                'exception' => $runtimeException,
            ]);
        }
    }
}
