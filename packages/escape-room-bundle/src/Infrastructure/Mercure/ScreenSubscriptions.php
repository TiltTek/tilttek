<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Mercure;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\ProtocolVersion;
use Tilttek\EscapeRoomBundle\Application\EscapeRoomTopics;

/**
 * The subscription of the current viewer to a game's moves: the authorization cookie of the current response is given
 * the game's topic of the current period, its token expires at the end of that period, and the URL to subscribe to on
 * the hub is returned. The screens renew it before then, through a request that asks the application again whether
 * the viewer may watch. Without a hub, there is no URL, and the screens read the game again at intervals.
 */
final readonly class ScreenSubscriptions
{
    public function __construct(
        private EscapeRoomTopics $topics,
        private ClockInterface $clock,
        private ?HubInterface $hub = null,
        private ?Authorization $authorization = null,
        private ?RequestStack $requests = null,
        private ?string $hubName = null,
    ) {
    }

    public function subscribe(string $game): ?string
    {
        if (!$this->hub instanceof HubInterface) {
            return null;
        }

        $now = $this->clock->now();
        $topic = $this->topics->topic($game, $now);
        $request = $this->requests?->getCurrentRequest();

        if ($this->authorization instanceof Authorization && $request instanceof Request) {
            $this->authorization->setCookie($request, [$topic], additionalClaims: ['exp' => $this->topics->expiresAt($now)], hub: $this->hubName);
        }

        $url = $this->hub->getPublicUrl();
        $parameter = ProtocolVersion::Legacy === $this->hub->getProtocolVersion() ? 'topic' : 'match';

        return $url.(str_contains($url, '?') ? '&' : '?').$parameter.'='.rawurlencode($topic);
    }

    /**
     * How many seconds the subscription given now lasts: the screens renew it then.
     */
    public function renewIn(): int
    {
        $now = $this->clock->now();

        return $this->topics->expiresAt($now)->getTimestamp() - $now->getTimestamp();
    }
}
