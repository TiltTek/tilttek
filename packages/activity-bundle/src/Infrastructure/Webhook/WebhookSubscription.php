<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Webhook;

use InvalidArgumentException;
use Phil\Url\Exception\InvalidUrl;
use Phil\Url\Url;
use SensitiveParameter;
use Tilttek\Activity\Verbs;

/**
 * A receiver told of the gestures of chosen verbs: its name, its `https` address — read by phil/url as a browser reads
 * it, never an IP address nor a single name such as `metadata` —, the secret its deliveries are signed
 * with — or `phil_standard_webhooks.signing_keys`, when phil/standard-webhooks-bundle signs the Webhook component's
 * deliveries —, the verbs it receives, and whether each member must have agreed first.
 */
final readonly class WebhookSubscription
{
    public Verbs $verbs;

    /**
     * @param list<string> $verbs patterns such as `game.*`
     */
    public function __construct(
        public string $name,
        public string $url,
        #[SensitiveParameter]
        public string $secret,
        array $verbs,
        public bool $consent = true,
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $name)) {
            throw new InvalidArgumentException(\sprintf('"%s" is not a subscription name: 1 to 64 lower-case letters, digits, "_" or "-", starting with a letter.', $name));
        }

        try {
            $https = 'https' === Url::fromString($url)->scheme;
        } catch (InvalidUrl) {
            $https = false;
        }

        if (!$https) {
            throw new InvalidArgumentException(\sprintf('The subscription "%s" is sent to an https URL to a host name.', $name));
        }

        if ('' === $secret) {
            throw new InvalidArgumentException(\sprintf('The subscription "%s" needs a secret to sign its deliveries.', $name));
        }

        if ([] === $verbs) {
            throw new InvalidArgumentException(\sprintf('The subscription "%s" names the verbs it receives.', $name));
        }

        $this->verbs = Verbs::of($verbs);
    }
}
