<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\Change;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Event\CampaignJoined;
use Tilttek\CharacterSheet\Event\CampaignLeft;
use Tilttek\CharacterSheet\Event\SheetChanged;
use Tilttek\CharacterSheet\Event\SheetCreated;
use Tilttek\CharacterSheet\Event\SheetDeleted;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Exception\SheetNotFound;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;
use Tilttek\CharacterSheet\Tests\Unit\Fixture\Observed;
use Tilttek\CharacterSheet\Tests\Unit\Fixture\Systems;

#[CoversClass(CharacterSheets::class)]
#[CoversClass(SheetNotFound::class)]
#[CoversClass(SheetRefused::class)]
#[CoversClass(SheetCreated::class)]
#[CoversClass(SheetChanged::class)]
#[CoversClass(SheetDeleted::class)]
#[CoversClass(CampaignJoined::class)]
#[CoversClass(CampaignLeft::class)]
#[CoversClass(Change::class)]
final class CharacterSheetsTest extends TestCase
{
    private InMemorySheetStore $store;

    private Observed $observed;

    private CharacterSheets $sheets;

    protected function setUp(): void
    {
        $this->store = new InMemorySheetStore();
        $this->observed = new Observed();
        $this->sheets = new CharacterSheets($this->store, new StaticRuleBook(Systems::rules()), $this->observed);
    }

    public function testItCreatesASheetForItsOwner(): void
    {
        $sheet = $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(), 2);

