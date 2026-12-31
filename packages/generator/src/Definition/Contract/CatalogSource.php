<?php

declare(strict_types=1);

namespace Tilttek\Generator\Definition\Contract;

use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Definition\EntryList;
use Tilttek\Generator\Definition\GeneratorDefinition;

/**
 * Where a catalog reads its lists and generators one by one, when they are asked for (see `Catalog::onDemand()`).
 */
interface CatalogSource
{
    public function hasList(string $name): bool;

    public function hasGenerator(string $name): bool;

    /**
     * The list of this name, or null when there is none.
     */
    public function list(string $name): ?EntryList;

    /**
     * The generator of this name, or null when there is none.
     */
    public function generator(string $name): ?GeneratorDefinition;

    /**
     * Every list and generator at once.
     */
    public function all(): Catalog;
}
