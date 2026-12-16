<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use DateTimeInterface;
use Phil\Resource\ResourceReference;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Tilttek\Activity\Contract\OutOfPlay;
use Tilttek\Activity\Entry;

/**
 * What a subscription may be told of an entry, as the event its receiver gets, or nothing.
 *
 * The body follows Standard Webhooks — `type`, `timestamp`, `data` — and holds identifiers only: the position, the
 * kind, the key, the member, the verb, the object, the quantity and the moment; never the context. A subscription that
 * asks for consent is told nothing about a member who has not agreed, and an object of the member kind is sent as
 * null unless that member agreed too. A member out of play is never sent, neither as the author nor as the object.
 */
final readonly class ActivityWebhookEvents
{
    public function __construct(
        private WebhookConsent $consent,
        private string $memberKind = 'member',
        private ?OutOfPlay $outOfPlay = null,
    ) {
    }

    public function for(WebhookSubscription $subscription, Entry $entry): ?RemoteEvent
    {
        $activity = $entry->activity;

        if (!$subscription->verbs->allows($activity->verb) || $this->outOfPlay($activity->member) || !$this->agreed($subscription, $activity->member)) {
            return null;
        }

        $object = $activity->object;

        if ($object instanceof ResourceReference && $this->memberKind === $object->key && ($this->outOfPlay($object) || !$this->agreed($subscription, $object))) {
            $object = null;
        }

        $type = 'activity.'.$entry->kind->value;

        return new RemoteEvent($type, 'activity-'.$entry->position, [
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
    }

    private function agreed(WebhookSubscription $subscription, ResourceReference $member): bool
    {
        return !$subscription->consent || $this->consent->allows($member, $subscription->name);
    }

    private function outOfPlay(ResourceReference $member): bool
    {
        return $this->outOfPlay?->excludes($member) ?? false;
    }
}