        self::assertSame(1, $sheet->version);
        self::assertSame(2, $sheet->level);
        self::assertSame(Systems::attributes(), $sheet->attributes);
        self::assertSame($sheet, $this->sheets->get('sheet-1'));
        self::assertEquals([new SheetCreated('sheet-1', 'member-1')], $this->observed->events);
        self::assertSame('member-1', $this->observed->events[0] instanceof SheetCreated ? $this->observed->events[0]->owner : null);
        self::assertSame(1, $this->sheets->create('sheet-2', 'member-1', 'lanterns', 'Ash', Systems::attributes())->level);
    }

    public function testItCreatesASheetAtTheHighestLevelAndTheBoundsOfEachAttribute(): void
    {
        $sheet = $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 1, 'dex' => 20, 'con' => 20, 'luck' => -50], 10);

        self::assertSame(10, $sheet->level);
    }

    public function testItRefusesASystemWithoutRules(): void
    {
        $this->expectException(SheetNotFound::class);
        $this->expectExceptionMessageIsOrContains('No sheet rules are known for the system other.');

        $this->sheets->create('sheet-1', 'member-1', 'other', 'Wren', Systems::attributes());
    }

    public function testItRefusesASheetWithoutAnAttributeOfItsSystem(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no value for the attribute "con" of its system.');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 10, 'dex' => 10, 'luck' => 0]);
    }

    public function testItRefusesAnAttributeOfAnotherSystem(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The system of the sheet sheet-1 has no attribute "wis".');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', [...Systems::attributes(), 'wis' => 10]);
    }

    public function testItRefusesAnAttributeBelowItsBounds(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The attribute "str" is 1 to 20, not 0.');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', [...Systems::attributes(), 'str' => 0]);
    }

    public function testItRefusesAnAttributeAboveItsBounds(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The attribute "dex" is 1 to 20, not 21.');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', [...Systems::attributes(), 'dex' => 21]);
    }

    public function testItRefusesALevelBeyondTheRules(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The rules of the system lanterns go to level 10.');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(), 11);
    }

    public function testItRefusesASheetWhoseIdentifierIsTaken(): void
    {
        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        try {
            $this->sheets->create('sheet-1', 'member-2', 'lanterns', 'Ash', Systems::attributes());
            self::fail('A taken identifier is kept.');
        } catch (SheetConflict) {
            self::assertCount(1, $this->observed->events);
            self::assertSame('Wren', $this->sheets->get('sheet-1')->name);
        }
    }

    public function testItRefusesASheetItDoesNotHold(): void
    {
        $this->expectException(SheetNotFound::class);
        $this->expectExceptionMessageIsOrContains('No sheet has the identifier sheet-9.');

        $this->sheets->get('sheet-9');
    }

    public function testItRenamesASheet(): void
    {
        $this->created();

        $sheet = $this->sheets->rename('sheet-1', 'Wren the Bold');

        self::assertSame('Wren the Bold', $sheet->name);
        self::assertSame(2, $sheet->version);
        self::assertEquals([new SheetChanged('sheet-1', Change::Name)], $this->observed->events);
    }

    public function testAChangeThatChangesNothingKeepsAndTellsNothing(): void
    {
        $this->created();
        $this->sheets->putItem('sheet-1', new Item('rope', 'Rope'));
        $this->sheets->join('sheet-1', 'campaign-1');

        $this->observed->events = [];

        $this->sheets->rename('sheet-1', 'Wren');
        $this->sheets->setAttribute('sheet-1', 'str', 14);
        $this->sheets->setLevel('sheet-1', 3);
        $this->sheets->putItem('sheet-1', new Item('rope', 'Rope'));
        $this->sheets->equip('sheet-1', 'rope', false);
        $this->sheets->restore('sheet-1', 'ki');
        $this->sheets->setField('sheet-1', 'campaign-1', 'note', null);

        $sheet = $this->sheets->get('sheet-1');

        self::assertSame(3, $sheet->version);
        self::assertSame([], $this->observed->events);
    }

    public function testItSetsAnAttributeWithinItsBounds(): void
    {
        $this->created();

        $sheet = $this->sheets->setAttribute('sheet-1', 'str', 20);

        self::assertSame(['str' => 20, 'dex' => 12, 'con' => 10, 'luck' => 0], $sheet->attributes);
        self::assertEquals([new SheetChanged('sheet-1', Change::Attribute)], $this->observed->events);
        self::assertSame(1, $this->sheets->setAttribute('sheet-1', 'str', 1)->attributes['str']);
    }

    public function testItRefusesAnAttributeSetBeyondItsBounds(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The attribute "str" is 1 to 20, not 21.');

        $this->sheets->setAttribute('sheet-1', 'str', 21);
    }

    public function testItSetsAnAttributeWithoutBoundsToAnyValue(): void
    {
        $this->created();

        self::assertSame(-1_000_000, $this->sheets->setAttribute('sheet-1', 'luck', -1_000_000)->attributes['luck']);
    }

    public function testItRefusesAnAttributeSetThatIsNotOfTheSystem(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The system of the sheet sheet-1 has no attribute "wis".');

        $this->sheets->setAttribute('sheet-1', 'wis', 10);
    }

    public function testItSetsTheLevelAndKeepsTheChargesSpent(): void
    {
        $this->created();
        $this->sheets->spend('sheet-1', 'ki', 3);
        $this->observed->events = [];

        $sheet = $this->sheets->setLevel('sheet-1', 1);

        self::assertSame(1, $sheet->level);
        self::assertSame(['ki' => 3], $sheet->spent);
        self::assertSame(0, $this->sheets->compute('sheet-1')->pools['ki']->remaining());
        self::assertEquals([new SheetChanged('sheet-1', Change::Level)], $this->observed->events);
        self::assertSame(10, $this->sheets->setLevel('sheet-1', 10)->level);
    }

    public function testItRefusesALevelSetBeyondTheRules(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The rules of the system lanterns go to level 10.');

        $this->sheets->setLevel('sheet-1', 11);
    }

    public function testItAddsReplacesEquipsAndRemovesItems(): void
    {
        $this->created();

        $this->sheets->putItem('sheet-1', new Item('mail', 'Chain mail', bonuses: ['armour' => 5]));
        $this->sheets->putItem('sheet-1', new Item('rope', 'Rope'));
        self::assertSame(11, $this->sheets->compute('sheet-1')->derived['defence']);

        $sheet = $this->sheets->equip('sheet-1', 'mail');
        self::assertTrue($sheet->item('mail')?->equipped);
        self::assertSame(16, $this->sheets->compute('sheet-1')->derived['defence']);

        $sheet = $this->sheets->putItem('sheet-1', new Item('mail', 'Fine chain mail', 1, true, ['armour' => 6]));
        self::assertSame(['mail', 'rope'], array_keys($sheet->items));
        self::assertSame('Fine chain mail', $sheet->item('mail')?->name);
        self::assertSame(17, $this->sheets->compute('sheet-1')->derived['defence']);

        $sheet = $this->sheets->equip('sheet-1', 'mail', false);
        $mail = $sheet->item('mail');
        self::assertNotNull($mail);
        self::assertFalse($mail->equipped);
        self::assertSame('Fine chain mail', $mail->name);

        $sheet = $this->sheets->removeItem('sheet-1', 'mail');
        self::assertSame(['rope'], array_keys($sheet->items));
        self::assertSame(7, $sheet->version);
        self::assertEquals(array_fill(0, 6, new SheetChanged('sheet-1', Change::Equipment)), $this->observed->events);
    }

    public function testItRefusesToEquipAnItemTheSheetDoesNotHold(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no item shield.');

        $this->sheets->equip('sheet-1', 'shield');
    }

    public function testItRefusesToRemoveAnItemTheSheetDoesNotHold(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no item shield.');

        $this->sheets->removeItem('sheet-1', 'shield');
    }

    public function testItSpendsAndRestoresCharges(): void
    {
        $this->created();

        self::assertSame(['ki' => 1], $this->sheets->spend('sheet-1', 'ki')->spent);
        self::assertSame(['ki' => 3], $this->sheets->spend('sheet-1', 'ki', 2)->spent);
        self::assertSame(0, $this->sheets->compute('sheet-1')->pools['ki']->remaining());
        self::assertSame(['ki' => 2], $this->sheets->restore('sheet-1', 'ki', 1)->spent);
        self::assertSame([], $this->sheets->restore('sheet-1', 'ki', 2)->spent);
        self::assertSame(['hit_points' => 24], $this->sheets->spend('sheet-1', 'hit_points', 24)->spent);
        self::assertSame(['hit_points' => 24, 'ki' => 3], $this->sheets->spend('sheet-1', 'ki', 3)->spent);
        self::assertSame(['hit_points' => 24], $this->sheets->restore('sheet-1', 'ki')->spent);
        self::assertSame([], $this->sheets->restore('sheet-1', 'hit_points', 1_000)->spent);
        self::assertEquals(array_fill(0, 8, new SheetChanged('sheet-1', Change::Charges)), $this->observed->events);
    }

    public function testItSpendsEveryChargeLeft(): void
    {
        $this->created(10);

        self::assertSame(['ki' => 10], $this->sheets->spend('sheet-1', 'ki', 10)->spent);
    }

    public function testItRefusesToSpendMoreChargesThanAreLeft(): void
    {
        $this->created();
        $this->sheets->spend('sheet-1', 'ki', 2);

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The pool "ki" of the sheet sheet-1 has 1 charges left, fewer than 2.');

        $this->sheets->spend('sheet-1', 'ki', 2);
    }

    public function testItRefusesToSpendFromAValueThatIsNotAPool(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The rules of the system lanterns have no pool "defence".');

        $this->sheets->spend('sheet-1', 'defence');
    }

    public function testItRefusesToRestoreAValueThatIsNotAPool(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The rules of the system lanterns have no pool "carry".');

        $this->sheets->restore('sheet-1', 'carry');
    }

    public function testItSpendsAndRestoresUpToTheMostChargesAtOnce(): void
    {
        $sheets = new CharacterSheets($this->store, new StaticRuleBook(new SheetRules(Systems::lanterns(), ['stamina' => 'luck'], ['stamina'])));
        $sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', [...Systems::attributes(), 'luck' => 5_000]);
        $sheets->spend('sheet-1', 'stamina', CharacterSheets::MAX_CHARGES);

        self::assertSame(['stamina' => 2_000], $sheets->spend('sheet-1', 'stamina', CharacterSheets::MAX_CHARGES)->spent);
        self::assertSame(['stamina' => 1_000], $sheets->restore('sheet-1', 'stamina', CharacterSheets::MAX_CHARGES)->spent);
    }

    public function testItRefusesToSpendNoCharge(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('Charges are spent or restored 1 to 1000 at once.');

        $this->sheets->spend('sheet-1', 'ki', 0);
    }

    public function testItRefusesToSpendTooManyChargesAtOnce(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('Charges are spent or restored 1 to 1000 at once.');

        $this->sheets->spend('sheet-1', 'ki', 1_001);
    }

    public function testItRefusesToRestoreNoCharge(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('Charges are spent or restored 1 to 1000 at once.');

        $this->sheets->restore('sheet-1', 'ki', 0);
    }

    public function testItRefusesToRestoreTooManyChargesAtOnce(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);

        $this->sheets->restore('sheet-1', 'ki', 1_001);
    }

    public function testItJoinsAndLeavesCampaignsWithTheirOwnFields(): void
    {
        $this->created();

        $sheet = $this->sheets->join('sheet-1', 'campaign-1');
        self::assertSame(['campaign-1' => []], $sheet->campaigns);
        self::assertSame(2, $sheet->version);

        $this->sheets->join('sheet-1', 'campaign-2');
        $this->sheets->setField('sheet-1', 'campaign-1', 'faction', 'Lamplighters');
        $this->sheets->setField('sheet-1', 'campaign-1', 'downtime', 4);

        $sheet = $this->sheets->setField('sheet-1', 'campaign-2', 'trusted', true);
        self::assertSame(['faction' => 'Lamplighters', 'downtime' => 4], $sheet->fields('campaign-1'));
        self::assertSame(['trusted' => true], $sheet->fields('campaign-2'));

        $sheet = $this->sheets->setField('sheet-1', 'campaign-1', 'faction', null);
        self::assertSame(['downtime' => 4], $sheet->fields('campaign-1'));

        $sheet = $this->sheets->leave('sheet-1', 'campaign-1');
        self::assertSame(['campaign-2' => ['trusted' => true]], $sheet->campaigns);
        self::assertSame(8, $sheet->version);
        self::assertEquals([
            new CampaignJoined('sheet-1', 'campaign-1'),
            new CampaignJoined('sheet-1', 'campaign-2'),
            new SheetChanged('sheet-1', Change::Field),
            new SheetChanged('sheet-1', Change::Field),
            new SheetChanged('sheet-1', Change::Field),
            new SheetChanged('sheet-1', Change::Field),
            new CampaignLeft('sheet-1', 'campaign-1'),
        ], $this->observed->events);
        self::assertSame('campaign-1', $this->observed->events[0] instanceof CampaignJoined ? $this->observed->events[0]->campaign : null);
        self::assertSame('campaign-1', $this->observed->events[6] instanceof CampaignLeft ? $this->observed->events[6]->campaign : null);
    }

    public function testItRefusesToJoinACampaignTwice(): void
    {
        $this->created();
        $this->sheets->join('sheet-1', 'campaign-1');

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 already joined the campaign campaign-1.');

        $this->sheets->join('sheet-1', 'campaign-1');
    }

    public function testItRefusesToJoinACampaignThatIsNotAnIdentifier(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign');

        $this->sheets->join('sheet-1', 'campaign 1');
    }

    public function testItRefusesToLeaveACampaignTheSheetDidNotJoin(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 did not join the campaign campaign-1.');

        $this->sheets->leave('sheet-1', 'campaign-1');
    }

    public function testItRefusesAFieldOfACampaignTheSheetDidNotJoin(): void
    {
        $this->created();

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 did not join the campaign campaign-1.');

        $this->sheets->setField('sheet-1', 'campaign-1', 'faction', 'Lamplighters');
    }

    public function testItRefusesACampaignThatIsNotAnIdentifierBeforeLookingItUp(): void
    {
        $this->created();

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign');

        $this->sheets->setField('sheet-1', '1st', 'faction', 'x');
    }

    public function testItRefusesAFieldKeyThatIsNotOne(): void
    {
        $this->created();
        $this->sheets->join('sheet-1', 'campaign-1');

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The key of a field "Faction"');

        $this->sheets->setField('sheet-1', 'campaign-1', 'Faction', null);
    }

    public function testItErasesASheet(): void
    {
        $this->created();

        $this->sheets->delete('sheet-1');

        self::assertNull($this->store->sheet('sheet-1'));
        self::assertEquals([new SheetDeleted('sheet-1')], $this->observed->events);
    }

    public function testItRefusesToEraseASheetItDoesNotHold(): void
    {
        $this->expectException(SheetNotFound::class);

        $this->sheets->delete('sheet-1');
    }

    public function testItComputesASheetWithItsAdjustments(): void
    {
        $this->created();

        self::assertSame(2, $this->sheets->compute('sheet-1')->derived['str_mod']);
        self::assertSame(-1, $this->sheets->compute('sheet-1', ['str' => -5])->derived['str_mod']);
    }

    public function testItRefusesToComputeASheetWhoseSystemHasNoRules(): void
    {
        $this->created();
        $sheets = new CharacterSheets($this->store, new StaticRuleBook());

        $this->expectException(SheetNotFound::class);
        $this->expectExceptionMessageIsOrContains('No sheet rules are known for the system lanterns.');

        $sheets->compute('sheet-1');
    }

    public function testAnAttributeWhoseKeyIsMadeOfDigitsKeepsIt(): void
    {
        $sheets = new CharacterSheets($this->store, new StaticRuleBook(new SheetRules(Systems::lanterns(['1', '7']), ['str_mod' => '(str - 10) / 2'])));
        $sheet = $sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(['1', '7']));

        self::assertSame(Systems::attributes(['1', '7']), $sheet->attributes);

        // As JSON: PHP makes integers of these keys, which the declared types do not say.
        self::assertSame('{"str":14,"dex":12,"con":10,"luck":0,"1":9,"7":4}', json_encode($sheets->setAttribute('sheet-1', '1', 9)->attributes));

        $computed = $sheets->compute('sheet-1', array_fill_keys($this->digits(), 2));
        self::assertSame([11, 6, 2], [$computed->value('1'), $computed->value('7'), $computed->value('str_mod')]);
    }

    /**
     * @return list<string>
     */
    private function digits(): array
    {
        return ['1', '7'];
    }

    public function testAnUnknownAttributeWhoseKeyIsMadeOfDigitsIsRefused(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The system of the sheet sheet-1 has no attribute "1".');

        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(['1']));
    }

    public function testItWorksWithoutAnObserver(): void
    {
        $sheets = new CharacterSheets($this->store, new StaticRuleBook(Systems::rules()));
        $sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        self::assertSame('Wren II', $sheets->rename('sheet-1', 'Wren II')->name);
        self::assertSame([], $this->observed->events);
    }

    private function created(int $level = 3): void
    {
        $this->sheets->create('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(), $level);
        $this->observed->events = [];
    }
}
