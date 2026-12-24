<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Import;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Generator\Definition\Attribution;
use Tilttek\Generator\Draw;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Import\Budget;
use Tilttek\Generator\Import\Imported;
use Tilttek\Generator\Import\TemplateText;
use Tilttek\Generator\Import\Tracery\Action;
use Tilttek\Generator\Import\Tracery\FreeVariables;
use Tilttek\Generator\Import\Tracery\RuleParser;
use Tilttek\Generator\Import\Tracery\Tag;
use Tilttek\Generator\Import\Tracery\Text;
use Tilttek\Generator\Import\TraceryImporter;
use Tilttek\Generator\Tests\Unit\Fixture\Documents;

#[CoversClass(TraceryImporter::class)]
#[CoversClass(Budget::class)]
#[CoversClass(Imported::class)]
#[CoversClass(TemplateText::class)]
#[CoversClass(RuleParser::class)]
#[CoversClass(FreeVariables::class)]
#[CoversClass(Tag::class)]
#[CoversClass(Text::class)]
#[CoversClass(Action::class)]
final class TraceryImporterTest extends TestCase
{
    public function testPlainSymbolsBecomeListsAndTheOthersGenerators(): void
    {
        $imported = new TraceryImporter()->import('{"origin": ["#animal.capitalize# and #animal.a#", "#greeting#"], "greeting": "Hello", "animal": ["owl", "ox"], "noun": ["#animal.s#"], "big": ["#animal.capitalizeAll#"]}');

        self::assertSame('origin', $imported->start);
        self::assertSame([
            'generators' => [
                'origin' => ['locale' => 'en', 'templates' => ["{{ pick('animal')|upper_first }} and {{ pick('animal')|article('indefinite') }}", "{{ pick('greeting') }}"]],
                'noun' => ['locale' => 'en', 'templates' => ["{{ pick('animal')|plural }}"]],
                'big' => ['locale' => 'en', 'templates' => ["{{ pick('animal')|title }}"]],
            ],
            'lists' => [
                'greeting' => ['entries' => ['Hello']],
                'animal' => ['entries' => ['owl', 'ox']],
            ],
        ], $imported->document);

        $generator = new Generator($imported->catalog());
        self::assertSame(['owls', 'oxen'], $this->all($generator, 'noun'));
        self::assertSame(['Owl', 'Ox'], $this->all($generator, 'big'));
    }

    public function testTheSymbolToStartFromIsAlwaysAGenerator(): void
    {
        $imported = new TraceryImporter('names.', new Attribution('A grammar', 'CC0-1.0'), 'fr', 'first')->import('{"first": ["Ana", "Bo{b}"]}');

        self::assertSame('names.first', $imported->start);
        self::assertSame(['generators' => ['names.first' => ['locale' => 'fr', 'templates' => ['Ana', "{{ 'Bo{b}' }}"], 'source' => 'A grammar', 'licence' => 'CC0-1.0']]], $imported->document);
        self::assertSame(['Ana', 'Bo{b}'], $this->all(new Generator($imported->catalog('grammar.json')), 'names.first'));
    }

    public function testAnActionSetsAVariableThatTheGeneratorsDrawnAfterItReceive(): void
    {
        $imported = new TraceryImporter()->import(json_encode([
            'origin' => ['#[hero:#name#][place:#town#,city]story#'],
            'story' => ['#hero.capitalize# reached #place#. #moral#'],
            'moral' => ['#hero# rested.'],
            'name' => ['ada'],
            'town' => ['Ys'],
        ], \JSON_THROW_ON_ERROR));

        self::assertSame([
            "{% set v_hero = (pick('name')) %}{% set v_place = [(pick('town')), 'city'][between(0, 1)] %}{{ generate('story', with: {v_hero: v_hero, v_place: v_place}) }}",
        ], Documents::templates($imported, 'origin'));
        self::assertSame(["{{ v_hero|upper_first }} reached {{ v_place }}. {{ generate('moral', with: {v_hero: v_hero}) }}"], Documents::templates($imported, 'story'));

        $results = new Generator($imported->catalog())->draw('origin', new Draw(20))->results;
        self::assertContains('Ada reached Ys. ada rested.', $results);
        self::assertContains('Ada reached city. ada rested.', $results);
    }

    public function testAVariableSetInARuleIsReadInTheSameRule(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "[n:#name#]#n# and #n#, [e:]#e#!", "name": ["ana", "bo"]}');

