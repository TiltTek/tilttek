<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional\App;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * What the logging middleware of Doctrine DBAL writes to: it keeps the statements executed, not the connections opened.
 */
final class QueryCounter extends AbstractLogger
{
    /** @var list<string> */
    public array $queries = [];

    /**
     * @param array<mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        if (\is_string($context['sql'] ?? null)) {
            $this->queries[] = $context['sql'];
        }
    }
}
