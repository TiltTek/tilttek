<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use JsonSerializable;
use Override;

/**
 * The links around one party, or of a whole campaign, as one reader may see them: the parties and the links between
 * them. Every link joins two parties of the graph.
 */
final readonly class Graph implements JsonSerializable
{
    /**
     * @param Party|null         $root      the party the graph starts from; null for the graph of a campaign
     * @param list<Party>        $parties   the root first, then by distance from it; in the order they were first kept
     *                                      without a root
     * @param array<string, int> $distances how many links away from the root each party is, by identifier; empty without
     *                                      a root
     * @param list<Edge>         $edges
     * @param bool               $truncated whether parties were left out to keep the graph within its limit
     */
    public function __construct(
        public ?Party $root,
        public array $parties,
        private array $distances,
        public array $edges,
        public bool $truncated,
    ) {
    }

    public function has(string $party): bool
    {
        return array_any($this->parties, static fn (Party $kept): bool => $kept->id === $party);
    }

    /** How many links away from the root the party is; null when it is not in the graph, or the graph has no root. */
    public function distance(string $party): ?int
    {
        return $this->distances[$party] ?? null;
    }

    /**
     * The elements of a Cytoscape.js graph: a node per party, an edge per link. Identifiers are prefixed, "party:" and
     * "relationship:", because Cytoscape.js keeps nodes and edges in one namespace. The distance of a node is left out when the
     * graph has no root.
     *
     * @return array{nodes: list<array{data: array{id: string, label: string, kind: string, distance?: int}}>, edges: list<array{data: array{id: string, source: string, target: string, label: string, standing: int, mutual: bool}}>}
     */
    public function elements(): array
    {
        $nodes = [];

        foreach ($this->parties as $party) {
            $data = ['id' => 'party:'.$party->id, 'label' => $party->name, 'kind' => $party->kind->value];

            if (isset($this->distances[$party->id])) {
                $data['distance'] = $this->distances[$party->id];
            }

            $nodes[] = ['data' => $data];
        }

        $edges = [];

        foreach ($this->edges as $edge) {
            $relationship = $edge->relationship;
            $edges[] = ['data' => [
                'id' => 'relationship:'.$relationship->id,
                'source' => 'party:'.$relationship->from,
                'target' => 'party:'.$relationship->to,
                'label' => $edge->attitude->label,
                'standing' => $edge->attitude->standing,
                'mutual' => Direction::Mutual === $relationship->direction,
            ]];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * @return array{nodes: list<array{data: array{id: string, label: string, kind: string, distance?: int}}>, edges: list<array{data: array{id: string, source: string, target: string, label: string, standing: int, mutual: bool}}>}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return $this->elements();
    }
}
