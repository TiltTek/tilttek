<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Translator;
use Tilttek\Generator\Definition\Attribution;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Loading\Reader;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\Field;
use Tilttek\RandomCharacter\PointBuy;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacter\StatMethod;
use Tilttek\RandomCharacter\Stats;
use Tilttek\RandomCharacterBundle\Infrastructure\View\AttributeView;
use Tilttek\RandomCharacterBundle\Infrastructure\View\CharacterPresenter;
use Tilttek\RandomCharacterBundle\Infrastructure\View\CharacterView;
use Tilttek\RandomCharacterBundle\Infrastructure\View\FieldView;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Wording;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

#[CoversClass(AttributeView::class)]
#[CoversClass(CharacterPresenter::class)]
#[CoversClass(CharacterView::class)]
#[CoversClass(FieldView::class)]
#[UsesClass(Labels::class)]
#[UsesClass(Wording::class)]
final class CharacterPresenterTest extends TestCase
{
    public function testTheAttributesAreNamedInTheLanguageOfThePage(): void
    {
        $view = $this->present('fr', $this->rules(['wits', 'grit']), ['grit' => 2, 'wits' => 5]);

        // In the order of the rules, and "Wits" says that it is in English.
        self::assertEquals([
            new AttributeView(new Wording('Wits', 'en'), null, 5),
            new AttributeView(new Wording('Cran'), new Wording('GRT', 'en'), 2),
        ], $view->attributes);
        self::assertSame(['lanterns.wanderer', 'seed-1', 'fr'], [$view->rules, $view->seed, $view->lang]);
        self::assertNull($view->pointsLeft);
        self::assertSame('fr-CA', $this->present('fr_CA', $this->rules(['grit']), ['grit' => 2])->lang);
    }

    /**
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function translations(): iterable
    {
        yield 'the language of the page' => ['fr', ['grit'], ['System', 'French']];
        yield 'the locale and its language' => ['fr_CA', ['grit'], ['System', 'French', 'Canadian']];
        yield 'a locale written with a hyphen' => ['fr-CA', ['grit'], ['System', 'French', 'Canadian']];
        yield 'a name shown in English for want of another' => ['fr', ['wits'], ['System', 'French', 'English']];
        yield 'a page in another language' => ['es', ['grit'], ['System', 'English']];
        yield 'a locale with a script' => ['zh_Hans', ['grit'], ['System', 'English']];
    }

    /**
     * @param list<string> $attributes
     * @param list<string> $expected
     */
    #[DataProvider('translations')]
    public function testTheSourcesAreThoseOfTheTextsShown(string $locale, array $attributes, array $expected): void
    {
        $view = $this->present($locale, $this->rules($attributes, abbreviated: false), array_fill_keys($attributes, 3));

        preg_match_all('/by the (\w+) hand/', $view->sources, $found);
        sort($found[1]);
        sort($expected);
        self::assertSame($expected, $found[1]);
    }

    /**
     * @return iterable<string, array{array<string, string|list<string>>, string, ?string}>
     */
    public static function titles(): iterable
    {
        yield 'its name' => [['name' => 'Wren'], 'Wren', 'en'];
        yield 'a blank name' => [['name' => '  '], 'Lanterns wanderer', null];
        yield 'several names' => [['name' => ['Wren', 'Asa']], 'Lanterns wanderer', null];
        yield 'no name' => [[], 'Lanterns wanderer', null];
    }

    /**
     * @param array<string, string|list<string>> $fields
     */
    #[DataProvider('titles')]
    public function testACharacterIsTitledByItsNameOrByItsRules(array $fields, string $title, ?string $lang): void
    {
        $rules = new CreationRules('lanterns.wanderer', 'lanterns', fields: [Field::generated('name', 'names.sea')]);
        $view = $this->presenter('fr')->present(new RandomCharacter('lanterns.wanderer', 'lanterns', 'seed-1', fields: $fields), $rules);

        self::assertSame([$title, $lang], [$view->title->text, $view->title->lang]);
        self::assertSame([], $view->attributes);
        self::assertStringContainsString('by the System hand', $view->sources);
    }

