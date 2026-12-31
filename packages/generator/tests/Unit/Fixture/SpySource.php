<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Fixture;

use Override;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Definition\Contract\CatalogSource;
use Tilttek\Generator\Definition\EntryList;
use Tilttek\Generator\Definition\GeneratorDefinition;

/**
 * A source that remembers what it was asked to read; each reading costs memory it keeps, and runs the work given.
 */
final class SpySource implements CatalogSource
{
    /**
     * @var list<string>
     */
    public array $read = [];

    /**
     * @var list<string>
     */
    public array $kept = [];

    public function __construct(private readonly Catalog $catalog, private readonly int $bytes = 0)
    {
    }

    #[Override]
    public function hasList(string $name): bool
    {
        return $this->catalog->hasList($name);
    }

    #[Override]
    public function hasGenerator(string $name): bool
    {
        return $this->catalog->hasGenerator($name);
    }

    #[Override]
    public function list(string $name): ?EntryList
    {
        $this->note('list '.$name);

        return $this->catalog->hasList($name) ? $this->catalog->list($name) : null;
    }

    #[Override]
    public function generator(string $name): ?GeneratorDefinition
    {
        $this->note('generator '.$name);

        return $this->catalog->hasGenerator($name) ? $this->catalog->generator($name) : null;
    }

    #[Override]
    public function all(): Catalog
    {
        $this->note('all');

        return $this->catalog;
    }

    private function note(string $read): void
    {
        $this->read[] = $read;
        $this->kept[] = str_repeat('x', $this->bytes);
    }
}
