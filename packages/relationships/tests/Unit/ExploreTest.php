<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Edge;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Graph;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;
use Tilttek\Relationships\Tests\Unit\Fixture\InterruptedStore;

/**
 * The campaign of these tests: Wren, a character, is a friend of Ash, who distrusts her back; Ash and Bo are siblings;
 * Bo hates the Duke, which nobody knows yet; Wren befriended a stranger who is really a spy, and the spy serves the
 * Duke.
 */
#[CoversClass(Relationships::class)]
#[CoversClass(Graph::class)]
#[CoversClass(Edge::class)]
final class ExploreTest extends TestCase
{
    private InMemoryRelationshipStore $store;

    private Relationships $relationships;

    protected function setUp(): void
    {
        $this->store = new InMemoryRelationshipStore();
        $this->relationships = new Relationships($this->store);

        foreach ([
            Party::character('wren', 'campaign-7', 'Wren'),
            Party::npc('ash', 'campaign-7', 'Ash'),
            Party::npc('bo', 'campaign-7', 'Bo'),
            Party::npc('spy', 'campaign-7', 'The spy', ['spy-unmasked']),
            Party::npc('duke', 'campaign-7', 'The Duke'),
        ] as $party) {
            $this->relationships->addParty($party);
        }

        $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01'));
        $this->relationships->link('bo-duke', 'bo', 'duke', Direction::OneWay, $this->change('hatred', -3, '2026-10-01'), ['bo-hates-duke']);
        $this->relationships->link('ash-bo', 'ash', 'bo', Direction::Mutual, $this->change('sibling', 3, '2026-11-01'));
        $this->relationships->link('wren-spy', 'wren', 'spy', Direction::OneWay, $this->change('friend', 1, '2026-10-01'));
        $this->relationships->link('spy-duke', 'spy', 'duke', Direction::Mutual, $this->change('servant', 2, '2026-10-01'));
        $this->relationships->link('ash-wren', 'ash', 'wren', Direction::OneWay, $this->change('wary', -1, '2026-10-01'));
        $this->relationships->change('wren-ash', $this->change('rival', -2, '2026-11-20'));
    }

    public function testTheGameMasterSeesEveryLinkAroundAParty(): void
    {
        $graph = $this->relationships->explore('wren', $this->gameMaster());

        self::assertSame('wren', $graph->root?->id);
        self::assertSame(['wren', 'ash', 'spy'], $this->ids($graph));
        self::assertSame(['wren-ash', 'wren-spy', 'ash-wren'], $this->edges($graph));
        self::assertFalse($graph->truncated);
        self::assertSame(0, $graph->distance('wren'));
        self::assertSame(1, $graph->distance('spy'));
        self::assertNull($graph->distance('bo'));
        self::assertTrue($graph->has('ash'));
        self::assertFalse($graph->has('bo'));
        self::assertSame('rival', $graph->edges[0]->attitude->label);
    }

    public function testAPlayerSeesNeitherAHiddenPartyNorALinkTouchingIt(): void
    {
        $graph = $this->relationships->explore('wren', $this->knowing(), depth: 3);

        self::assertSame(['wren', 'ash', 'bo'], $this->ids($graph));
        self::assertSame(['wren-ash', 'ash-wren', 'ash-bo'], $this->edges($graph));
        self::assertSame(2, $graph->distance('bo'));
    }

    public function testALinkWithASecretOfItsOwnShowsOnceTheSecretIsKnown(): void
    {
        $graph = $this->relationships->explore('wren', $this->knowing('bo-hates-duke'), depth: 3);

        self::assertSame(['wren', 'ash', 'bo', 'duke'], $this->ids($graph));
        self::assertSame(['wren-ash', 'ash-wren', 'ash-bo', 'bo-duke'], $this->edges($graph));
        self::assertSame(3, $graph->distance('duke'));
    }

    public function testALinkShowsAtTheMostRestrictedLevelOfItsTwoEnds(): void
    {
        $graph = $this->relationships->explore('wren', $this->knowing('spy-unmasked'), depth: 2);

        self::assertSame(['wren', 'ash', 'spy', 'bo', 'duke'], $this->ids($graph));
        self::assertSame(['wren-ash', 'wren-spy', 'ash-wren', 'ash-bo', 'spy-duke'], $this->edges($graph));
        self::assertSame(2, $graph->distance('duke'));

        $everything = $this->relationships->explore('wren', $this->knowing('spy-unmasked', 'bo-hates-duke'), depth: 2);

        self::assertSame(['wren-ash', 'wren-spy', 'ash-wren', 'ash-bo', 'spy-duke', 'bo-duke'], $this->edges($everything));
    }

    public function testAHiddenLinkDoesNotHideTheLinksAfterIt(): void
    {
        $graph = $this->relationships->explore('bo', $this->knowing());

        self::assertSame(['bo', 'ash'], $this->ids($graph));
        self::assertSame(['ash-bo'], $this->edges($graph));
    }

