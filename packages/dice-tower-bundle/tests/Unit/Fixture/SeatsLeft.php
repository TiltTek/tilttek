<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

/**
 * An event of the application: someone left these tables.
 */
final readonly class SeatsLeft
{
    /** @var list<string> */
    public array $tables;

    public function __construct(string ...$tables)
    {
        $this->tables = array_values($tables);
    }
}
