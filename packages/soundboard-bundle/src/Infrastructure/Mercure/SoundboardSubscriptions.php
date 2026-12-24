<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Mercure;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\ProtocolVersion;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;

/**
 * The subscription of a seated listener to their table's soundboard: the authorization cookie of the current response
 * is given the table's topic — and that topic only —, and the URL to subscribe to on the hub is returned. Without a
 * hub, there is no URL: the player says it cannot hear the table live.
 */
final readonly class SoundboardSubscriptions
{
    public function __construct(
        private SoundboardTopics $topics,
        private ?HubInterface $hub = null,
        private ?Authorization $authorization = null,
        private ?RequestStack $requests = null,
        private ?string $hubName = null,
    ) {
    }

    public function subscribe(Seat $seat): ?string
    {
        if (!$this->hub instanceof HubInterface) {
            return null;
        }

        $topic = $this->topics->topic($seat->table);
        $request = $this->requests?->getCurrentRequest();

        if ($this->authorization instanceof Authorization && $request instanceof Request) {
            $this->authorization->setCookie($request, [$topic], hub: $this->hubName);
        }

        $url = $this->hub->getPublicUrl();
        $parameter = ProtocolVersion::Legacy === $this->hub->getProtocolVersion() ? 'topic' : 'match';

        return $url.(str_contains($url, '?') ? '&' : '?').$parameter.'='.rawurlencode($topic);
    }
}
