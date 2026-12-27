<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;

/**
 * A listener of the application: it keeps what it is told, then fails when asked to.
 */
final class Listener implements EventDispatcherInterface
{
    /** @var list<object> */
    public array $told = [];

    public bool $fails = false;

    #[Override]
    public function dispatch(object $event): object
    {
        $this->told[] = $event;

        return $this->fails ? throw new RuntimeException('The listener is down.') : $event;
    }

    /**
     * The short names of the events told since the last call.
     *
     * @phpstan-impure
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = array_map(static fn (object $event): string => substr((string) strrchr($event::class, '\\'), 1), $this->told);
        $this->told = [];

        return $names;
    }
}