    public function testTheGraphStopsAtItsDepth(): void
    {
        self::assertSame(['wren', 'ash'], $this->ids($this->relationships->explore('wren', $this->knowing())));
        self::assertSame(['wren', 'ash', 'spy', 'bo', 'duke'], $this->ids($this->relationships->explore('wren', $this->gameMaster(), depth: 2)));
    }

    public function testAMomentShowsTheLinksAsTheyWereThen(): void
    {
        $graph = $this->relationships->explore('wren', $this->gameMaster(), depth: 3, at: new DateTimeImmutable('2026-10-15 UTC'));

        self::assertSame(['wren', 'ash', 'spy', 'duke', 'bo'], $this->ids($graph));
        self::assertSame(['wren-ash', 'wren-spy', 'ash-wren', 'spy-duke', 'bo-duke'], $this->edges($graph));
        self::assertSame('friend', $graph->edges[0]->attitude->label);
        self::assertSame(3, $graph->distance('bo'));
        self::assertSame(['wren'], $this->ids($this->relationships->explore('wren', $this->gameMaster(), at: new DateTimeImmutable('2026-09-01 UTC'))));
    }

    public function testAHiddenOrUnknownRootIsNotFound(): void
    {
        foreach ([
            ['spy', $this->knowing()],
            ['nobody', $this->gameMaster()],
            ['wren', new KnowledgeSnapshot('campaign-8', true, [])],
        ] as [$root, $snapshot]) {
            try {
                $this->relationships->explore($root, $snapshot);
                self::fail($root);
            } catch (PartyNotFound $refused) {
                self::assertSame(\sprintf('No party "%s".', $root), $refused->getMessage());
            }
        }

        self::assertSame(['spy', 'wren', 'duke'], $this->ids($this->relationships->explore('spy', $this->knowing('spy-unmasked'))));
    }

    public function testALinkToAPartyMissingFromTheStoreIsLeftOut(): void
    {
        $store = new InterruptedStore($this->store);
        $store->before('partiesById', static fn (RelationshipStoreInterface $store): array => $store->deleteParty('ash'));

        self::assertSame(['wren', 'spy'], $this->ids(new Relationships($store)->explore('wren', $this->gameMaster())));
    }

    public function testTheDepthAndTheLimitHaveBounds(): void
    {
        self::assertCount(1, $this->relationships->explore('wren', $this->gameMaster(), maxParties: 1)->parties);
        self::assertCount(5, $this->relationships->explore('wren', $this->gameMaster(), depth: 3, maxParties: 200)->parties);

        foreach ([
            'An exploration follows 1 to 3 links, not 0.' => [0, 100],
            'An exploration follows 1 to 3 links, not 4.' => [4, 100],
            'A graph holds 1 to 200 parties, not 0.' => [1, 0],
            'A graph holds 1 to 200 parties, not 201.' => [1, 201],
        ] as $message => [$depth, $maxParties]) {
            try {
                $this->relationships->explore('wren', $this->gameMaster(), $depth, maxParties: $maxParties);
                self::fail($message);
            } catch (InvalidRelationship $refused) {
                self::assertSame($message, $refused->getMessage());
            }
        }
    }

    public function testLinksBetweenPartiesAlreadyReachedAreDrawnInTheOrderTheyAreMet(): void
    {
        // a is at the last distance: its link to c is left out, its link to b, met before x's, is drawn first.
        $relationships = $this->campaign(['r', 'a', 'x', 'b', 'c'], [['r', 'a'], ['r', 'x'], ['r', 'b'], ['a', 'c'], ['a', 'b'], ['x', 'b']]);
        $graph = $relationships->explore('r', $this->gameMaster());

        self::assertSame(['r', 'a', 'x', 'b'], $this->ids($graph));
        self::assertSame(['r-a', 'r-x', 'r-b', 'a-b', 'x-b'], $this->edges($graph));
        self::assertFalse($graph->truncated);
    }

    public function testTheLimitLeavesPartiesOutAndKeepsTheLinksBetweenThoseKept(): void
    {
        $relationships = $this->campaign(['r', 'a', 'x', 'c'], [['r', 'a'], ['r', 'x'], ['r', 'c'], ['x', 'r'], ['a', 'x']]);
        $graph = $relationships->explore('r', $this->gameMaster(), maxParties: 3);

        self::assertSame(['r', 'a', 'x'], $this->ids($graph));
        self::assertSame(['r-a', 'r-x', 'x-r', 'a-x'], $this->edges($graph));
        self::assertTrue($graph->truncated);
    }

    public function testAGraphHoldsAHundredPartiesByDefault(): void
    {
        $leaves = array_map(static fn (int $n): string => 'p'.$n, range(1, 100));
        $relationships = $this->campaign(['hub', ...$leaves], array_map(static fn (string $leaf): array => ['hub', $leaf], $leaves));
        $graph = $relationships->explore('hub', $this->gameMaster());

        self::assertCount(100, $graph->parties);
        self::assertSame('p99', $graph->parties[99]->id);
        self::assertTrue($graph->truncated);
    }

