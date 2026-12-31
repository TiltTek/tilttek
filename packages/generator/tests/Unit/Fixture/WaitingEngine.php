<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Fixture;

use Override;
use Random\Engine;

/**
 * An engine that sleeps before it gives a number: a draw that waits without computing, as on a busy machine.
 */
final readonly class WaitingEngine implements Engine
{
    public function __construct(private int $milliseconds)
    {
    }

    #[Override]
    public function generate(): string
    {
        usleep($this->milliseconds * 1000);

        return str_repeat("\0", 8);
    }
}
