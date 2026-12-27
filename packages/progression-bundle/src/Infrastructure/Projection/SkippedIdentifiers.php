<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Projection;

use Phil\Resource\ResourceReference;
use Psr\Log\LoggerInterface;

/**
 * Logs what the projection skipped of an identifier that differs by final spaces only from one already kept.
 */
final readonly class SkippedIdentifiers
{
    public function __construct(
        private string $projection,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param string $kept what the other identifier already has, such as `the streak "daily"`
     */
    public function log(ResourceReference $identifier, string $kept): void
    {
        $this->logger?->error('The projection "{projection}" skipped {kept} of "{identifier}": this identifier differs by final spaces only from one that already has it. Correct one of the two, then rebuild the projection.', [
            'projection' => $this->projection,
            'identifier' => $identifier->toString(),
            'kept' => $kept,
        ]);
    }
}
