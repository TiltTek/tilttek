<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Tilttek\Generator\Definition\Entry;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The generator's functions and filters, in the Twig environment of its templates only: `replace` and `join` take the
 * place of Twig's own, bounded; and the steps a template counts at each turn of a loop and after each assignment, and the memory it
 * reserves before each copy.
 *
 * @internal
 */
final class GeneratorExtension extends AbstractExtension
{
    /**
     * The bytes a value takes in the copy of an array, its key and the room PHP leaves for more included.
     */
    private const int ARRAY_VALUE = 40;

    public function __construct(private readonly Producer $producer)
    {
    }

    /**
     * Called by the compiled templates at each step (see `StepNode`).
     */
    public function step(): void
    {
        $this->producer->step();
    }

    /**
     * Called by the compiled templates before a value is copied (see `ReserveVisitor`).
     *
     * @param int $factor how many times the bytes of a text the copy may take
     */
    public function reserve(mixed $value, int $factor): mixed
    {
        $this->producer->reserve(self::copyBytes($value, $factor));

        return $value;
    }

    /**
     * Called by the compiled templates before a value is gone through (see `CompareVisitor`).
     *
     * @param bool $turn whether the value is given at a turn of an arrow function
     */
    public function compared(mixed $value, bool $turn): mixed
    {
        $this->producer->compared($value, $turn);

        return $value;
    }

    /**
     * The most bytes a copy of this value takes; a number, a boolean and null take none worth counting.
     */
    public static function copyBytes(mixed $value, int $factor): int
    {
        return match (true) {
            \is_string($value), $value instanceof Entry => $factor * \strlen((string) $value),
            \is_array($value) => self::ARRAY_VALUE * \count($value),
            default => 0,
        };
    }

    #[Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('pick', $this->producer->pick(...)),
            new TwigFunction('generate', $this->producer->generate(...)),
            new TwigFunction('roll', $this->producer->roll(...)),
            new TwigFunction('between', $this->producer->between(...)),
        ];
    }

    #[Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('upper_first', $this->producer->upperFirst(...)),
            new TwigFilter('elide', $this->producer->elide(...)),
            new TwigFilter('article', $this->producer->article(...)),
            new TwigFilter('agree', $this->producer->agree(...)),
            new TwigFilter('plural', $this->producer->plural(...)),
            new TwigFilter('replace', $this->producer->replace(...)),
            new TwigFilter('join', $this->producer->join(...)),
        ];
    }

    #[Override]
    public function getNodeVisitors(): array
    {
        return [new StepVisitor()];
    }
}