    public function testTheGraphGivesTheElementsOfCytoscape(): void
    {
        $graph = $this->relationships->explore('wren', $this->knowing('spy-unmasked'));
        $elements = [
            'nodes' => [
                ['data' => ['id' => 'party:wren', 'label' => 'Wren', 'kind' => 'character', 'distance' => 0]],
                ['data' => ['id' => 'party:ash', 'label' => 'Ash', 'kind' => 'npc', 'distance' => 1]],
                ['data' => ['id' => 'party:spy', 'label' => 'The spy', 'kind' => 'npc', 'distance' => 1]],
            ],
            'edges' => [
                ['data' => ['id' => 'relationship:wren-ash', 'source' => 'party:wren', 'target' => 'party:ash', 'label' => 'rival', 'standing' => -2, 'mutual' => false]],
                ['data' => ['id' => 'relationship:wren-spy', 'source' => 'party:wren', 'target' => 'party:spy', 'label' => 'friend', 'standing' => 1, 'mutual' => false]],
                ['data' => ['id' => 'relationship:ash-wren', 'source' => 'party:ash', 'target' => 'party:wren', 'label' => 'wary', 'standing' => -1, 'mutual' => false]],
            ],
        ];

        self::assertSame($elements, $graph->elements());
        self::assertSame($elements, $graph->jsonSerialize());
        self::assertTrue($this->relationships->explore('ash', $this->gameMaster())->elements()['edges'][1]['data']['mutual']);
    }

    public function testAGraphCostsAFewReadsWhateverItsSize(): void
    {
        $store = new InterruptedStore($this->store);
        $graph = new Relationships($store)->explore('wren', $this->gameMaster(), depth: 3);

        self::assertCount(5, $graph->parties);
        self::assertEquals(['party' => 1, 'relationshipsOf' => 3, 'partiesById' => 2], $store->calls);
        self::assertSame([['ash', 'spy'], ['bo', 'duke']], $store->asked, 'A party already read is not read again.');

        $store = new InterruptedStore($this->store);
        new Relationships($store)->explore('wren', $this->gameMaster());

        self::assertEquals(['party' => 1, 'relationshipsOf' => 2, 'partiesById' => 1], $store->calls, 'Past the depth, no party is read.');
    }

    public function testWhatIsHiddenChangesNothingOfAPlayersGraph(): void
    {
        $graphs = fn (): array => array_map(
            fn (int $limit): Graph => $this->relationships->explore('wren', $this->knowing(), 3, maxParties: $limit),
            [1, 2, 3, 4],
        );
        $before = $graphs();

        foreach (['ghost-1', 'ghost-2'] as $ghost) {
            $this->relationships->addParty(Party::npc($ghost, 'campaign-7', 'Ghost', ['ghosts']));
            $this->relationships->link('wren-'.$ghost, 'wren', $ghost, Direction::Mutual, $this->change('haunted', -1, '2026-10-01'));
            $this->relationships->link($ghost.'-duke', $ghost, 'duke', Direction::OneWay, $this->change('haunted', -1, '2026-10-01'));
        }

        $this->relationships->link('wren-bo', 'wren', 'bo', Direction::OneWay, $this->change('crush', 3, '2026-10-01'), ['wren-loves-bo']);

        self::assertEquals($before, $graphs());
        self::assertSame([true, true, false, false], array_map(static fn (Graph $graph): bool => $graph->truncated, $before));
    }

    /**
     * @param list<string>                $parties
     * @param list<array{string, string}> $links   one-way, each named "from-to"
     */
    private function campaign(array $parties, array $links): Relationships
    {
        $relationships = new Relationships(new InMemoryRelationshipStore());

        foreach ($parties as $id) {
            $relationships->addParty(Party::npc($id, 'campaign-7', strtoupper($id)));
        }

        foreach ($links as [$from, $to]) {
            $relationships->link($from.'-'.$to, $from, $to, Direction::OneWay, $this->change('ally', 1, '2026-10-01'));
        }

        return $relationships;
    }

    private function gameMaster(): KnowledgeSnapshot
    {
        return new KnowledgeSnapshot('campaign-7', true, []);
    }

    private function knowing(string ...$secrets): KnowledgeSnapshot
    {
        return new KnowledgeSnapshot('campaign-7', false, array_fill_keys($secrets, new DateTimeImmutable('2026-11-01 UTC')));
    }

    /**
     * @return list<string>
     */
    private function ids(Graph $graph): array
    {
        return array_map(static fn (Party $party): string => $party->id, $graph->parties);
    }

    /**
     * @return list<string>
     */
    private function edges(Graph $graph): array
    {
        return array_map(static fn (Edge $edge): string => $edge->relationship->id, $graph->edges);
    }

    private function change(string $label, int $standing, string $at): Change
    {
        return new Change(new Attitude($label, $standing), new DateTimeImmutable($at.' UTC'), 'member-gm');
    }
}
