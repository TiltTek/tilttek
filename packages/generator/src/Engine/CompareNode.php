<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Expression\AbstractExpression;

/**
 * A value of a template that an operator is about to go through, or that an arrow function gives at each turn: the
 * generator counts what an array holds, checks the time, and gives the value back unchanged.
 *
 * @internal
 */
#[YieldReady]
final class CompareNode extends AbstractExpression
{
    /**
     * @param bool $turn whether the value is given at a turn of an arrow function, each of which checks the time
     */
    public function __construct(AbstractExpression $expr, bool $turn)
    {
        parent::__construct(['expr' => $expr], ['turn' => $turn], $expr->getTemplateLine());
    }

    #[Override]
    public function compile(Compiler $compiler): void
    {
        $compiler
            ->raw('$this->extensions[')->string(GeneratorExtension::class)->raw(']->compared(')
            ->subcompile($this->getNode('expr'))
            ->raw(', ')->repr($this->getAttribute('turn'))->raw(')');
    }
}
