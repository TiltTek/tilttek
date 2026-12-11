<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use DateTimeInterface;
use Override;
use Phil\Resource\ResourceReference;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Messenger\SendWebhookMessage;
use Symfony\Component\Webhook\Subscriber;
use Tilttek\Activity\Entry;
use Tilttek\Activity\JournalObserver;

/**
 * Sends each new entry to the subscriptions that receive its verb, as a `SendWebhookMessage` of Symfony's Webhook
 * component on a Messenger bus: the component signs and posts it, out of the request when the message is routed to an
 * asynchronous transport.
 *
 * The body follows Standard Webhooks — `type`, `timestamp`, `data` — and holds identifiers only: the position, the
 * kind, the key, the member, the verb, the object, the quantity and the moment; never the context. A subscription that
 * asks for consent receives nothing about a member who has not agreed, and an object of the member kind is sent as
 * null unless that member agreed too. The members out of play are never sent, the journal telling no observer of them.
 */
final readonly class ActivityWebhooks implements JournalObserver
{
    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    public function __construct(
        private MessageBusInterface $bus,
        private array $subscriptions,
        private WebhookConsent $consent,
        private string $memberKind = 'member',
    ) {
    }

    #[Override]
    public function appended(Entry $entry): void
    {
        $activity = $entry->activity;

        foreach ($this->subscriptions as $subscription) {
            if (!$subscription->verbs->allows($activity->verb) || !$this->agreed($subscription, $activity->member)) {
                continue;
            }

            $object = $activity->object;

            if ($object instanceof ResourceReference && $this->memberKind === $object->key && !$this->agreed($subscription, $object)) {
                $object = null;
            }

            $type = 'activity.'.$entry->kind->value;
            $event = new RemoteEvent($type, 'activity-'.$entry->position, [
                'type' => $type,
                'timestamp' => $entry->at->format(DateTimeInterface::ATOM),
                'data' => [
                    'position' => $entry->position,
                    'kind' => $entry->kind->value,
                    'key' => $activity->key->value,
                    'member' => $activity->member->toString(),
                    'verb' => $activity->verb->value,
                    'object' => $object?->toString(),
                    'quantity' => $activity->quantity,
                    'occurred_at' => $activity->occurredAt->format(DateTimeInterface::ATOM),
                ],
            ]);

            $this->bus->dispatch(new SendWebhookMessage(new Subscriber($subscription->url, $subscription->secret), $event));
        }
    }

    private function agreed(WebhookSubscription $subscription, ResourceReference $member): bool
    {
        return !$subscription->consent || $this->consent->allows($member, $subscription->name);
    }
}
