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
use Tilttek\Relationships\Graph;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;
use Tilttek\Relationships\Tests\Unit\Fixture\InterruptedStore;

/**
 * The campaign of these tests: Wren and Ash, Ash and Bo; apart from them, Cleo and Dov; a spy, hidden, linked to Wren;
 * a secret link between Bo and Cleo; Eve, whom nothing links; and another campaign.
 */
#[CoversClass(Relationships::class)]
#[CoversClass(Graph::class)]
#[CoversClass(InMemoryRelationshipStore::class)]
final class ExploreCampaignTest extends TestCase
{
    private InterruptedStore $store;

    private Relationships $relationships;

    protected function setUp(): void
    {
        $this->store = new InterruptedStore(new InMemoryRelationshipStore());
        $this->relationships = new Relationships($this->store);

        foreach (['eve' => [], 'dov' => [], 'spy' => ['spy-unmasked', 'spy-named'], 'wren' => [], 'ash' => [], 'bo' => [], 'cleo' => []] as $id => $secrets) {
            $this->relationships->addParty(Party::npc($id, 'campaign-7', ucfirst($id), $secrets));
        }

        $this->relationships->addParty(Party::npc('far', 'campaign-8', 'Far'));
        $this->relationships->addParty(Party::npc('farther', 'campaign-8', 'Farther'));
        $this->link('spy', 'wren');
        $this->link('wren', 'ash');
        $this->link('far', 'farther');
        $this->link('ash', 'bo', at: '2026-11-01');
        $this->link('bo', 'cleo', ['old-pact']);
        $this->link('cleo', 'dov');
        $this->relationships->change('wren-ash', $this->change('rival', '2026-11-20'));
    }

    public function testTheGameMasterSeesEveryLinkOfTheCampaignAndNoOther(): void
    {
        $graph = $this->relationships->exploreCampaign($this->gameMaster());

        self::assertSame(['dov', 'spy', 'wren', 'ash', 'bo', 'cleo'], $this->ids($graph));
        self::assertSame(['spy-wren', 'wren-ash', 'ash-bo', 'bo-cleo', 'cleo-dov'], $this->edges($graph));
        self::assertFalse($graph->truncated);
        self::assertSame(['far', 'farther'], $this->ids($this->relationships->exploreCampaign(new KnowledgeSnapshot('campaign-8', true, []))));
    }

    public function testAGraphWithoutARootHasNoDistance(): void
    {
        $graph = $this->relationships->exploreCampaign($this->gameMaster());

        self::assertNull($graph->root);
        self::assertNull($graph->distance('wren'));
        self::assertTrue($graph->has('wren'));
        self::assertFalse($graph->has('eve'));
        self::assertSame(['data' => ['id' => 'party:dov', 'label' => 'Dov', 'kind' => 'npc']], $graph->elements()['nodes'][0]);
        self::assertStringNotContainsString('distance', json_encode($graph, \JSON_THROW_ON_ERROR));
    }

    public function testAHiddenPartyOrLinkIsNowhereInThePlayersGraph(): void
    {
        $graph = $this->relationships->exploreCampaign($this->knowing());

        self::assertSame(['dov', 'wren', 'ash', 'bo', 'cleo'], $this->ids($graph));
        self::assertSame(['wren-ash', 'ash-bo', 'cleo-dov'], $this->edges($graph));

        $json = json_encode($graph, \JSON_THROW_ON_ERROR);

        foreach (['spy', 'Spy', 'bo-cleo', 'old-pact'] as $hidden) {
            self::assertStringNotContainsString($hidden, $json);
        }

        self::assertSame($json, json_encode($this->relationships->exploreCampaign($this->knowing('spy-unmasked')), \JSON_THROW_ON_ERROR), 'One secret of two shows nothing.');
        self::assertSame(['spy-wren', 'wren-ash', 'ash-bo', 'cleo-dov'], $this->edges($this->relationships->exploreCampaign($this->knowing('spy-unmasked', 'spy-named'))));
        self::assertSame(['wren-ash', 'ash-bo', 'bo-cleo', 'cleo-dov'], $this->edges($this->relationships->exploreCampaign($this->knowing('old-pact'))));
    }

    public function testWhatIsHiddenChangesNeitherTheOrderNorWhoStaysAtTheLimit(): void
    {
        $limits = [1, 2, 3, 4, 5];
        $graphs = fn (): array => array_map(fn (int $limit): Graph => $this->relationships->exploreCampaign($this->knowing(), maxParties: $limit), $limits);
        $before = $graphs();

        foreach (['ghost-1', 'ghost-2', 'ghost-3'] as $ghost) {
            $this->relationships->addParty(Party::npc($ghost, 'campaign-7', 'Ghost', ['ghosts']));
            $this->link($ghost, 'dov');
            $this->link('dov', $ghost);
        }

        $this->link('dov', 'eve', ['old-pact']);
        $this->link('dov', 'wren', ['old-pact']);

        self::assertEquals($before, $graphs());
        self::assertSame([true, true, true, true, false], array_map(static fn (Graph $graph): bool => $graph->truncated, $before));
        self::assertEquals(
            $this->relationships->explore('wren', $this->knowing(), 3, maxParties: 3)->parties,
            [$this->relationships->party('wren'), $this->relationships->party('ash'), $this->relationships->party('bo')],
        );
    }

