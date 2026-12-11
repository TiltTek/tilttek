<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use Phil\Resource\ResourceReference;

/**
 * Whether a member agreed that a subscription's receiver learns of their gestures. The application answers from its
 * own record of consents; without an answer of its own, no member has agreed.
 */
interface WebhookConsent
{
    public function allows(ResourceReference $member, string $subscription): bool;
}
