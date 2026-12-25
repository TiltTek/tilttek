<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Internal\Guard;

/**
 * One step of a recipe: a technique, the paint or the mix it lays, what to do, and the tool and the photo when there
 * are some. The alternatives are the other paints and mixes the author has tried for the step; nothing else stands in
 * for it.
 */
final readonly class Step
{
    public const int MAX_INSTRUCTION_BYTES = 2_000;

    public const int MAX_TOOL_BYTES = 100;

    public const int MAX_ALTERNATIVES = 5;

    /** What to do, and where on the model, on one line or several, separated by "\n". */
    public string $instruction;

    public ?string $tool;

    /**
     * @param string          $instruction  what to do, on one line or several; a "\r\n" is kept as "\n"
     * @param string|null     $tool         the brush, the sponge or the airbrush, when it matters
     * @param list<Paint|Mix> $alternatives the other paints and mixes the author vouches for in this step
     *
     * @throws InvalidRecipe when a text is out of its shape, the alternatives are more than 5, or a choice repeats
     */
    public function __construct(
        public Technique $technique,
        public Paint|Mix $paint,
        string $instruction,
        ?string $tool = null,
        public array $alternatives = [],
        public ?Photo $photo = null,
    ) {
        $this->instruction = Guard::lines($instruction, self::MAX_INSTRUCTION_BYTES, 'The instruction of a step');
        $this->tool = null === $tool ? null : Guard::text($tool, self::MAX_TOOL_BYTES, 'The tool of a step');
        Guard::range(\count($alternatives), 0, self::MAX_ALTERNATIVES, 'The alternatives of a step');
        $keys = array_map(static fn (Paint|Mix $choice): string => $choice->key, $this->choices());

        if (array_unique($keys) !== $keys) {
            throw InvalidRecipe::because('A step names each paint or mix once, its alternatives included.');
        }
    }

    /**
     * What the step may be painted with: its paint or its mix, then its alternatives.
     *
     * @return list<Paint|Mix>
     */
    public function choices(): array
    {
        return [$this->paint, ...$this->alternatives];
    }

    /**
     * Every paint the step names, those of its mixes included, each once.
     *
     * @return list<Paint>
     */
    public function paints(): array
    {
        $paints = [];

        foreach ($this->choices() as $choice) {
            foreach ($choice instanceof Mix ? $choice->paints() : [$choice] as $paint) {
                $paints[$paint->key] ??= $paint;
            }
        }

        return array_values($paints);
    }

    public function withoutPhoto(): self
    {
        return new self($this->technique, $this->paint, $this->instruction, $this->tool, $this->alternatives);
    }
}