    public function testAFieldSaysTheLanguageOfItsTable(): void
    {
        $rules = new CreationRules('lanterns.wanderer', 'lanterns', fields: [
            Field::generated('place', 'place'),
            Field::generated('name', 'names.{place}'),
            Field::rolled('age', '1d6'),
        ]);
        $character = static fn (string $place): RandomCharacter => new RandomCharacter('lanterns.wanderer', 'lanterns', 'seed-1', fields: ['place' => $place, 'name' => 'Wren', 'age' => 4]);
        $languages = static fn (CharacterView $view): array => array_map(static fn (FieldView $field): ?string => $field->lang, $view->fields);

        // "place" names no language: it has that of the configuration. "name" has that of the generator its place chose.
        self::assertSame(['es', null, null], $languages($this->presenter('fr', 'es')->present($character('river'), $rules)));
        self::assertSame(['es', 'en', null], $languages($this->presenter('fr', 'es')->present($character('sea'), $rules)));
        self::assertSame([null, 'fr', null], $languages($this->presenter('en')->present($character('river'), $rules)));

        $view = $this->presenter('en')->present($character('river'), $rules);
        self::assertSame(['Place', 'Name', 'Age'], array_map(static fn (FieldView $field): string => $field->label, $view->fields));
        self::assertSame(['river', 'Wren', 4], array_map(static fn (FieldView $field): int|string|array|null => $field->value, $view->fields));
    }

    public function testThePointsLeftAndTheTablesAreGiven(): void
    {
        $rules = new CreationRules('lanterns.wanderer', 'lanterns', new Stats(StatMethod::PointBuy, ['grit', 'wits'], pointBuy: new PointBuy(5, [1 => 0, 2 => 2, 3 => 4])));
        $table = new Attribution('The names of the river');
        $view = $this->presenter('en')->present(new RandomCharacter('lanterns.wanderer', 'lanterns', 'seed-1', ['grit' => 2, 'wits' => 2], attributions: [$table]), $rules);

        self::assertSame(1, $view->pointsLeft);
        self::assertSame([$table], $view->attributions);
    }

    public function testTheNoticesOfTheSystemAreEscaped(): void
    {
        $view = $this->present('en', $this->rules(['grit']), ['grit' => 3]);

        self::assertStringContainsString('&lt;b&gt;by the System hand&lt;/b&gt;', $view->sources);
        self::assertStringNotContainsString('<b>', $view->sources);
    }

    public function testACharacterOfOtherRulesIsRefused(): void
    {
        $this->expectException(InvalidEdit::class);

        $this->present('en', $this->rules(['grit', 'wits']), ['grit' => 3]);
    }

    /**
     * @param list<string> $attributes
     */
    private function rules(array $attributes, bool $abbreviated = true): CreationRules
    {
        return new CreationRules('lanterns.wanderer', $abbreviated ? 'lanterns' : 'plain', new Stats(StatMethod::Each, $attributes, '1d6'));
    }

    /**
     * @param array<string, int> $stats
     */
    private function present(string $locale, CreationRules $rules, array $stats): CharacterView
    {
        return $this->presenter($locale)->present(new RandomCharacter($rules->key, $rules->system, 'seed-1', $stats), $rules);
    }

    private function presenter(string $locale, string $tablesLocale = 'en'): CharacterPresenter
    {
        $translator = new Translator($locale);
        $generator = new Generator(new Reader()->catalog(['test' => ['generators' => [
            'place' => ['templates' => 'river'],
            'names.river' => ['locale' => 'fr', 'templates' => 'Wren'],
            'names.sea' => ['locale' => 'en', 'templates' => 'Wren'],
        ]]]));

        return new CharacterPresenter(new Systems($this->system('lanterns', ['en' => 'GRT']), $this->system('plain', [])), $generator, new Labels($translator), $translator, $tablesLocale);
    }

    /**
     * @param array<string, string> $abbreviations of the attribute `grit`
     */
    private function system(string $key, array $abbreviations): GameSystem
    {
        $source = static fn (string $who): Provenance => new Provenance($who, Licence::CcBy40, \sprintf('<b>by the %s hand</b>', $who));

        return new GameSystem($key, new Translations(['en' => 'Lanterns']), $source('System'), attributes: [
            new Attribute('grit', new Translations(['en' => 'Grit', 'fr' => 'Cran']), $source('System'), new Translations($abbreviations)),
            new Attribute('wits', new Translations(['en' => 'Wits']), $source('System')),
        ], translationSources: [
            'en' => [$source('English')],
            'fr' => [$source('French')],
            'fr_CA' => [$source('Canadian')],
            'pt' => [$source('Portuguese')],
        ]);
    }
}
