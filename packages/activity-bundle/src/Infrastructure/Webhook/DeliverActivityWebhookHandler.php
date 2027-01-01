<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Server\TransportInterface;
use Symfony\Component\Webhook\Subscriber;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Log\ActivityLog;

/**
 * Sends a delivery just before it leaves, through the Webhook component's transport, which signs and posts it: the
 * entry is read again from the journal and the consents asked again, so a member who withdrew their consent, was
 * taken out of play or was erased while the message waited is not sent. A subscription no longer configured is sent
 * nothing either. An entry the journal cannot read yet — its transaction not committed, or a gap below it awaited —
 * makes the message fail, for Messenger to retry it; so does an entry erased at the very end of the journal, which
 * looks the same: the retries are the transport's `max_retries`, never forced, since that entry will not come back.
 */
final readonly class DeliverActivityWebhookHandler
{
    /**
     * @var array<string, WebhookSubscription>
     */
    private array $subscriptions;

    /**
     * @param iterable<WebhookSubscription> $subscriptions
     * @param int                           $retryDelay    how long a delivery not readable yet waits before its retry,
     *                                                     in milliseconds
     */
    public function __construct(
        private ActivityLog $log,
        iterable $subscriptions,
        private ActivityWebhookEvents $events,
        private TransportInterface $transport,
        private int $retryDelay = 10_000,
    ) {
        $byName = [];

        foreach ($subscriptions as $subscription) {
            $byName[$subscription->name] = $subscription;
        }

        $this->subscriptions = $byName;
    }

    public function __invoke(DeliverActivityWebhook $delivery): void
    {
        $subscription = $this->subscriptions[$delivery->subscription] ?? null;

        if (null === $subscription || $delivery->position < 1) {
            return;
        }

        if ($delivery->position > $this->log->lastPosition()) {
            throw new RecoverableMessageHandlingException(\sprintf('The entry at position %d cannot be read yet.', $delivery->position), retryDelay: $this->retryDelay, forceRetry: false);
        }

        // The first entry from the position on; a later one means the entry at the position was erased.
        foreach ($this->log->read($delivery->position - 1, 1, Filter::all()) as $entry) {
            $event = $entry->position === $delivery->position ? $this->events->for($subscription, $entry) : null;

            if ($event instanceof RemoteEvent) {
                $this->transport->send(new Subscriber($subscription->url, $subscription->secret), $event);
            }
        }
    }
}
