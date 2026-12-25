<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

/**
 * How a step lays its paint, from the primer to the varnish.
 */
enum Technique: string
{
    case Primer = 'primer';
    case BaseCoat = 'base-coat';
    case Wash = 'wash';
    case Drybrush = 'drybrush';
    /** Thin, opaque coats that step from one shade to the next, each leaving some of the last in sight. */
    case Layer = 'layer';
    case Highlight = 'highlight';
    case Glaze = 'glaze';
    case Varnish = 'varnish';
}
