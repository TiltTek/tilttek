<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Override;
use Twig\Environment;
use Twig\Error\SyntaxError;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Refuses a template that nests too many levels before it is compiled: `1+1+1…` is one level by operator, and PHP reads
 * the thousands of parentheses it compiles to for seconds, then stops on an error of its own.
 *
 * @internal
 */
final class DepthVisitor implements NodeVisitorInterface
{
    public const int MAX_DEPTH = 500;

    private int $depth = 0;

    #[Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        if (++$this->depth > self::MAX_DEPTH) {
            $this->depth = 0;

            throw new SyntaxError(\sprintf('a template nests at most %d levels of tags and expressions', self::MAX_DEPTH), $node->getTemplateLine(), $node->getSourceContext());
        }

        return $node;
    }

    #[Override]
    public function leaveNode(Node $node, Environment $env): Node
    {
        --$this->depth;

        return $node;
    }

    /**
     * Before every other visitor.
     */
    #[Override]
    public function getPriority(): int
    {
        return -10;
    }
}