        self::assertSame(["{% set v_n = (pick('name')) %}{{ v_n }} and {{ v_n }}, {% set v_e = '' %}{{ v_e }}!"], Documents::templates($imported, 'origin'));
        self::assertContains(new Generator($imported->catalog())->draw('origin')->first(), ['ana and ana, !', 'bo and bo, !']);
    }

    public function testAVariableShadowsTheSymbolOfItsName(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "#[name:Zed]name#", "name": ["ana"]}');

        self::assertSame(["{% set v_name = 'Zed' %}{{ v_name }}"], Documents::templates($imported, 'origin'));
        self::assertSame('Zed', new Generator($imported->catalog())->draw('origin')->first());
    }

    public function testATagWithActionsOnly(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "#[x:a]#<#x#>"}');

        self::assertSame("{% set v_x = 'a' %}<{{ v_x }}>", Documents::templates($imported, 'origin')[0]);
    }

    public function testABackslashKeepsTheNextCharacter(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "\\\\#no\\\\[tag\\\\] it\'s {{ x }} \\\\"}');

        self::assertSame("#no[tag] it's {{ x }} \\", new Generator($imported->catalog())->draw('origin')->first());
    }

    public function testNumbersAreTexts(): void
    {
        self::assertSame(['generators' => ['origin' => ['locale' => 'en', 'templates' => ["{{ pick('n') }}"]]], 'lists' => ['n' => ['entries' => ['1', '2.5']]]], new TraceryImporter()->import('{"origin": "#n#", "n": [1, 2.5]}')->document);
    }

    public function testTheVariablesAGeneratorReadsAreFoundThroughEveryLevel(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "#[a:1][b:2]one#", "one": "#two#", "two": "#[b:3]three#", "three": "#a##b#"}');

        self::assertSame(["{{ generate('two', with: {v_a: v_a}) }}"], Documents::templates($imported, 'one'));
        self::assertSame("{% set v_b = '3' %}{{ generate('three', with: {v_a: v_a, v_b: v_b}) }}", Documents::templates($imported, 'two')[0]);
        self::assertSame('13', new Generator($imported->catalog())->draw('origin')->first());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'not JSON' => ['{', 'tracery: Syntax error'];
        yield 'a list' => ['["a"]', 'tracery: a grammar is an object of 1 to 4096 symbols'];
        yield 'empty' => ['{}', 'tracery: a grammar is an object of 1 to 4096 symbols'];
        yield 'too deep' => ['{"origin": [["a"]]}', 'tracery > origin > 0: a rule is a text'];
        yield 'a bad symbol' => ['{"origin": "a", "a b": "c"}', 'tracery > a b: a symbol is a name of letters, digits, "_" and "-"'];
        yield 'no rule' => ['{"origin": []}', 'tracery > origin: a symbol has a rule, or a sequence of 1 to 4096 rules'];
        yield 'a map of rules' => ['{"origin": {"a": "b"}}', 'tracery > origin: a symbol has a rule, or a sequence of 1 to 4096 rules'];
        yield 'a rule that is not a text' => ['{"origin": [true]}', 'tracery > origin > 0: a rule is a text'];
        yield 'no start' => ['{"other": "a"}', 'tracery: the grammar has no symbol "origin" to start from'];
        yield 'an unknown symbol' => ['{"origin": "#nope#"}', 'tracery > origin: the symbol "nope" does not exist'];
        yield 'a variable never set first' => ['{"origin": "#story#", "story": "#hero#", "other": "[hero:x]"}', 'tracery > origin: the variable "hero" is read before any action sets it'];
        yield 'POP' => ['{"origin": "[hero:POP]"}', 'tracery > origin > 0: POP is not supported: a variable keeps its value for the rest of its rule'];
        yield 'a function action' => ['{"origin": "[go]"}', 'tracery > origin > 0: an action is "[name:rule]"; other actions are not supported'];
        yield 'a function action before a colon' => ['{"origin": "[go] a:b"}', 'tracery > origin > 0: an action is "[name:rule]"; other actions are not supported'];
        yield 'a bad variable' => ['{"origin": "[a-b:c]"}', 'tracery > origin > 0: "a-b" is not a name of a variable: letters, digits and "_"'];
        yield 'an open tag' => ['{"origin": "#a"}', 'tracery > origin > 0: "#" is not closed'];
        yield 'an open action' => ['{"origin": "[a:b"}', 'tracery > origin > 0: "[" is not closed'];
        yield 'an open tag in an action' => ['{"origin": "[a:#b]"}', 'tracery > origin > 0: "#" is not closed'];
        yield 'an unknown modifier' => ['{"origin": "#a.ed#", "a": "x"}', 'tracery > origin > 0: the modifier "ed" is not supported; the modifiers are "capitalize", "capitalizeAll", "a", "s"'];
        yield 'a modifier without symbol' => ['{"origin": "#.s#"}', 'tracery > origin > 0: a modifier follows a symbol'];
        yield 'a bad symbol in a tag' => ['{"origin": "#a b#"}', 'tracery > origin > 0: "a b" is not a symbol'];
        yield 'an action in a value' => ['{"origin": "[a:[b:c]]"}', "tracery > origin: an action inside an action's value is not supported"];
        yield 'a tag with an action in a value' => ['{"origin": "[a:#[b:c]d#]", "d": "x"}', "tracery > origin: an action inside an action's value is not supported"];
        yield 'too deep a nesting' => ['{"origin": "'.str_repeat('[a:', 17).str_repeat(']', 17).'"}', 'tracery > origin > 0: actions and tags nest at most 16 deep'];
        yield 'a scalar' => ['3', 'tracery: a grammar is an object of 1 to 4096 symbols'];
        yield 'a text' => ['"a"', 'tracery: a grammar is an object of 1 to 4096 symbols'];
        yield 'too deep a JSON' => ['{"origin": [[["a"]]]}', 'tracery: Maximum stack depth exceeded'];
        yield 'a symbol unknown in an action value' => ['{"origin": "[a:#nope#]"}', 'tracery > origin: the symbol "nope" does not exist'];
        yield 'an action in the value of a tag in an action, with its variable read elsewhere' => ['{"origin": "[a:#[b:c]d#]", "d": "x", "other": "#b#"}', "tracery > origin: an action inside an action's value is not supported"];
    }

    #[DataProvider('refusals')]
    public function testARefusalSaysWhere(string $json, string $message): void
    {
        $this->expectExceptionObject(new InvalidDefinition($message));

        new TraceryImporter()->import($json);
    }

    public function testAGrammarIsBounded(): void
    {
        $this->expectExceptionObject(InvalidDefinition::at('tracery', 'a grammar holds at most 1048576 bytes'));

        new TraceryImporter()->import('{"origin": "'.str_repeat('a', TraceryImporter::MAX_BYTES).'"}');
    }

    public function testASymbolMayBeMadeOfDigits(): void
    {
        $imported = new TraceryImporter(start: '1')->import('{"1": "#2#", "2": "two"}');

        self::assertSame(['generators' => ['1' => ['locale' => 'en', 'templates' => ["{{ pick('2') }}"]]], 'lists' => ['2' => ['entries' => ['two']]]], $imported->document);
        self::assertSame('two', new Generator($imported->catalog())->draw('1')->first());
    }

    public function testThePrefixMakesNames(): void
    {
        $this->expectExceptionObject(InvalidDefinition::at('tracery > origin', 'a symbol is a name of letters, digits, "_" and "-"'));

        new TraceryImporter('bad prefix.')->import('{"origin": "a"}');
    }

    public function testAPlainSymbolToStartFromMadeOfDigitsIsAGenerator(): void
    {
        $imported = new TraceryImporter(start: '1')->import('{"1": "x"}');

        self::assertSame(['generators' => ['1' => ['locale' => 'en', 'templates' => ['x']]]], $imported->document);
    }

    public function testThePrefixIsPutBeforeEveryName(): void
    {
        $imported = new TraceryImporter('p.')->import('{"origin": "#sub# #animal#", "sub": "#animal#!", "animal": ["owl"]}');

        self::assertSame([
            'generators' => [
                'p.origin' => ['locale' => 'en', 'templates' => ["{{ generate('p.sub') }} {{ pick('p.animal') }}"]],
                'p.sub' => ['locale' => 'en', 'templates' => ["{{ pick('p.animal') }}!"]],
            ],
            'lists' => ['p.animal' => ['entries' => ['owl']]],
        ], $imported->document);
        self::assertSame('owl! owl', new Generator($imported->catalog())->draw('p.origin')->first());
    }

    public function testAGrammarMayHoldTheBoundInBytes(): void
    {
        $json = '{"origin": "'.str_repeat('a', TraceryImporter::MAX_BYTES - 14).'"}';
        self::assertSame(TraceryImporter::MAX_BYTES, \strlen($json));

        self::assertSame('origin', new TraceryImporter()->import($json)->start);
    }

    public function testAGrammarMayHoldTheMostSymbolsAndRules(): void
    {
        $symbols = ['origin' => 'a'];
        for ($index = 1; $index < TraceryImporter::MAX_SYMBOLS; ++$index) {
            $symbols['s'.$index] = 'a';
        }

        self::assertCount(TraceryImporter::MAX_SYMBOLS, $symbols);
        self::assertSame('origin', new TraceryImporter()->import(json_encode($symbols, \JSON_THROW_ON_ERROR))->start);

        $rules = array_fill(0, TraceryImporter::MAX_SYMBOLS, 'a');
        self::assertCount(TraceryImporter::MAX_SYMBOLS, Documents::templates(new TraceryImporter()->import(json_encode(['origin' => $rules], \JSON_THROW_ON_ERROR)), 'origin'));
    }

    public function testAnActionHasAsManyValuesAsItIsGiven(): void
    {
        self::assertSame(["{% set v_x = ['a', 'b', 'c'][between(0, 2)] %}{{ v_x }}"], Documents::templates(new TraceryImporter()->import('{"origin": "[x:a,b,c]#x#"}'), 'origin'));
    }

    public function testActionsAndTagsNestSixteenDeep(): void
    {
        $parser = new RuleParser();

        self::assertCount(1, $parser->parse(str_repeat('[a:', 16).'x'.str_repeat(']', 16), 'at'));
        self::assertCount(1, $parser->parse(str_repeat('#[a:', 8).'x'.str_repeat(']#', 8), 'at'));

        foreach ([str_repeat('[a:', 17).'x'.str_repeat(']', 17), str_repeat('#[a:', 9).'x'.str_repeat(']#', 9), str_repeat('#', 1).str_repeat('[a:#', 16).'x'.str_repeat(']#', 16)] as $rule) {
            try {
                $parser->parse($rule, 'at');
                self::fail('A rule nested too deep was read.');
            } catch (InvalidDefinition $invalidDefinition) {
                self::assertSame('at: actions and tags nest at most 16 deep', $invalidDefinition->getMessage());
            }
        }
    }

    public function testAGeneratorReceivesWhatEveryGeneratorItDrawsReads(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "[hero:a][place:b][tail:c]#story#", "story": "#hero# #moral# #end#", "moral": "#place#", "end": "#tail#"}');

        self::assertSame(["{{ v_hero }} {{ generate('moral', with: {v_place: v_place}) }} {{ generate('end', with: {v_tail: v_tail}) }}"], Documents::templates($imported, 'story'));
        self::assertSame(["{% set v_hero = 'a' %}{% set v_place = 'b' %}{% set v_tail = 'c' %}{{ generate('story', with: {v_hero: v_hero, v_place: v_place, v_tail: v_tail}) }}"], Documents::templates($imported, 'origin'));
        self::assertSame('a b c', new Generator($imported->catalog())->draw('origin')->first());
    }

    public function testEveryCallerOfAGeneratorReceivesWhatItReads(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "[v:x]#a# #c#", "a": "#b#", "c": "#b#", "b": "#v#"}');

        self::assertSame(["{{ generate('b', with: {v_v: v_v}) }}"], Documents::templates($imported, 'a'));
        self::assertSame(["{{ generate('b', with: {v_v: v_v}) }}"], Documents::templates($imported, 'c'));
        self::assertSame('x x', new Generator($imported->catalog())->draw('origin')->first());
    }

    public function testGeneratorsThatDrawEachOtherAreRead(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "#a#", "a": ["x#b#", "y"], "b": ["z#a#"]}');

        self::assertSame(["x{{ generate('b') }}", 'y'], Documents::templates($imported, 'a'));
    }

    public function testTheVariablesAreGivenByName(): void
    {
        $imported = new TraceryImporter()->import('{"origin": "[1:x][z:y][b:w]#a#", "a": "#z##b##1#"}');

        self::assertSame("{% set v_1 = 'x' %}{% set v_z = 'y' %}{% set v_b = 'w' %}{{ generate('a', with: {v_1: v_1, v_b: v_b, v_z: v_z}) }}", Documents::templates($imported, 'origin')[0]);
        self::assertSame('ywx', new Generator($imported->catalog())->draw('origin')->first());
    }

    public function testAnActionIsReadWithoutCopyingTheRestOfTheRule(): void
    {
        $parser = new RuleParser();
        $rule = '[a:POP]'.str_repeat('x', 500_000);
        // Loads the classes, so that the peak is the parser's own.
        self::assertSame('at: POP is not supported: a variable keeps its value for the rest of its rule', $this->refusal(static fn (): array => $parser->parse('[a:POP]', 'at')));

        memory_reset_peak_usage();
        $before = memory_get_usage();
        self::assertStringContainsString('POP is not supported', $this->refusal(static fn (): array => $parser->parse($rule, 'at')));

        self::assertLessThan(100_000, memory_get_peak_usage() - $before);
    }

    public function testOnlyPopAloneIsRefused(): void
    {
        self::assertSame(["{% set v_a = 'POPx' %}{% set v_b = 'xPOP' %}{{ v_a }}{{ v_b }}"], Documents::templates(new TraceryImporter()->import('{"origin": "[a:POPx][b:xPOP]#a##b#"}'), 'origin'));
        self::assertSame('at: "[" is not closed', $this->refusal(static fn (): array => new RuleParser()->parse('[a:PO', 'at')));
        self::assertSame('at: "[" is not closed', $this->refusal(static fn (): array => new RuleParser()->parse('[a:', 'at')));
    }

    public function testThePartsOfAGrammarAreBounded(): void
    {
        $json = json_encode(['origin' => str_repeat('#a#', 100_001), 'a' => 'x'], \JSON_THROW_ON_ERROR);

        self::assertSame('tracery > origin > 0: a grammar has at most 100000 parts: its texts, tags, actions and their values', $this->refusal(static fn (): Imported => new TraceryImporter()->import($json)));
    }

    public function testEveryPartOfARuleIsCounted(): void
    {
        // Two texts around, an action of three values that hold a text and a tag, and a tag with an action of one text.
        $rule = 'x[a:b,,#c#]#[d:e]f#y';

        self::assertCount(4, new RuleParser(12)->parse($rule, 'at'));
        self::assertSame('at: a grammar has at most 11 parts: its texts, tags, actions and their values', $this->refusal(static fn (): array => new RuleParser(11)->parse($rule, 'at')));

        $parser = new RuleParser(2);
        self::assertCount(1, $parser->parse('x', 'at'));
        self::assertCount(1, $parser->parse('x', 'at'));
        self::assertStringStartsWith('at: a grammar has at most 2 parts', $this->refusal(static fn (): array => $parser->parse('x', 'at')));
    }

    public function testTheVariablesKeptByCallAreBounded(): void
    {
        $grammar = static fn (int $pairs): string => json_encode(['origin' => implode('', array_map(static fn (int $index): string => '[a'.$index.':]#s#', range(1, $pairs))), 's' => ['#s#', 'x']], \JSON_THROW_ON_ERROR);

        $importer = new TraceryImporter();

        // The same importer counts from nothing at each import.
        self::assertSame('origin', $importer->import($grammar(990))->start);
        self::assertSame('origin', $importer->import($grammar(990))->start);
        self::assertSame('tracery > origin: a grammar keeps and passes at most 500000 variables from a generator to another', $this->refusal(static fn (): Imported => new TraceryImporter()->import($grammar(1000))));
    }

    public function testTheVariablesPassedDownAreBounded(): void
    {
        $chain = self::chain(1300, 400);

        self::assertMatchesRegularExpression('/^tracery > s\d+: a grammar keeps and passes at most 500000 variables from a generator to another$/D', $this->refusal(static fn (): Imported => new TraceryImporter()->import($chain)));
    }

    public function testEveryVariableKeptOrPassedIsCounted(): void
    {
        $parser = new RuleParser();
        $rules = ['origin' => [$parser->parse('[a:x][b:y]#s#', 'at')], 's' => [$parser->parse('#a##b#', 'at')]];
        $generators = ['origin' => true, 's' => true];

        // The call and the two variables set before it, then the call and the two variables it reads.
        self::assertSame(['a', 'b'], new FreeVariables($rules, $generators, 6)->of('s'));

        foreach ([5, 2] as $links) {
            self::assertSame('tracery > origin: a grammar keeps and passes at most '.$links.' variables from a generator to another', $this->refusal(static fn (): FreeVariables => new FreeVariables($rules, $generators, $links)));
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function longTemplates(): iterable
    {
        yield 'many variables passed by many generators' => [self::chain(400, 400), '/^tracery > s\d+: /'];

        $name = str_repeat('n', 20_000);
        $grammar = ['origin' => '['.$name.':x]#s0#'];
        for ($index = 0; $index < 100; ++$index) {
            $grammar['s'.$index] = '#s'.($index + 1).'#';
        }

        yield 'a long name passed by many generators' => [json_encode($grammar + ['s100' => '#'.$name.'#'], \JSON_THROW_ON_ERROR), '/^tracery > s\d+: /'];
        yield 'many modifiers' => [json_encode(['origin' => '#a'.str_repeat('.a', 100_000).'#', 'a' => 'x'], \JSON_THROW_ON_ERROR), '/^tracery > origin: /'];
    }

    #[DataProvider('longTemplates')]
    public function testTheTemplatesOfAGrammarAreBounded(string $json, string $place): void
    {
        $refusal = $this->refusal(static fn (): Imported => new TraceryImporter()->import($json));

        self::assertStringEndsWith(': the texts and references of the templates take at most 2097152 bytes', $refusal);
        self::assertMatchesRegularExpression($place, $refusal);
    }

    public function testEveryTextAndReferenceOfATemplateIsCounted(): void
    {
        $name = str_repeat('n', 20_000);
        $grammar = static fn (int $letters): string => json_encode([
            'origin' => '['.$name.':x#w.a#]'.str_repeat('#s.capitalize#', 51).str_repeat('y', $letters),
            's' => '#'.$name.'#',
            'w' => 'owl',
        ], \JSON_THROW_ON_ERROR);
        $counted = \strlen("'x'")
            + \strlen("'w'|article('indefinite')")
            + 51 * (\strlen("'s'|upper_first") + \strlen('v_'.$name.': v_'.$name))
            + \strlen("'".$name."'");
        $letters = TraceryImporter::MAX_TEMPLATE_BYTES - $counted;

        self::assertSame('origin', new TraceryImporter()->import($grammar($letters))->start);
        self::assertSame('tracery > s: the texts and references of the templates take at most 2097152 bytes', $this->refusal(static fn (): Imported => new TraceryImporter()->import($grammar($letters + 1))));
    }

    public function testAVariableOfTheNameOfAGeneratorIsReadWithoutSortingWhatItReceives(): void
    {
        $names = range(1, 4000);
        $json = json_encode([
            'origin' => implode('', array_map(static fn (int $name): string => '[a'.$name.':]', $names)).'#g#[g:x]'.str_repeat('#g#', 4000),
            'g' => implode('', array_map(static fn (int $name): string => '#a'.$name.'#', $names)),
        ], \JSON_THROW_ON_ERROR);

        // The time of the processor, which a busy machine does not lengthen.
        $before = $this->processorSeconds();
        self::assertSame('origin', new TraceryImporter()->import($json)->start);

        self::assertLessThan(1.0, $this->processorSeconds() - $before);
    }

    /**
     * A grammar whose start sets variables that only the last generator of a chain reads.
     */
    private static function chain(int $generators, int $variables): string
    {
        $names = range(1, $variables);
        $grammar = ['origin' => implode('', array_map(static fn (int $name): string => '[a'.$name.':]', $names)).'#s1#'];

        for ($index = 1; $index < $generators; ++$index) {
            $grammar['s'.$index] = '#s'.($index + 1).'#';
        }

        $grammar['s'.$generators] = implode('', array_map(static fn (int $name): string => '#a'.$name.'#', $names));

        return json_encode($grammar, \JSON_THROW_ON_ERROR);
    }

    private function processorSeconds(): float
    {
        $usage = getrusage();
        self::assertIsArray($usage);

        [$seconds, $microseconds] = [$usage['ru_utime.tv_sec'] ?? null, $usage['ru_utime.tv_usec'] ?? null];
        self::assertIsInt($seconds);
        self::assertIsInt($microseconds);

        return $seconds + $microseconds / 1_000_000;
    }

    /**
     * @param callable(): mixed $read
     */
    private function refusal(callable $read): string
    {
        try {
            $read();
        } catch (InvalidDefinition $invalidDefinition) {
            return $invalidDefinition->getMessage();
        }

        self::fail('Nothing was refused.');
    }

    /**
     * @return list<string>
     */
    private function all(Generator $generator, string $name): array
    {
        $results = Documents::texts($generator->draw($name, new Draw(30, true))->results);
        sort($results);

        return $results;
    }
}