    public function testPastTheLimitTheMostLinkedStayThenTheFirstKept(): void
    {
        // Visible links: ash 2; dov, wren, bo and cleo 1 each.
        $player = $this->knowing();

        $one = $this->relationships->exploreCampaign($player, maxParties: 1);
        self::assertSame(['ash'], $this->ids($one));
        self::assertSame([], $one->edges);
        self::assertTrue($one->truncated);

        $three = $this->relationships->exploreCampaign($player, maxParties: 3);
        self::assertSame(['dov', 'wren', 'ash'], $this->ids($three));
        self::assertSame(['wren-ash'], $this->edges($three));
        self::assertTrue($three->truncated);

        $middle = $this->relationships->exploreCampaign($this->gameMaster(), maxParties: 4);
        self::assertSame(['wren', 'ash', 'bo', 'cleo'], $this->ids($middle));
        self::assertSame(['wren-ash', 'ash-bo', 'bo-cleo'], $this->edges($middle));
    }

    public function testAMomentShowsTheLinksAsTheyWereThen(): void
    {
        $graph = $this->relationships->exploreCampaign($this->knowing(), new DateTimeImmutable('2026-10-15 UTC'));

        self::assertSame(['wren-ash', 'cleo-dov'], $this->edges($graph));
        self::assertSame(['dov', 'wren', 'ash', 'cleo'], $this->ids($graph));
        self::assertSame('ally', $graph->edges[0]->attitude->label);
        self::assertSame('rival', $this->relationships->exploreCampaign($this->knowing())->edges[0]->attitude->label);
        self::assertSame([], $this->relationships->exploreCampaign($this->gameMaster(), new DateTimeImmutable('2026-09-01 UTC'))->parties);
    }

    public function testAnUnknownOrEmptyCampaignGivesAnEmptyGraph(): void
    {
        $graph = $this->relationships->exploreCampaign(new KnowledgeSnapshot('nowhere', true, []));

        self::assertSame([[], [], false], [$graph->parties, $graph->edges, $graph->truncated]);
        self::assertSame(['nodes' => [], 'edges' => []], $graph->elements());
        self::assertArrayNotHasKey('relationships', $this->store->calls, 'No link is read when no party shows.');
    }

    public function testTheLimitHasBounds(): void
    {
        self::assertFalse($this->relationships->exploreCampaign($this->gameMaster(), maxParties: 2_000)->truncated);

        foreach ([0, 2_001] as $limit) {
            try {
                $this->relationships->exploreCampaign($this->gameMaster(), maxParties: $limit);
                self::fail((string) $limit);
            } catch (InvalidRelationship $refused) {
                self::assertSame(\sprintf('A graph holds 1 to 2000 parties, not %d.', $limit), $refused->getMessage());
            }
        }
    }

    public function testTwoHundredPartiesAreShownByDefault(): void
    {
        $store = new InMemoryRelationshipStore();
        $relationships = new Relationships($store);

        foreach (range(1, 201) as $n) {
            $relationships->addParty(Party::npc('p'.$n, 'campaign-7', 'P'));
        }

        foreach (range(2, 200) as $n) {
            $relationships->link('r'.$n, 'p1', 'p'.$n, Direction::OneWay, $this->change('ally', '2026-10-01'));
        }

        self::assertFalse($relationships->exploreCampaign($this->gameMaster())->truncated, 'A party without a link does not count.');

        $relationships->link('r201', 'p1', 'p201', Direction::OneWay, $this->change('ally', '2026-10-01'));
        $graph = $relationships->exploreCampaign($this->gameMaster());

        self::assertCount(200, $graph->parties);
        self::assertTrue($graph->truncated);
    }

    public function testALinkWhoseEndGoesBetweenTheTwoReadsIsLeftOut(): void
    {
        $this->store->before('relationships', static function (RelationshipStoreInterface $store): void {
            $store->deleteParty('dov');
            $store->addParty(Party::npc('newcomer', 'campaign-7', 'Newcomer'));
            $store->addRelationship(Relationship::begin('late', 'campaign-7', 'cleo', 'newcomer', Direction::OneWay, new Change(new Attitude('ally', 1), new DateTimeImmutable('2026-10-01 UTC'), 'member-gm')));
        });

        self::assertSame(['wren-ash', 'ash-bo'], $this->edges($this->relationships->exploreCampaign($this->knowing())));
    }

    public function testEveryLinkAroundAPartyIsInTheGraphOfTheCampaign(): void
    {
        foreach ([$this->gameMaster(), $this->knowing(), $this->knowing('spy-unmasked', 'spy-named'), $this->knowing('old-pact')] as $snapshot) {
            foreach ([null, new DateTimeImmutable('2026-10-15 UTC')] as $at) {
                $whole = array_column(array_map(static fn (Edge $edge): array => [$edge->relationship->id, $edge], $this->relationships->exploreCampaign($snapshot, $at)->edges), 1, 0);

                foreach (['wren', 'ash', 'bo', 'cleo', 'dov', 'eve'] as $root) {
                    foreach ($this->relationships->explore($root, $snapshot, 3, $at)->edges as $edge) {
                        self::assertEquals($edge, $whole[$edge->relationship->id] ?? null);
                    }
                }
            }
        }
    }

    /**
     * @param list<string> $secrets
     */
    private function link(string $from, string $to, array $secrets = [], string $at = '2026-10-01'): void
    {
        $this->relationships->link($from.'-'.$to, $from, $to, Direction::OneWay, $this->change('ally', $at), $secrets);
    }

    private function gameMaster(): KnowledgeSnapshot
    {
        return new KnowledgeSnapshot('campaign-7', true, []);
    }

    private function knowing(string ...$secrets): KnowledgeSnapshot
    {
        return new KnowledgeSnapshot('campaign-7', false, array_fill_keys($secrets, null));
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

    private function change(string $label, string $at): Change
    {
        return new Change(new Attitude($label, 1), new DateTimeImmutable($at.' UTC'), 'member-gm');
    }
}
