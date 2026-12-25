<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignState;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\ConditionKind;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Sticker;

#[CoversClass(Condition::class)]
final class ConditionTest extends TestCase
{
    public function testEachShapeKeepsWhatItReads(): void
    {
        $unlocked = Condition::unlocked('vault');
        self::assertSame(ConditionKind::Unlocked, $unlocked->kind);
        self::assertSame('vault', $unlocked->element);
        self::assertNull($unlocked->sticker);
        self::assertSame([], $unlocked->terms);
        self::assertFalse($unlocked->isManual());

        $marked = Condition::marked('king', 'scarred');
        self::assertSame(ConditionKind::Marked, $marked->kind);
        self::assertSame('king', $marked->element);
        self::assertSame('scarred', $marked->sticker);

        self::assertSame(ConditionKind::Destroyed, Condition::destroyed('city')->kind);
        self::assertSame(ConditionKind::AllOf, Condition::allOf($unlocked)->kind);
        self::assertSame(ConditionKind::AnyOf, Condition::anyOf($unlocked)->kind);
        self::assertSame([$unlocked, $marked], Condition::allOf($unlocked, $marked)->terms);
        self::assertSame([$unlocked], Condition::allOf(...['first' => $unlocked])->terms);
        self::assertSame([$marked], Condition::anyOf(...['first' => $marked])->terms);

        $manual = Condition::manual();
        self::assertSame(ConditionKind::Manual, $manual->kind);
        self::assertNull($manual->element);
        self::assertTrue($manual->isManual());
    }

    public function testEachShapeChecksItsValues(): void
    {
        foreach ([
            static fn (): Condition => Condition::unlocked('a b'),
            static fn (): Condition => Condition::destroyed('a b'),
            static fn (): Condition => Condition::marked('a b', 's'),
        ] as $make) {
            try {
                $make();
                self::fail('An identifier out of its shape is accepted.');
            } catch (InvalidLegacyCampaign $refused) {
                self::assertStringStartsWith('The identifier of an element is', $refused->getMessage());
            }
        }

        $this->expectException(InvalidLegacyCampaign::class);
        $this->expectExceptionMessageIsOrContains('The slug of a sticker is');
        Condition::marked('king', 'Scarred');
    }

    public function testACombinationHasOneToEightTerms(): void
    {
        $term = Condition::unlocked('a');
        self::assertCount(8, Condition::anyOf(...array_fill(0, 8, $term))->terms);

        foreach ([[], array_fill(0, 9, $term)] as $terms) {
            foreach ([Condition::allOf(...), Condition::anyOf(...)] as $combine) {
                try {
                    $combine(...$terms);
                    self::fail('A combination of '.\count($terms).' terms is accepted.');
                } catch (InvalidLegacyCampaign $refused) {
                    self::assertSame('A combined condition has 1 to 8 terms.', $refused->getMessage());
                }
            }
        }
    }

    public function testAManualConditionStandsAlone(): void
    {
        $this->expectException(InvalidLegacyCampaign::class);
        $this->expectExceptionMessageIsOrContains('A manual condition stands alone, never inside another.');
        Condition::anyOf(Condition::unlocked('a'), Condition::manual());
    }

    public function testCombinationsNestThreeDeep(): void
    {
        $leaf = Condition::unlocked('a');
        $three = Condition::allOf($leaf, Condition::anyOf($leaf, Condition::allOf($leaf)));
        self::assertCount(2, $three->terms);

        $this->expectException(InvalidLegacyCampaign::class);
        $this->expectExceptionMessageIsOrContains('Combined conditions nest 3 deep at most.');
        Condition::anyOf($leaf, $three);
    }

    public function testItIsReadAgainstWhatTheCampaignHasBecome(): void
    {
        $elements = [new Element('city', 'c', 'city', 'City', true), new Element('vault', 'c', 'place', 'Vault'), new Element('king', 'c', 'npc', 'King', true)];
        $occasion = new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'm');
        $start = CampaignState::replay($elements, []);
        $after = CampaignState::replay($elements, [
            new PermanentChange('c', 1, ChangeKind::Destroyed, 'city', $occasion),
            new PermanentChange('c', 2, ChangeKind::Marked, 'king', $occasion, new Sticker('scarred')),
        ]);

        $cityFalls = Condition::destroyed('city');
        $vaultFound = Condition::unlocked('vault');
        $kingScarred = Condition::marked('king', 'scarred');

