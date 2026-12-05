<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit\Fixture;

use Override;
use Tilttek\GmScreen\Contract\ConditionIndex;
use Tilttek\GmScreen\Contract\TableIndex;

/**
 * An index of the tests: the entries it is given, which a test may take away, and the entries it was asked about.
 */
final class Index implements TableIndex, ConditionIndex
{
    /** @var array<string, true> */
    private array $entries;

    /** @var list<string> */
    public array $asked = [];

    public function __construct(string ...$entries)
    {
        $this->entries = array_fill_keys($entries, true);
    }

    #[Override]
    public function has(string $key): bool
    {
        $this->asked[] = $key;

        return isset($this->entries[$key]);
    }

    public function forget(string $entry): void
    {
        unset($this->entries[$entry]);
    }
}
