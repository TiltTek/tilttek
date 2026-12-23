<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Twig\Environment;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Expression\Binary\AddBinary;
use Twig\Node\Expression\Binary\ConcatBinary;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Expression\Unary\SpreadUnary;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Checks the memory before each copy an expression makes — a concatenation, a union or a spread of arrays, a filter
 * that rewrites a text, an output —, which no step sees until the expression is over.
 *
 * Added to the environment, not by `GeneratorExtension`: Twig then counts its class in the names of the compiled
 * templates, and a cache directory filled without these checks is not read again.
 *
 * @internal
 */
final class ReserveVisitor implements NodeVisitorInterface
{
    /**
     * The filters that make a new text of theirs, `replace` and `join` apart, which measure the text they make.
     */
    private const array FILTERS = ['capitalize', 'title', 'upper', 'lower', 'trim', 'slice', 'upper_first', 'elide', 'article', 'agree', 'plural'];

    /**
     * The most a change of case multiplies the bytes of a text by: `ΐ`, of two bytes, is six in capitals.
     */
    private const int FILTER_FACTOR = 3;

    #[Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    #[Override]
    public function leaveNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ConcatBinary || $node instanceof AddBinary) {
            $this->reserve($node, 'left');
            $this->reserve($node, 'right');
        } elseif ($node instanceof PrintNode) {
            $this->reserve($node, 'expr');
        } elseif ($node instanceof SpreadUnary) {
            $this->reserve($node, 'node');
        } elseif ($node instanceof FilterExpression && \in_array($node->getAttribute('name'), self::FILTERS, true)) {
            $this->reserve($node, 'node', self::FILTER_FACTOR);
        }

        return $node;
    }

    /**
     * After the sandbox's own visitor, so that the sandbox has checked an object before its text is measured.
     */
    #[Override]
    public function getPriority(): int
    {
        return 10;
    }

    private function reserve(Node $node, string $name, int $factor = 1): void
    {
        $expr = $node->getNode($name);

        // A node that two parents share is visited twice; an expression compiled to `yield from` has no value to give.
        if (!$expr instanceof AbstractExpression || $expr instanceof ConstantExpression || $expr instanceof ReserveNode || $expr->isGenerator()) {
            return;
        }

        $node->setNode($name, new ReserveNode($expr, $factor));
    }
}
