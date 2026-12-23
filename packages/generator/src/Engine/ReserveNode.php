<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Expression\AbstractExpression;

/**
 * A value of a template that an operator, a filter or the output is about to copy: the generator checks that the copy
 * fits in its limits of memory, and gives the value back unchanged.
 *
 * @internal
 */
#[YieldReady]
final class ReserveNode extends AbstractExpression
{
    /**
     * @param int $factor how many times the bytes of a text the copy may take
     */
    public function __construct(AbstractExpression $expr, int $factor)
    {
        parent::__construct(['expr' => $expr], ['factor' => $factor], $expr->getTemplateLine());
    }

    #[Override]
    public function compile(Compiler $compiler): void
    {
        $compiler
            ->raw('$this->extensions[')->string(GeneratorExtension::class)->raw(']->reserve(')
            ->subcompile($this->getNode('expr'))
            ->raw(', ')->repr($this->getAttribute('factor'))->raw(')');
    }
}
