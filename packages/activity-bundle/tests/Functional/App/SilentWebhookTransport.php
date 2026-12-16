<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Functional\App;

use Override;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Server\TransportInterface;
use Symfony\Component\Webhook\Subscriber;

/**
 * The Webhook component's transport in the test application: it posts nothing, and the traceable transport that
 * decorates it in the test environment keeps what was sent.
 */
final class SilentWebhookTransport implements TransportInterface
{
    #[Override]
    public function send(Subscriber $subscriber, RemoteEvent $event): void
    {
    }
}
