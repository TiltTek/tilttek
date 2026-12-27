<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional\App;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * The messages of the levels that call for somebody.
 */
final class Log extends AbstractLogger
{
    /** @var list<string> */
    public array $lines = [];

    /** @var list<array<mixed>> */
    public array $contexts = [];

    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        if (\in_array($level, ['critical', 'error'], true)) {
            $this->lines[] = $level.': '.$message;
            $this->contexts[] = $context;
        }
    }
}
