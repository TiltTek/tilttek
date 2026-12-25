<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * What was logged, message and context.
 */
final class Log extends AbstractLogger
{
    /** @var list<array{string, array<mixed>}> */
    public array $lines = [];

    /**
     * @param array<mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->lines[] = [(string) $message, $context];
    }
}
