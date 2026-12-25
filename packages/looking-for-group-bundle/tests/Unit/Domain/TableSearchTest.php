<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Domain;

use Phil\Listings\Criteria;
use Phil\Listings\Criterion;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(TableSearch::class)]
final class TableSearchTest extends TestCase
{
    public function testASearchWantsOnlyTheKindSoughtByDefault(): void
    {
        $search = new TableSearch(PostKind::Table, PlacePreference::online());

        self::assertSame(PostKind::Table, $search->sought);
        self::assertSame([], $search->systems);
        self::assertSame([], $search->languages);
        self::assertNull($search->seats);
        self::assertFalse($search->forBeginners);
        self::assertSame([], $search->safetyTools);
        self::assertNull($search->availability);
        self::assertSame(60, $search->minimumOverlap);
        self::assertSame(20, $search->limit);
        self::assertSame(['lfg.kind'], array_map(static fn (Criterion $criterion): string => $criterion->name, $search->criteria()->all()));
        self::assertSame(['table'], $search->criteria()->get('lfg.kind')?->choices);
    }

    #[TestWith(['fr_CA', 'fr', true])]
    #[TestWith(['fr', 'fr-CA', true])]
    #[TestWith(['fr-FR', 'fr-CA', true])]
    #[TestWith(['en', 'fr-CA', false])]
    public function testARegionalLanguageMeetsItsBaseLanguage(string $posted, string $wanted, bool $meets): void
    {
        $post = new TableDetails(PostKind::Table, ['srd-5.2'], [$posted], Seats::of(4))->criteria();

        self::assertSame($meets, $post->meets(new TableSearch(PostKind::Table, PlacePreference::online(), languages: [$wanted])->criteria()));
    }

    public function testASearchWantsWhatItIsGiven(): void
    {
        $search = new TableSearch(
            PostKind::Players,
            PlacePreference::near('Montréal'),
            ['fate-core', 'fate-core'],
            ['FR'],
            Seats::of(4),
            true,
            [SafetyTool::XCard, SafetyTool::XCard],
            null,
            1,
            1,
        );

        $criteria = $search->criteria();

        self::assertSame(['lfg.kind', 'lfg.system', 'lfg.language', 'lfg.seats', 'lfg.beginners', 'lfg.safety'], array_map(static fn (Criterion $criterion): string => $criterion->name, $criteria->all()));
        self::assertSame(['players'], $criteria->get('lfg.kind')?->choices);
        self::assertSame(['fate-core'], $criteria->get('lfg.system')?->choices);
        self::assertSame(['fr'], $criteria->get('lfg.language')?->choices);
        self::assertSame([1, 4], [$criteria->get('lfg.seats')?->min, $criteria->get('lfg.seats')?->max]);
        self::assertTrue($criteria->get('lfg.beginners')?->flag);
        self::assertSame(['x-card'], $criteria->get('lfg.safety')?->choices);
        self::assertSame([SafetyTool::XCard], $search->safetyTools);
        self::assertSame(1, $search->minimumOverlap);
        self::assertSame(1, $search->limit);
    }

    public function testASearchAcceptsAWholeWeekAndAHundredResults(): void
    {
        $search = new TableSearch(PostKind::Table, PlacePreference::online(), minimumOverlap: 10_080, limit: 100);

        self::assertSame(10_080, $search->minimumOverlap);
        self::assertSame(100, $search->limit);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function invalidSearches(): iterable
    {
        yield 'no overlap' => [0, 20, 'A minimum overlap is 1 to 10080 minutes of a week; 0 is out of bounds.'];
        yield 'more than a week' => [10_081, 20, 'A minimum overlap is 1 to 10080 minutes of a week; 10081 is out of bounds.'];
        yield 'no result' => [60, 0, 'A search shows 1 to 100 posts; 0 is out of bounds.'];
        yield 'too many results' => [60, 101, 'A search shows 1 to 100 posts; 101 is out of bounds.'];
    }

    #[DataProvider('invalidSearches')]
    public function testASearchOutOfBoundsIsRefused(int $minimumOverlap, int $limit, string $message): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TableSearch(PostKind::Table, PlacePreference::online(), minimumOverlap: $minimumOverlap, limit: $limit);
    }

    public function testASearchRefusesTooManySystemsOrLanguages(): void
    {
        foreach ([[['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'], []], [[], ['aa', 'ab', 'ac', 'ad', 'ae', 'af', 'ag', 'ah', 'ai']]] as [$systems, $languages]) {
            try {
                new TableSearch(PostKind::Table, PlacePreference::online(), $systems, $languages);
                self::fail('A search with too many values was made.');
            } catch (InvalidPost $invalidPost) {
                self::assertStringStartsWith('A post or a search names 0 to 8 distinct ', $invalidPost->getMessage());
            }
        }
    }

    public function testASearchMeetsTheDetailsItLooksFor(): void
    {
        $table = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), true, [SafetyTool::XCard])->criteria();

        self::assertTrue($table->meets(new TableSearch(PostKind::Table, PlacePreference::online(), ['srd-5.2', 'fate-core'], ['fr'], Seats::of(4), true, [SafetyTool::XCard, SafetyTool::OpenDoor])->criteria()));
        self::assertFalse($table->meets(new TableSearch(PostKind::Players, PlacePreference::online())->criteria()));
        self::assertFalse($table->meets(new TableSearch(PostKind::Table, PlacePreference::online(), seats: Seats::of(5))->criteria()));
        self::assertFalse($table->meets(new TableSearch(PostKind::Table, PlacePreference::online(), safetyTools: [SafetyTool::OpenDoor])->criteria()));
        self::assertInstanceOf(Criteria::class, $table);
    }

    public function testASearchWantsTheFormatAndTemplateGiven(): void
    {
        $search = new TableSearch(PostKind::Table, PlacePreference::online(), format: GameFormat::OneShot, template: 'intro-1');

        self::assertSame(GameFormat::OneShot, $search->format);
        self::assertSame('intro-1', $search->template);
        self::assertSame(['lfg.kind', 'lfg.format', 'lfg.template'], array_map(static fn (Criterion $criterion): string => $criterion->name, $search->criteria()->all()));
        self::assertSame(['one-shot'], $search->criteria()->get('lfg.format')?->choices);
        self::assertSame(['intro-1'], $search->criteria()->get('lfg.template')?->choices);
        self::assertNull(new TableSearch(PostKind::Table, PlacePreference::online())->template);
    }

    public function testASearchRefusesAnInvalidTemplateKey(): void
    {
        $this->expectException(InvalidPost::class);

        new TableSearch(PostKind::Table, PlacePreference::online(), template: 'Intro');
    }
}
