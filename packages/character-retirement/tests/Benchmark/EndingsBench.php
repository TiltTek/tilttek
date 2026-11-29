<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Benchmark;

use DateTimeImmutable;
use Tilttek\CharacterRetirement\CharacterEndings;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Fate;
use Tilttek\CharacterRetirement\FrozenSheet;
use Tilttek\CharacterRetirement\Store\InMemoryEndingStore;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Systems;
use Tilttek\CharacterRetirement\Viewer;
use Tilttek\CharacterRetirement\Visibility;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;

/**
 * What a long open campaign does: read the first page of its memorial — 2 000 endings of every visibility — as a member
 * reads it, freeze a sheet of 500 items, and read a frozen sheet back from the plain values a store keeps.
 */
final class EndingsBench
{
    private readonly CharacterEndings $endings;

    private readonly CharacterSheets $sheets;

    private readonly InMemoryEndingStore $store;

    /** @var array<mixed> */
    private readonly array $plain;

    private int $round = 0;

    public function __construct()
    {
        $this->store = new InMemoryEndingStore();
        $this->sheets = new CharacterSheets(new InMemorySheetStore(), new StaticRuleBook(Systems::rules()));
        $this->endings = new CharacterEndings($this->store, $this->sheets);
        $frozen = new FrozenSheet('Wren', 'lanterns', 3, Systems::attributes());
        $visibilities = Visibility::cases();
        $at = new DateTimeImmutable('2026-01-01');

        foreach (range(1, 2_000) as $index) {
            $this->store->save(new Ending('e'.$index, 's'.$index, 'member-'.($index % 40), 'campaign', Fate::Died, $at->modify('+'.$index.' hours'), $frozen, visibility: $visibilities[$index % 3]));
        }

        $this->sheets->create('sheet', 'member-1', 'lanterns', 'Wren', Systems::attributes(), 3);
        $this->sheets->join('sheet', 'other');
        foreach (range(1, 500) as $index) {
            $this->sheets->putItem('sheet', new Item('item-'.$index, 'Item '.$index, $index, 0 === $index % 2, ['armour' => 1]));
        }

        $this->plain = FrozenSheet::of($this->sheets->get('sheet'), $this->sheets->compute('sheet'), 'other')->toArray();
    }

    public function benchMemorial(): void
    {
        $this->endings->memorial('campaign', Viewer::member('member-1'));
    }

    public function benchFreeze(): void
    {
        $id = 'ending-'.++$this->round;
        $this->endings->end($id, 'sheet', 'other', Fate::Retired, new DateTimeImmutable('2026-12-01'));
        $this->store->delete($this->endings->get($id));
    }

    public function benchReadBack(): void
    {
        FrozenSheet::fromArray($this->plain);
    }
}
