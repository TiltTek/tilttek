<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Twig\Environment;
use Twig\Node\CheckToStringNode;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Expression\ArrowFunctionExpression;
use Twig\Node\Expression\Binary\EqualBinary;
use Twig\Node\Expression\Binary\GreaterBinary;
use Twig\Node\Expression\Binary\GreaterEqualBinary;
use Twig\Node\Expression\Binary\InBinary;
use Twig\Node\Expression\Binary\LessBinary;
use Twig\Node\Expression\Binary\LessEqualBinary;
use Twig\Node\Expression\Binary\NotEqualBinary;
use Twig\Node\Expression\Binary\NotInBinary;
use Twig\Node\Expression\Binary\NotSameAsBinary;
use Twig\Node\Expression\Binary\SameAsBinary;
use Twig\Node\Expression\Binary\SpaceshipBinary;
use Twig\Node\Expression\Test\SameasTest;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Bounds the work an expression does between two steps. Comparing two arrays, or checking for the sandbox the texts of
 * one, goes through all they hold, unfolded: a few hundred bytes of template make arrays that would take minutes. The
 * values of one side are counted, which bounds the comparison; of `in`, those of the array searched. An arrow function
 * checks the time at each turn.
 *
 * Added to the environment, not by `GeneratorExtension`, as `ReserveVisitor` is.
 *
 * @internal
 */
final class CompareVisitor implements NodeVisitorInterface
{
    #[Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    #[Override]
    public function leaveNode(Node $node, Environment $env): Node
    {
        $child = match (true) {
            $node instanceof CheckToStringNode => 'expr',
            $node instanceof EqualBinary, $node instanceof NotEqualBinary, $node instanceof LessBinary, $node instanceof LessEqualBinary,
            $node instanceof GreaterBinary, $node instanceof GreaterEqualBinary, $node instanceof SpaceshipBinary,
            $node instanceof SameAsBinary, $node instanceof NotSameAsBinary => 'left',
            $node instanceof InBinary, $node instanceof NotInBinary => 'right',
            $node instanceof SameasTest => 'node',
            $node instanceof ArrowFunctionExpression => 'expr',
            default => null,
        };

        if (null !== $child) {
            $expr = $node->getNode($child);

            // A node that two parents share is visited twice; what the sandbox checks is counted inside its check.
            if ($expr instanceof AbstractExpression && !$expr instanceof CompareNode && !$expr instanceof CheckToStringNode) {
                $node->setNode($child, new CompareNode($expr, 'expr' === $child && $node instanceof ArrowFunctionExpression));
            }
        }

        return $node;
    }

    /**
     * After the sandbox's own visitor, as `ReserveVisitor`.
     */
    #[Override]
    public function getPriority(): int
    {
        return 10;
    }
}