        self::assertFalse($cityFalls->isMetBy($start));
        self::assertTrue($cityFalls->isMetBy($after));
        self::assertFalse($vaultFound->isMetBy($after));
        self::assertTrue(Condition::unlocked('city')->isMetBy($after), 'A destroyed element was unlocked before.');
        self::assertFalse($kingScarred->isMetBy($start));
        self::assertTrue($kingScarred->isMetBy($after));
        self::assertFalse(Condition::marked('king', 'crowned')->isMetBy($after));
        self::assertTrue(Condition::allOf($cityFalls, $kingScarred)->isMetBy($after));
        self::assertFalse(Condition::allOf($cityFalls, $vaultFound)->isMetBy($after));
        self::assertTrue(Condition::anyOf($vaultFound, $kingScarred)->isMetBy($after));
        self::assertFalse(Condition::anyOf($vaultFound, $cityFalls)->isMetBy($start));
        self::assertFalse(Condition::manual()->isMetBy($after));
    }

    public function testItNamesTheElementsItReads(): void
    {
        self::assertSame(['a'], Condition::marked('a', 's')->elements());
        self::assertSame([], Condition::manual()->elements());
        self::assertSame(['a', 'b', 'c'], Condition::allOf(Condition::unlocked('a'), Condition::anyOf(Condition::destroyed('b'), Condition::unlocked('a')), Condition::destroyed('c'))->elements());
    }

    public function testItIsDataAnExportCarries(): void
    {
        $condition = Condition::anyOf(Condition::allOf(Condition::unlocked('a'), Condition::destroyed('b')), Condition::marked('c', 'scarred'));

        self::assertSame([
            'kind' => 'any-of',
            'terms' => [
                ['kind' => 'all-of', 'terms' => [['kind' => 'unlocked', 'element' => 'a'], ['kind' => 'destroyed', 'element' => 'b']]],
                ['kind' => 'marked', 'element' => 'c', 'sticker' => 'scarred'],
            ],
        ], $condition->jsonSerialize());
        self::assertSame(['kind' => 'manual'], Condition::manual()->jsonSerialize());
        self::assertSame(['kind' => 'week', 'week' => 12], Condition::week(12)->jsonSerialize());
    }

    public function testEveryShapeIsReadBack(): void
    {
        $deepest = Condition::anyOf(Condition::allOf(Condition::anyOf(Condition::unlocked('a'), Condition::destroyed('b')), Condition::marked('c', 'scarred')), Condition::week(3));

        foreach ([$deepest, Condition::manual(), Condition::allOf(...array_fill(0, 8, Condition::unlocked('a')))] as $condition) {
            self::assertEquals($condition, Condition::fromArray($condition->jsonSerialize()));
        }
    }

    public function testAStoredConditionIsCheckedAsItIsRead(): void
    {
        $leaf = ['kind' => 'unlocked', 'element' => 'a'];
        $deep = $leaf;

        for ($level = 0; $level < 4; ++$level) {
            $deep = ['kind' => 'all-of', 'terms' => [$deep]];
        }

        // The terms of the fourth level are not one: refusing the depth first proves that they are never read.
        $endless = ['kind' => 'any-of', 'terms' => 'not read'];

        for ($level = 0; $level < 3; ++$level) {
            $endless = ['kind' => 'any-of', 'terms' => [$endless]];
        }

        $nested = $leaf;

        for ($level = 0; $level < 400; ++$level) {
            $nested = ['kind' => 'all-of', 'terms' => [$nested]];
        }

        foreach ([
            ['"kind" is missing, or is not a text.', []],
            ['The kind of a condition is not one the library knows.', ['kind' => 'none-of']],
            ['"element" is missing, or is not a text.', ['kind' => 'destroyed']],
            ['"sticker" is missing, or is not a text.', ['kind' => 'marked', 'element' => 'a']],
            ['"week" is missing, or is not a whole number.', ['kind' => 'week', 'week' => '3']],
            ['A week of the calendar is numbered from 1 to 1000.', ['kind' => 'week', 'week' => 0]],
            ['"terms" is missing, or is not a list of 8 at most.', ['kind' => 'all-of']],
            ['"terms" is missing, or is not a list of 8 at most.', ['kind' => 'all-of', 'terms' => array_fill(0, 9, $leaf)]],
            ['"terms" is missing, or is not a list of 8 at most.', ['kind' => 'all-of', 'terms' => ['first' => $leaf]]],
            ['"terms.1.kind" is missing, or is not a text.', ['kind' => 'any-of', 'terms' => [$leaf, ['element' => 'a']]]],
            ['"terms.0" is missing, or is not an object.', ['kind' => 'any-of', 'terms' => ['a']]],
            ['A combined condition has 1 to 8 terms.', ['kind' => 'any-of', 'terms' => []]],
            ['A manual condition stands alone, never inside another.', ['kind' => 'any-of', 'terms' => [['kind' => 'manual']]]],
            ['Combined conditions nest 3 deep at most.', $deep],
            ['Combined conditions nest 3 deep at most.', $endless],
            ['Combined conditions nest 3 deep at most.', $nested],
        ] as [$message, $data]) {
            try {
                Condition::fromArray($data);
                self::fail('Accepted: '.$message);
            } catch (InvalidLegacyCampaign $refused) {
                self::assertSame($message, $refused->getMessage());
            }
        }
    }
}
