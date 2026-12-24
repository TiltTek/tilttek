<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;

/**
 * `GET /soundboard/{table}/subscription`: a new authorization cookie for a player already on a page, and the URL to
 * subscribe to. The application's `TableAccess` is asked again: a listener removed from the table since is refused.
 */
final readonly class SubscriptionController
{
    public function __construct(
        private SoundboardRemote $remote,
        private SoundboardSubscriptions $subscriptions,
    ) {
    }

    public function __invoke(string $table): JsonResponse
    {
        $response = new JsonResponse(['hub' => $this->subscriptions->subscribe(Routes::seat($this->remote, $table))]);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
