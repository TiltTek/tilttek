<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

/**
 * A link drawn in a graph, with the attitude it had at the moment the graph shows.
 *
 * The link is whole, its history, its notes and its secrets included: {@see Graph::elements()} leaves them out, and a
 * page for players shows no more than it does.
 */
final readonly class Edge
{
    public function __construct(public Relationship $relationship, public Attitude $attitude)
    {
    }
}
