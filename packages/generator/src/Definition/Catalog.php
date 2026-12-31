<?php

declare(strict_types=1);

namespace Tilttek\Generator\Definition;

use Tilttek\Generator\Definition\Contract\CatalogSource;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Exception\UnknownGenerator;
use Tilttek\Generator\Exception\UnknownList;

/**
 * The lists and the generators of an application, by name: all given at once, or read from a source when they are asked
 * for.
 */
final readonly class Catalog
{
    /**
     * @var array<string, EntryList>
     */
    private array $lists;

    /**
     * @var array<string, GeneratorDefinition>
     */
    private array $generators;

    /**
     * @param list<EntryList>           $lists
     * @param list<GeneratorDefinition> $generators
     * @param ?CatalogSource            $source     read instead of the lists and the generators, when it is given
     */
    public function __construct(array $lists = [], array $generators = [], private ?CatalogSource $source = null)
    {
        $byName = [];

        foreach ($lists as $list) {
            if (isset($byName[$list->name])) {
                throw InvalidDefinition::at($list->name, 'two lists have this name');
            }

            $byName[$list->name] = $list;
        }

        $this->lists = $byName;
        $byName = [];

        foreach ($generators as $generator) {
            if (isset($byName[$generator->name])) {
                throw InvalidDefinition::at($generator->name, 'two generators have this name');
            }

            $byName[$generator->name] = $generator;
        }

        $this->generators = $byName;
    }

    /**
     * A catalog that reads each list and each generator from the source when it is asked for, each time it is; only
     * `lists()` and `generators()` read them all.
     */
    public static function onDemand(CatalogSource $source): self
    {
        return new self(source: $source);
    }

    public function hasList(string $name): bool
    {
        return $this->source instanceof CatalogSource ? $this->source->hasList($name) : isset($this->lists[$name]);
    }

    public function list(string $name): EntryList
    {
        return ($this->source instanceof CatalogSource ? $this->source->list($name) : $this->lists[$name] ?? null) ?? throw UnknownList::named($name);
    }

    public function hasGenerator(string $name): bool
    {
        return $this->source instanceof CatalogSource ? $this->source->hasGenerator($name) : isset($this->generators[$name]);
    }

    public function generator(string $name): GeneratorDefinition
    {
        return ($this->source instanceof CatalogSource ? $this->source->generator($name) : $this->generators[$name] ?? null) ?? throw UnknownGenerator::named($name);
    }

    /**
     * @return array<string, EntryList>
     */
    public function lists(): array
    {
        return $this->source?->all()->lists() ?? $this->lists;
    }

    /**
     * @return array<string, GeneratorDefinition>
     */
    public function generators(): array
    {
        return $this->source?->all()->generators() ?? $this->generators;
    }
}
