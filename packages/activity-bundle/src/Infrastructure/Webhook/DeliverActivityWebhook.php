<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

/**
 * The intention to tell a subscription of an entry, put on the Messenger bus when the entry is written. It names the
 * subscription and the entry's position, nothing else: no secret and no member travels with the queued message, and
 * what may be sent is decided again when it is handled.
 */
final readonly class DeliverActivityWebhook
{
    public function __construct(
        public string $subscription,
        public int $position,
    ) {
    }
}
