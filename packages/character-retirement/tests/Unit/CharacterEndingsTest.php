<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterRetirement\Change;
use Tilttek\CharacterRetirement\CharacterEndings;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Event\CharacterEnded;
use Tilttek\CharacterRetirement\Event\CharacterReturned;
use Tilttek\CharacterRetirement\Event\EndingChanged;
use Tilttek\CharacterRetirement\Event\EndingRemoved;
use Tilttek\CharacterRetirement\Exception\EndingConflict;
use Tilttek\CharacterRetirement\Exception\EndingNotFound;
use Tilttek\CharacterRetirement\Exception\EndingRefused;
use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\Fate;
use Tilttek\CharacterRetirement\Store\InMemoryEndingStore;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Endings;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Observed;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Systems;
use Tilttek\CharacterRetirement\Viewer;
use Tilttek\CharacterRetirement\Visibility;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\SheetNotFound;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;

#[CoversClass(CharacterEndings::class)]
#[CoversClass(EndingNotFound::class)]
#[CoversClass(EndingRefused::class)]
#[CoversClass(CharacterEnded::class)]
#[CoversClass(EndingChanged::class)]
#[CoversClass(CharacterReturned::class)]
#[CoversClass(EndingRemoved::class)]
final class CharacterEndingsTest extends TestCase
{
    private InMemoryEndingStore $store;

    private CharacterSheets $sheets;

    private Observed $observed;

    private CharacterEndings $endings;

    protected function setUp(): void
    {
        $this->store = new InMemoryEndingStore();
        $this->sheets = new CharacterSheets(new InMemorySheetStore(), new StaticRuleBook(Systems::rules()));
        $this->observed = new Observed();
        $this->endings = new CharacterEndings($this->store, $this->sheets, $this->observed);

        $this->sheet('sheet-1', 'member-1', 'Wren');
        $this->sheets->putItem('sheet-1', new Item('mail', 'Chain mail', equipped: true, bonuses: ['armour' => 5]));
        $this->sheets->spend('sheet-1', 'hit_points', 5);
        $this->sheets->setField('sheet-1', 'campaign-7', 'faction', 'Lamplighters');
    }

    public function testItEndsACharacterAndFreezesItsSheet(): void
    {
        $ending = $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29 21:00'), 'Fell at the bridge of Kel', 'session-12');

        self::assertSame(1, $ending->version);
        self::assertSame('member-1', $ending->owner);
        self::assertSame(Fate::Died, $ending->fate);
        self::assertSame('Fell at the bridge of Kel', $ending->cause);
        self::assertSame('session-12', $ending->session);
        self::assertNull($ending->epitaph);
        self::assertSame(Visibility::Private, $ending->visibility);
        self::assertTrue($ending->isOpen());
        self::assertSame([
            'name' => 'Wren',
            'system' => 'lanterns',
            'level' => 3,
            'attributes' => Systems::attributes(),
            'derived' => ['str_mod' => 2, 'defence' => 15, 'ki' => 3, 'hit_points' => 24],
            'pools' => ['ki' => 3, 'hit_points' => 19],
            'items' => ['mail' => ['name' => 'Chain mail', 'quantity' => 1]],
            'fields' => ['faction' => 'Lamplighters'],
        ], $ending->frozen->toArray());
        self::assertSame($ending, $this->endings->get('ending-1'));
        self::assertSame($ending, $this->endings->current('sheet-1'));
        self::assertEquals([new CharacterEnded('ending-1', 'sheet-1', 'campaign-7', Fate::Died)], $this->observed->events);
    }

    public function testTheFrozenSheetStaysAsItWasWhenTheSheetChanges(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Retired, $this->at('2026-11-29 21:00'));
        $this->sheets->rename('sheet-1', 'Wren the Old');

