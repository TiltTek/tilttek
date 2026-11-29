<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Benchmark;

use DateTimeImmutable;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Perspective;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

/**
 * What a page of a long campaign does: read the snapshot of a character — 2 000 secrets, half of them revealed to six
 * characters, every player or every character — and filter 1 000 entries of its journal and its search results, each
 * requiring up to three secrets.
 */
final readonly class KnowledgeBench
{
    private Knowledge $knowledge;

    private KnowledgeSnapshot $snapshot;

    /** @var list<list<string>> the secrets each entry requires */
    private array $entries;

    public function __construct()
    {
        $this->knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $at = new DateTimeImmutable('2026-11-29 20:00');
        $characters = ['wren', 'ash', 'bo', 'cy', 'dax', 'eli'];

        foreach (range(1, 2_000) as $index) {
            $this->knowledge->record('s'.$index, 'campaign', 'Secret '.$index);

            if (0 === $index % 2) {
                $knower = match ($index % 8) {
                    0 => Knower::allCharacters(),
                    2 => Knower::allPlayers(),
                    default => Knower::character($characters[$index % 6]),
                };
                $this->knowledge->reveal('s'.$index, [$knower], $at->modify('+'.$index.' minutes'), 'gm');
            }
        }

        $entries = [];
        foreach (range(1, 1_000) as $index) {
            $entries[] = array_map(static fn (int $offset): string => 's'.(($index * 7 + $offset * 13) % 2_000 + 1), range(0, $index % 3));
        }

        $this->entries = $entries;
        $this->snapshot = $this->knowledge->snapshot('campaign', Perspective::atTable('wren', 'ana'));
    }

    public function benchSnapshot(): void
    {
        $this->knowledge->snapshot('campaign', Perspective::inCharacter('wren'));
    }

    public function benchFilter(): void
    {
        $this->snapshot->filter($this->entries, static fn (array $secrets): array => $secrets);
    }
}
