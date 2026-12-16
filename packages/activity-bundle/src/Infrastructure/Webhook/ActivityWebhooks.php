<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use Override;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Tilttek\Activity\Entry;
use Tilttek\Activity\JournalObserver;

/**
 * Puts on a Messenger bus, for each new entry, a `DeliverActivityWebhook` to each subscription that may be told of it:
 * route the message to an asynchronous transport, and the request that wrote the entry does not wait for the
 * receiver. The handler decides again, when it sends, what the subscription may be told.
 */
final readonly class ActivityWebhooks implements JournalObserver
{
    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    public function __construct(
        private MessageBusInterface $bus,
        private array $subscriptions,
        private ActivityWebhookEvents $events,
    ) {
    }

    #[Override]
    public function appended(Entry $entry): void
    {
        foreach ($this->subscriptions as $subscription) {
            if ($this->events->for($subscription, $entry) instanceof RemoteEvent) {
                $this->bus->dispatch(new DeliverActivityWebhook($subscription->name, $entry->position));
            }
        }
    }
}