        self::assertSame('Wren', $this->endings->get('ending-1')->frozen->name);
        self::assertNull($this->endings->get('ending-1')->cause);
        self::assertNull($this->endings->get('ending-1')->session);
    }

    public function testItEndsWithoutAnObserver(): void
    {
        $endings = new CharacterEndings($this->store, $this->sheets);
        $endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Lost, $this->at('2026-11-29 21:00'));
        $endings->writeEpitaph('ending-1', 'Gone into the fog');
        $endings->bringBack('ending-1', $this->at('2026-12-01'));
        $endings->remove('ending-1');

        self::assertSame([], $this->observed->events);
    }

    public function testItRefusesAnEndingWithAnInvalidIdentifierBeforeReadingTheSheet(): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The identifier of an ending is 1 to 128');

        $this->endings->end('1', 'sheet-9', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
    }

    public function testItRefusesAnEndingInAnInvalidCampaignBeforeReadingTheSheet(): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is 1 to 128');

        $this->endings->end('ending-1', 'sheet-9', 'campaign 7', Fate::Died, $this->at('2026-11-29'));
    }

    public function testItRefusesAnEndingOfAnInvalidSheet(): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a sheet is 1 to 128');

        $this->endings->end('ending-1', 'sheet 1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
    }

    public function testItRefusesAnEndingOfASheetThatDoesNotExist(): void
    {
        $this->expectException(SheetNotFound::class);

        $this->endings->end('ending-1', 'sheet-9', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
    }

    public function testItRefusesAnEndingInACampaignTheSheetDidNotJoin(): void
    {
        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 did not join the campaign campaign-8.');

        try {
            $this->endings->end('ending-1', 'sheet-1', 'campaign-8', Fate::Died, $this->at('2026-11-29'));
        } finally {
            self::assertSame([], $this->observed->events);
        }
    }

    public function testItRefusesToEndACharacterThatAlreadyEnded(): void
    {
        $this->sheets->join('sheet-1', 'campaign-8');
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));

        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('The character of the sheet sheet-1 already ended in the campaign campaign-7 and has not come back.');

        $this->endings->end('ending-2', 'sheet-1', 'campaign-8', Fate::Died, $this->at('2026-11-30'));
    }

    public function testItEndsACharacterAgainOnceItCameBack(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->endings->bringBack('ending-1', $this->at('2026-12-06'));

        $again = $this->endings->end('ending-2', 'sheet-1', 'campaign-7', Fate::Retired, $this->at('2026-12-20'));

        self::assertSame($again, $this->endings->current('sheet-1'));
        self::assertSame(['ending-1', 'ending-2'], $this->ids($this->endings->history('sheet-1')));
    }

    public function testASheetEndsFiftyTimesAtMost(): void
    {
        foreach (range(1, 49) as $index) {
            $this->store->save(Endings::ending('old-'.$index, returnedAt: '2026-12-01'));
        }

        $this->endings->end('ending-50', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-12-02'));
        $this->endings->bringBack('ending-50', $this->at('2026-12-03'));

        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('A sheet ends 50 times at most.');

        $this->endings->end('ending-51', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-12-04'));
    }

    public function testACampaignKeepsFiveThousandEndingsAtMost(): void
    {
        foreach (range(1, 4_999) as $index) {
            $this->store->save(Endings::ending('old-'.$index, 'other-'.$index));
        }

        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-12-02'));
        $this->sheet('sheet-2', 'member-2', 'Ash');

        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('A campaign keeps 5000 endings at most.');

        $this->endings->end('ending-2', 'sheet-2', 'campaign-7', Fate::Died, $this->at('2026-12-02'));
    }

    public function testItRefusesAnEndingOfAnIdentifierAlreadyKept(): void
    {
        $this->sheet('sheet-2', 'member-2', 'Ash');
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->observed->clear();

        $this->expectException(EndingConflict::class);

        try {
            $this->endings->end('ending-1', 'sheet-2', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        } finally {
            self::assertSame([], $this->observed->events);
        }
    }

    public function testItSaysWhenNoEndingHasTheIdentifier(): void
    {
        $this->expectException(EndingNotFound::class);
        $this->expectExceptionMessageIsOrContains('No ending has the identifier ending-9.');

        $this->endings->get('ending-9');
    }

    public function testACharacterInPlayHasNoCurrentEnding(): void
    {
        self::assertNull($this->endings->current('sheet-1'));
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->endings->bringBack('ending-1', $this->at('2026-11-30'));

        self::assertNull($this->endings->current('sheet-1'));
    }

    public function testTheHistoryOfASheetGoesByTheDateEachEndingCame(): void
    {
        $this->store->save(Endings::ending('late', at: '2026-12-10', returnedAt: '2026-12-11'));
        $this->store->save(Endings::ending('early', at: '2026-11-01', returnedAt: '2026-11-02'));
        $this->store->save(Endings::ending('same', at: '2026-12-10', returnedAt: '2026-12-12'));
        $this->store->save(Endings::ending('other', sheet: 'sheet-2'));

        self::assertSame(['early', 'late', 'same'], $this->ids($this->endings->history('sheet-1')));
        self::assertSame([], $this->endings->history('sheet-9'));
    }

    public function testItSetsTheCauseTheEpitaphAndTheVisibility(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->observed->clear();

        $caused = $this->endings->setCause('ending-1', 'Fell at the bridge');
        $written = $this->endings->writeEpitaph('ending-1', "Here lies Wren,\nwho held the bridge.");
        $shared = $this->endings->share('ending-1', Visibility::Campaign);

        self::assertSame(2, $caused->version);
        self::assertSame('Fell at the bridge', $caused->cause);
        self::assertSame(3, $written->version);
        self::assertSame("Here lies Wren,\nwho held the bridge.", $written->epitaph);
        self::assertSame(4, $shared->version);
        self::assertSame(Visibility::Campaign, $shared->visibility);
        self::assertSame($shared, $this->endings->get('ending-1'));
        self::assertEquals([
            new EndingChanged('ending-1', 'sheet-1', Change::Cause),
            new EndingChanged('ending-1', 'sheet-1', Change::Epitaph),
            new EndingChanged('ending-1', 'sheet-1', Change::Visibility),
        ], $this->observed->events);

        self::assertNull($this->endings->setCause('ending-1', null)->cause);
        self::assertNull($this->endings->writeEpitaph('ending-1', null)->epitaph);
        self::assertCount(5, $this->observed->events);
    }

    public function testAChangeThatChangesNothingKeepsAndTellsNothing(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'), 'Fell');
        $this->endings->writeEpitaph('ending-1', 'Here lies Wren');

        $this->observed->clear();

        $kept = $this->endings->get('ending-1');

        self::assertSame($kept, $this->endings->setCause('ending-1', 'Fell'));
        self::assertSame($kept, $this->endings->writeEpitaph('ending-1', 'Here lies Wren'));
        self::assertSame($kept, $this->endings->share('ending-1', Visibility::Private));
        self::assertSame([], $this->observed->events);
        self::assertSame(2, $this->endings->get('ending-1')->version);
    }

    public function testItRefusesAnInvalidEpitaph(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));

        $this->expectException(InvalidEnding::class);

        $this->endings->writeEpitaph('ending-1', '');
    }

    public function testItBringsACharacterBack(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29 21:00'));
        $this->observed->clear();

        $back = $this->endings->bringBack('ending-1', $this->at('2026-11-29 21:00'));

        self::assertFalse($back->isOpen());
        self::assertSame(2, $back->version);
        self::assertEquals($this->at('2026-11-29 21:00'), $back->returnedAt);
        self::assertEquals([new CharacterReturned('ending-1', 'sheet-1')], $this->observed->events);
        self::assertSame([], $this->endings->memorial('campaign-7', Viewer::gameMaster()));
        self::assertSame(['ending-1'], $this->ids($this->endings->history('sheet-1')));
    }

    public function testItRefusesToBringBackACharacterBeforeItEnded(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29 21:00'));

        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('The character of the ending ending-1 cannot come back before it ended.');

        $this->endings->bringBack('ending-1', $this->at('2026-11-29 20:59:59'));
    }

    public function testItRefusesToBringBackACharacterTwice(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->endings->bringBack('ending-1', $this->at('2026-11-30'));

        $this->expectException(EndingRefused::class);
        $this->expectExceptionMessageIsOrContains('The character of the ending ending-1 already came back.');

        $this->endings->bringBack('ending-1', $this->at('2026-12-01'));
    }

    public function testItRemovesAnEnding(): void
    {
        $this->endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $this->at('2026-11-29'));
        $this->observed->clear();
        $this->endings->remove('ending-1');

        self::assertNull($this->store->ending('ending-1'));
        self::assertEquals([new EndingRemoved('ending-1', 'sheet-1')], $this->observed->events);

        $this->expectException(EndingNotFound::class);

        $this->endings->remove('ending-1');
    }

    public function testItForgetsTheEndingsOfASheetAndOfAnOwner(): void
    {
        $this->store->save(Endings::ending('a', 'sheet-1', 'member-1', returnedAt: '2026-12-01'));
        $this->store->save(Endings::ending('b', 'sheet-1', 'member-1', at: '2026-12-08'));
        $this->store->save(Endings::ending('c', 'sheet-2', 'member-1', 'campaign-8'));
        $this->store->save(Endings::ending('d', 'sheet-3', 'member-2'));

        self::assertSame(2, $this->endings->forgetSheet('sheet-1'));
        self::assertEquals([new EndingRemoved('a', 'sheet-1'), new EndingRemoved('b', 'sheet-1')], $this->observed->events);
        self::assertSame(0, $this->endings->forgetSheet('sheet-1'));
        self::assertSame(1, $this->endings->forgetOwner('member-1'));
        self::assertNull($this->store->ending('c'));
        self::assertNotNull($this->store->ending('d'));
        self::assertCount(3, $this->observed->events);
    }

    public function testTheMemorialListsTheOpenEndingsTheViewerReads(): void
    {
        $this->store->save(Endings::ending('private-1', 'sheet-1', 'member-1', at: '2026-11-01'));
        $this->store->save(Endings::ending('private-2', 'sheet-2', 'member-2', at: '2026-11-02'));
        $this->store->save(Endings::ending('campaign', 'sheet-3', 'member-3', at: '2026-11-03', visibility: Visibility::Campaign));
        $this->store->save(Endings::ending('public', 'sheet-4', 'member-3', at: '2026-11-04', visibility: Visibility::Public));
        $this->store->save(Endings::ending('returned', 'sheet-5', 'member-1', at: '2026-11-05', visibility: Visibility::Public, returnedAt: '2026-11-06'));
        $this->store->save(Endings::ending('elsewhere', 'sheet-6', 'member-1', 'campaign-8', visibility: Visibility::Public));

        self::assertSame(['public', 'campaign', 'private-2', 'private-1'], $this->ids($this->endings->memorial('campaign-7', Viewer::gameMaster())));
        self::assertSame(['public', 'campaign', 'private-1'], $this->ids($this->endings->memorial('campaign-7', Viewer::member('member-1'))));
        self::assertSame(['public'], $this->ids($this->endings->memorial('campaign-7', Viewer::outsider())));
        self::assertSame(4, $this->endings->countMemorial('campaign-7', Viewer::gameMaster()));
        self::assertSame(3, $this->endings->countMemorial('campaign-7', Viewer::member('member-1')));
        self::assertSame(1, $this->endings->countMemorial('campaign-7', Viewer::outsider()));
        self::assertSame(0, $this->endings->countMemorial('campaign-9', Viewer::gameMaster()));
    }

    public function testTheMemorialGoesByPagesTheLatestFirst(): void
    {
        foreach (range(1, 250) as $index) {
            $this->store->save(Endings::ending('e'.$index, 's'.$index, at: '2026-01-01 +'.($index % 125).' hours', visibility: Visibility::Public));
        }

        $first = $this->endings->memorial('campaign-7', Viewer::outsider());
        self::assertCount(50, $first);
        self::assertSame(['e124', 'e249', 'e123', 'e248'], $this->ids(\array_slice($first, 0, 4)));

        $page = $this->endings->memorial('campaign-7', Viewer::outsider(), 200, 1);
        self::assertCount(200, $page);
        self::assertSame('e249', $page[0]->id);
        self::assertCount(1, $this->endings->memorial('campaign-7', Viewer::outsider(), 1, 249));
        self::assertSame([], $this->endings->memorial('campaign-7', Viewer::outsider(), 1, 250));
        self::assertSame(['e125', 'e250'], $this->ids($this->endings->memorial('campaign-7', Viewer::outsider(), 2, 248)));
    }

    public function testAPageOfTheMemorialHoldsOneToTwoHundredEndings(): void
    {
        foreach ([[0, 0], [201, 0]] as [$limit, $offset]) {
            try {
                $this->endings->memorial('campaign-7', Viewer::gameMaster(), $limit, $offset);
                self::fail('The page is refused.');
            } catch (InvalidEnding $refused) {
                self::assertSame('A page of a memorial holds 1 to 200 endings.', $refused->getMessage());
            }
        }

        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The offset of a page of a memorial is 0 or more.');

        $this->endings->memorial('campaign-7', Viewer::gameMaster(), 1, -1);
    }

    private function sheet(string $id, string $owner, string $name): void
    {
        $this->sheets->create($id, $owner, 'lanterns', $name, Systems::attributes(), 3);
        $this->sheets->join($id, 'campaign-7');
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }

    /**
     * @param list<Ending> $endings
     *
     * @return list<string>
     */
    private function ids(array $endings): array
    {
        return array_map(static fn (Ending $ending): string => $ending->id, $endings);
    }
}
