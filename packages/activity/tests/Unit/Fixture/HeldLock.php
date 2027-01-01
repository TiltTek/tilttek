<?php

declare(strict_types=1);

namespace Tilttek\Activity\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\Activity\Contract\ProjectionLock;

/**
 * A lock in the process, which writes down what is asked of it.
 */
final class HeldLock implements ProjectionLock
{
    /**
     * @var array<string, true>
     */
    public array $held = [];

    /**
     * @var list<string>
     */
    public array $told = [];

    /**
     * @param (Closure(string): void)|null $beforeRelease what happens elsewhere once the work is done, the lock still held
     */
    public function __construct(
        public ?Closure $beforeRelease = null,
    ) {
    }

    #[Override]
    public function hold(string $projection, bool $wait, Closure $work): ?int
    {
        $this->told[] = $wait ? 'wait' : 'try';

        if (isset($this->held[$projection])) {
            if (!$wait) {
                return null;
            }

            // The other run ends while this one waits.
            unset($this->held[$projection]);
        }

        $this->held[$projection] = true;

        try {
            $applied = $work(function (): void {
                $this->told[] = 'refresh';
            });
            $beforeRelease = $this->beforeRelease;
            $this->beforeRelease = null;

            if ($beforeRelease instanceof Closure) {
                $beforeRelease($projection);
            }

            return $applied;
        } finally {
            unset($this->held[$projection]);
            $this->told[] = 'release';
        }
    }
}
