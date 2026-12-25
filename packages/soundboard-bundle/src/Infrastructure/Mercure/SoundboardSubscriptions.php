<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Mercure;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\Exception\InvalidArgumentException;
use Symfony\Component\Mercure\Exception\RuntimeException;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\ProtocolVersion;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;

/**
 * The subscription of a seated listener to their table's soundboard: the authorization cookie of the current response
 * is given the table's topic — and that topic only —, and the URL to subscribe to on the hub is returned. Without a
 * hub, or when the cookie cannot be made for it, there is no URL: the player says it cannot hear the table live. The
 * second case is a setting of the hub to correct, logged as an error.
 */
final readonly class SoundboardSubscriptions
{
    public function __construct(
        private SoundboardTopics $topics,
        private ?HubInterface $hub = null,
        private ?Authorization $authorization = null,
        private ?RequestStack $requests = null,
        private ?string $hubName = null,
        private ?LoggerInterface $logger = null,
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
            try {
                $this->authorization->setCookie($request, [$topic], hub: $this->hubName);
            } catch (InvalidArgumentException|RuntimeException $exception) {
                $this->logger?->error('The soundboard of "{table}" is not live on "{host}", the authorization cookie of the Mercure hub cannot be made: {message} The hub needs a public URL on the domain of the page and a secret or a token factory.', [
                    'table' => $seat->table->toString(),
                    'host' => $request->getHost(),
                    'message' => $exception->getMessage(),
                    'exception' => $exception,
                ]);

                return null;
            }
        }

        $url = $this->hub->getPublicUrl();
        $parameter = ProtocolVersion::Legacy === $this->hub->getProtocolVersion() ? 'topic' : 'match';

        return $url.(str_contains($url, '?') ? '&' : '?').$parameter.'='.rawurlencode($topic);
    }
}
