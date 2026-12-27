<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Fixture;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * A logger that keeps its lines: the level, the message, then its context.
 */
final class MemoryLogger extends AbstractLogger
{
    /**
     * @var list<array{mixed, string, array<mixed>}>
     */
    public array $lines = [];

    /**
     * @param array<mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->lines[] = [$level, (string) $message, $context];
    }

    /**
     * The contexts of the lines, each as a text.
     *
     * @return list<string>
     */
    public function contexts(): array
    {
        return array_map(static fn (array $line): string => json_encode($line[2], \JSON_THROW_ON_ERROR), $this->lines);
    }
}
