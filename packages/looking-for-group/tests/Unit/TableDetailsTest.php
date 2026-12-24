<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use DateTimeZone;
use Phil\Listings\Criterion;
use Phil\Listings\CriterionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(TableDetails::class)]
#[CoversClass(Values::class)]
#[UsesClass(Seats::class)]
#[UsesClass(PostKind::class)]
#[UsesClass(Availability::class)]
#[UsesClass(WeeklySlot::class)]
#[UsesClass(InvalidPost::class)]
final class TableDetailsTest extends TestCase
{
    public function testDetailsKeepEachValueOnceInTheOrderGiven(): void
    {
        $availability = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(4, '19:00', '23:00')]);
        $details = new TableDetails(
            PostKind::Table,
            ['srd-5.2', 'fate-core', 'srd-5.2'],
            ['fr_CA', 'EN', 'fr-ca'],
            Seats::of(3),
            true,
            [SafetyTool::XCard, SafetyTool::LinesAndVeils, SafetyTool::XCard],
            $availability,
        );

        self::assertSame(PostKind::Table, $details->kind);
        self::assertSame(['srd-5.2', 'fate-core'], $details->systems);
        self::assertSame(['fr-ca', 'en'], $details->languages);
        self::assertSame(3, $details->seats->count);
        self::assertTrue($details->forBeginners);
        self::assertSame([SafetyTool::XCard, SafetyTool::LinesAndVeils], $details->safetyTools);
        self::assertSame($availability, $details->availability);
    }

    public function testDetailsHaveNoSafetyToolNorAvailabilityAndAreNotForBeginnersUnlessSaid(): void
    {
        $details = new TableDetails(PostKind::Players, ['fate-core'], ['fr'], Seats::of(2));

        self::assertFalse($details->forBeginners);
        self::assertSame([], $details->safetyTools);
        self::assertNull($details->availability);
    }

    public function testTwoRegionsOfALanguageShareItsBaseChoice(): void
    {
        self::assertSame(['fr-ca', 'fr', 'fr-fr', 'zh-hant-tw', 'zh'], Values::languageChoices(['fr-ca', 'fr-fr', 'zh-hant-tw']));
    }

    public function testARegionalLanguageIsListedWithItsBaseLanguage(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr_CA', 'fr-FR', 'en', 'zh-Hant-TW'], Seats::of(4));

        self::assertSame(['fr-ca', 'fr-fr', 'en', 'zh-hant-tw'], $details->languages);
        self::assertSame(['fr-ca', 'fr', 'fr-fr', 'en', 'zh-hant-tw', 'zh'], $details->criteria()->get('lfg.language')?->choices);
    }

    public function testDetailsBecomeTheCriteriaOfTheListing(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2', 'fate-core'], ['fr', 'en'], Seats::of(4), true, [SafetyTool::XCard, SafetyTool::OpenDoor]);

        $criteria = $details->criteria();

        self::assertSame(['lfg.kind', 'lfg.system', 'lfg.language', 'lfg.seats', 'lfg.beginners', 'lfg.safety'], array_map(static fn (Criterion $criterion): string => $criterion->name, $criteria->all()));
        self::assertSame(['table'], $criteria->get('lfg.kind')?->choices);
        self::assertSame(['srd-5.2', 'fate-core'], $criteria->get('lfg.system')?->choices);
        self::assertSame(['fr', 'en'], $criteria->get('lfg.language')?->choices);
        self::assertSame([1, 4], [$criteria->get('lfg.seats')?->min, $criteria->get('lfg.seats')?->max]);
        self::assertSame(CriterionType::Flag, $criteria->get('lfg.beginners')?->type);
        self::assertTrue($criteria->get('lfg.beginners')->flag);
        self::assertSame(['x-card', 'open-door'], $criteria->get('lfg.safety')?->choices);
    }

    public function testATableWithoutSafetyToolListsNone(): void
    {
        $criteria = new TableDetails(PostKind::Players, ['fate-core'], ['fr'], Seats::of(2))->criteria();

        self::assertNull($criteria->get('lfg.safety'));
        self::assertFalse($criteria->get('lfg.beginners')?->flag);
        self::assertSame(['players'], $criteria->get('lfg.kind')?->choices);
        self::assertSame([2, 2], [$criteria->get('lfg.seats')?->min, $criteria->get('lfg.seats')?->max]);
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, string}>
     */
    public static function invalidDetails(): iterable
    {
        yield 'no system' => [[], ['fr'], 'A post or a search names 1 to 8 distinct game systems.'];
        yield 'nine systems' => [['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'], ['fr'], 'A post or a search names 1 to 8 distinct game systems.'];
        yield 'uppercase system' => [['SRD'], ['fr'], 'A game system is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "SRD" is not one.'];
        yield 'system starting with a dash' => [['-srd'], ['fr'], 'A game system is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "-srd" is not one.'];
        yield 'system with a space' => [['srd 5'], ['fr'], 'A game system is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "srd 5" is not one.'];
        yield 'system with a newline' => [["srd\n"], ['fr'], "A game system is named by its key, 1 to 64 lowercase letters, digits, \".\", \"_\" or \"-\"; \"srd\n\" is not one."];
        yield 'system of 65 characters' => [[str_repeat('a', 65)], ['fr'], 'A game system is named by its key, 1 to 64 lowercase letters, digits, ".", "_" or "-"; "'.str_repeat('a', 65).'" is not one.'];
        yield 'no language' => [['srd'], [], 'A post or a search names 1 to 8 distinct languages.'];
        yield 'nine languages' => [['srd'], ['aa', 'ab', 'ac', 'ad', 'ae', 'af', 'ag', 'ah', 'ai'], 'A post or a search names 1 to 8 distinct languages.'];
        yield 'one letter' => [['srd'], ['f'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "f" is not one.'];
        yield 'four letters' => [['srd'], ['fren'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "fren" is not one.'];
        yield 'leading space' => [['srd'], [' fr'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; " fr" is not one.'];
        yield 'trailing dash' => [['srd'], ['fr-'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "fr-" is not one.'];
        yield 'subtag of one' => [['srd'], ['fr-c'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "fr-c" is not one.'];
        yield 'subtag of nine' => [['srd'], ['fr-abcdefghi'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "fr-abcdefghi" is not one.'];
        yield 'four subtags' => [['srd'], ['zh-hans-cn-x1-y2'], 'A language is a BCP 47 tag such as "fr" or "fr-CA"; "zh-hans-cn-x1-y2" is not one.'];
        yield 'language with a newline' => [['srd'], ["fr\n"], "A language is a BCP 47 tag such as \"fr\" or \"fr-CA\"; \"fr\n\" is not one."];
    }

    /**
     * @param list<string> $systems
     * @param list<string> $languages
     */
    #[DataProvider('invalidDetails')]
    public function testInvalidDetailsAreRefused(array $systems, array $languages, string $message): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TableDetails(PostKind::Table, $systems, $languages, Seats::of(1));
    }

    public function testTheLongestValuesAreKept(): void
    {
        $details = new TableDetails(
            PostKind::Table,
            [str_repeat('a', 64), 'b', 'c', 'd', 'e', 'f', 'g', 'h.1_2-3'],
            ['zh-hans-cn-x1', 'ast', 'fr-abcdefgh', 'ad', 'ae', 'af', 'ag', 'ah'],
            Seats::of(1),
        );

        self::assertCount(8, $details->systems);
        self::assertSame('h.1_2-3', $details->systems[7]);
        self::assertCount(8, $details->languages);
        self::assertSame(8, Values::MAX_SYSTEMS);
        self::assertSame(8, Values::MAX_LANGUAGES);
    }
}
