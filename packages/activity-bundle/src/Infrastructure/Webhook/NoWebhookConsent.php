<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use Override;
use Phil\Resource\ResourceReference;

/**
 * The answer until the application gives its own: no member agreed, so a subscription that asks for consent receives
 * nothing about a member.
 */
final readonly class NoWebhookConsent implements WebhookConsent
{
    #[Override]
    public function allows(ResourceReference $member, string $subscription): bool
    {
        return false;
    }
}
