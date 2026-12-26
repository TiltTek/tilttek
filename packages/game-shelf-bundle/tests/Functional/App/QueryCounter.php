<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Functional\App;

use Closure;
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

    /** @var ?Closure(string): void told of each statement just before it runs */
    public ?Closure $before = null;

    /**
     * @param array<mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        if (\is_string($context['sql'] ?? null)) {
            $this->queries[] = $context['sql'];

            if ($this->before instanceof Closure) {
                ($this->before)($context['sql']);
            }
        }
    }
}
