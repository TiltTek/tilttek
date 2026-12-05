<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\Policy\ProtectedItems;
use Tilttek\Crafting\RecipeBook;
use Tilttek\LarpCrafting\CraftingWindow;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;
use Tilttek\LarpCrafting\LarpRecipe;
use Tilttek\LarpCrafting\LarpRecipeBook;
use Tilttek\LarpCrafting\SkillRequirement;
use Tilttek\LarpCrafting\Tests\Unit\Fixture\Books;

#[CoversClass(LarpRecipeBook::class)]
#[CoversClass(LarpCraftRefused::class)]
final class LarpRecipeBookTest extends TestCase
{
    public function testTheBookAndItsRulesAreReadFromOneConfiguration(): void
    {
        $book = Books::book();

        self::assertSame(4, $book->book->count());
        self::assertSame('iron-sword', $book->recipe('iron-sword')->code);
        self::assertEquals(new LarpRecipe('iron-sword', [new SkillRequirement('smithing', 3)], 'forge', 30), $book->rules('iron-sword'));
        self::assertEquals(LarpRecipe::none('healing-potion'), $book->rules('healing-potion'));
        self::assertSame(CraftingWindow::Downtime, $book->rules('scroll')->window);
        self::assertSame([], $book->recipe('iron-sword')->attributes);
    }

    public function testTheBookIsWrittenBackWithTheRulesOfTheRecipesThatHaveSome(): void
    {
        $written = Books::book()->toArray();

        self::assertSame(['skills' => ['smithing' => 3], 'workshop' => 'forge', 'minutes' => 30, 'window' => 'field'], array_intersect_key($written['recipes']['iron-sword'], array_flip(LarpRecipe::KEYS)));
        self::assertSame(['kind', 'ingredients', 'outputs', 'returns', 'attributes'], array_keys($written['recipes']['healing-potion']));
        self::assertSame(['kind', 'ingredients', 'outputs', 'returns', 'attributes', 'skills', 'workshop', 'minutes', 'window'], array_keys($written['recipes']['scroll']));
        self::assertEquals(Books::book(), LarpRecipeBook::fromArray($written));
        self::assertSame($written, LarpRecipeBook::fromArray($written)->toArray());
    }

    public function testAnUnknownRecipeIsRefused(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The recipe book holds no recipe "dragon".'));
        Books::book()->rules('dragon');
    }

    public function testTheRefusalsOfTheRecipeBookAreWrapped(): void
    {
        try {
            LarpRecipeBook::fromArray(['recipes' => ['bad' => ['ingredients' => [], 'outputs' => [['item' => 'x']], 'minutes' => 5]]]);
            self::fail('An invalid recipe is refused.');
        } catch (InvalidLarpCrafting $invalidLarpCrafting) {
            self::assertSame('The recipe "bad" lists 1 to 16 ingredients; it has 0.', $invalidLarpCrafting->getMessage());
            self::assertInstanceOf(InvalidRecipe::class, $invalidLarpCrafting->getPrevious());
        }
    }

    public function testAConsumptionPolicyIsPassedOn(): void
    {
        $this->expectExceptionObject(InvalidLarpCrafting::because('The recipe "melt" consumes "crown", which no craft may consume.'));
        LarpRecipeBook::fromArray(['recipes' => ['melt' => ['ingredients' => [['item' => 'crown']], 'outputs' => [['item' => 'gold']]]]], new ProtectedItems(['crown']));
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function shapes(): iterable
    {
        yield 'recipes not a map' => [['recipes' => 'all'], 'The recipes of a book are a map of codes to recipes.'];
        yield 'a recipe not a map' => [['recipes' => ['x' => 'y']], 'The recipes of a book are a map of codes to recipes.'];
        yield 'a recipe under a number' => [['recipes' => [['minutes' => 3]]], 'The recipes of a book are a map of codes to recipes.'];
        yield 'an unknown key' => [['recipes' => ['x' => ['ingredients' => [['item' => 'a']], 'outputs' => [['item' => 'b']], 'time' => 3]]], 'The recipe "x" has no "time"; it knows kind, ingredients, outputs, returns, attributes.'];
        yield 'an unknown book key' => [['books' => []], 'A recipe book has no "books"; it knows recipes.'];
    }

    /**
     * @param array<mixed> $definition
     */
    #[DataProvider('shapes')]
    public function testShapesOutOfTheBookAreRefusedByTheRecipeBook(array $definition, string $refusal): void
    {
        $this->expectExceptionObject(InvalidLarpCrafting::because($refusal));
        LarpRecipeBook::fromArray($definition);
    }

    public function testAnEmptyConfigurationIsAnEmptyBook(): void
    {
        self::assertSame(0, LarpRecipeBook::fromArray([])->book->count());
    }

    public function testRulesNameARecipeOfTheBookOnce(): void
    {
        $book = RecipeBook::fromArray(['recipes' => ['bread' => ['ingredients' => [['item' => 'flour']], 'outputs' => [['item' => 'bread']]]]]);
        self::assertSame(5, new LarpRecipeBook($book, [new LarpRecipe('bread', minutes: 5)])->rules('bread')->minutes);

        try {
            new LarpRecipeBook($book, [new LarpRecipe('cake')]);
            self::fail('Rules of an unknown recipe are refused.');
        } catch (InvalidLarpCrafting $invalidLarpCrafting) {
            self::assertSame('The rules name the recipe "cake", which the book does not hold.', $invalidLarpCrafting->getMessage());
        }

        $this->expectExceptionObject(InvalidLarpCrafting::because('The rules of the recipe "bread" are given twice.'));
        new LarpRecipeBook($book, [new LarpRecipe('bread'), new LarpRecipe('bread')]);
    }
}
