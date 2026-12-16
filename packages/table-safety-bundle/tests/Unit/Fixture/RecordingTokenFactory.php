<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Fixture;

use Override;
use Symfony\Component\Mercure\Jwt\Grant;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;

/**
 * A token factory that writes the topics it grants as the token, and keeps the other claims of the last one.
 */
final class RecordingTokenFactory implements TokenFactoryInterface
{
    /** @var array<array-key, mixed> */
    public array $claims = [];

    /**
     * @param array<Grant>            $grants
     * @param array<array-key, mixed> $additionalClaims
     */
    #[Override]
    public function create(array $grants = [], array $additionalClaims = []): string
    {
        $this->claims = $additionalClaims;
        $topics = [];

        foreach ($grants as $grant) {
            foreach ($grant->topics as $topic) {
                $topics[] = \is_string($topic) ? $topic : '?';
            }
        }

        return implode(' ', $topics);
    }
}
