<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Engine;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Randomizer;
use ReflectionProperty;
use Tilttek\Dice\DiceRoller;
use Tilttek\Generator\Definition\Entry;
use Tilttek\Generator\Draw;
use Tilttek\Generator\Engine\GeneratorExtension;
use Tilttek\Generator\Engine\MemoryMeter;
use Tilttek\Generator\Engine\Producer;
use Tilttek\Generator\Engine\ReserveNode;
use Tilttek\Generator\Engine\ReserveVisitor;
use Tilttek\Generator\Engine\Run;
use Tilttek\Generator\Engine\StepNode;
use Tilttek\Generator\Engine\StepVisitor;
use Tilttek\Generator\Exception\GenerationFailed;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Exception\LimitExceeded;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Grammar\Grammars;
use Tilttek\Generator\Limits;
use Tilttek\Generator\SystemTimer;
use Tilttek\Generator\Tests\Unit\Fixture\Catalogs;
use Tilttek\Generator\Tests\Unit\Fixture\Documents;
use Tilttek\Generator\Tests\Unit\Fixture\SteppingTimer;
use Tilttek\Generator\Tests\Unit\Fixture\WaitingEngine;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Node\Expression\Variable\ContextVariable;
use Twig\Node\PrintNode;
use Twig\Source;

/**
 * The budget of a result checked inside its templates: the steps of loops and assignments, the memory and the time at
 * each step, the texts `replace` and `join` make; and `between` and the variables `generate` gives.
 */
#[CoversClass(Run::class)]
#[CoversClass(StepVisitor::class)]
#[CoversClass(StepNode::class)]
#[CoversClass(MemoryMeter::class)]
#[CoversClass(ReserveVisitor::class)]
#[CoversClass(ReserveNode::class)]
#[CoversClass(GeneratorExtension::class)]
#[CoversClass(Producer::class)]
#[CoversClass(Limits::class)]
final class BudgetTest extends TestCase
{
    private const array ABC = ['l' => ['a', 'b', 'c']];

    /**
     * `s`, a text of 256 KiB made in 18 assignments.
     */
    private const string LONG = "{% set s = 'a' %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}{% set s = s ~ s %}";

    private const string NESTED = "{% for x in pick('l', 3) %}{% for y in pick('l', 3) %}.{% endfor %}{% endfor %}";

    public function testEachTurnOfALoopIsAStep(): void
    {
        // Three turns outside, nine inside.
        self::assertSame('.........', $this->generator(self::NESTED, new Limits(steps: 12))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('steps per result', 11));

        $this->generator(self::NESTED, new Limits(steps: 11))->draw('g');
    }

    public function testEachAssignmentIsAStep(): void
    {
        self::assertSame('3', $this->generator('{% set a = 1 %}{% set a = a + 1 %}{% set a = a + 1 %}{{ a }}', new Limits(steps: 3))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('steps per result', 2));

        $this->generator('{% set a = 1 %}{% set a = a + 1 %}{% set a = a + 1 %}{{ a }}', new Limits(steps: 2))->draw('g');
    }

    public function testTheStepsCountAcrossTheTemplatesOfAResult(): void
    {
        $generator = Catalogs::generator(self::ABC, [
            'g' => ['vars' => ['v' => '{% set a = 1 %}{{ a }}'], 'templates' => "{% set b = 2 %}{{ generate('h') }}"],
            'h' => ['templates' => '{% set c = 3 %}{{ c }}'],
        ], limits: new Limits(steps: 2));

        $this->expectExceptionObject(LimitExceeded::of('steps per result', 2));

        $generator->draw('g');
    }

    public function testTheStepsStartAgainForEachResult(): void
    {
        self::assertCount(3, $this->generator('{% set a = 1 %}{{ a }}', new Limits(steps: 1))->draw('g', new Draw(3))->results);
    }

    public function testATextThatDoublesStopsAtTheLimitOfMemory(): void
    {
        $doubling = "{% set s = 'ab' %}".str_repeat("{% for x in pick('l', 3) %}", 4).'{% set s = s ~ s %}'.str_repeat('{% endfor %}', 4).'{{ s|length }}';

        // 3⁴ doublings: far past any memory, stopped at the step that crosses the limit.
        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 1));

        $this->generator($doubling, new Limits(megabytes: 1))->draw('g');
    }

    public function testATextThatGrowsWithinTheLimitOfMemoryIsMade(): void
    {
        $doubling = "{% set s = 'ab' %}{% for x in pick('l', 3) %}{% for y in pick('l', 3) %}{% set s = s ~ s %}{% endfor %}{% endfor %}{{ s|length }}";

        self::assertSame((string) (2 * 2 ** 9), $this->generator($doubling, new Limits(megabytes: 1))->draw('g')->first());
    }

    public function testTheTimeIsCheckedAtEachStep(): void
    {
        // No pick: only the steps read the clock, one millisecond each.
        $template = str_repeat('{% set a = 1 %}', 10).'{{ a }}';
        $generator = Catalogs::generator([], ['g' => ['templates' => $template]], limits: new Limits(milliseconds: 5), timer: new SteppingTimer(1.0));

        $this->expectExceptionObject(LimitExceeded::of('milliseconds per result', 5));

        $generator->draw('g');
    }

    public function testAResultThatWaitsWithoutComputingIsNotStopped(): void
    {
        // The first pick waits longer than the time of a result and of the draw, which the second one checks.
        $generator = Catalogs::generator(['l' => ['a', 'b']], ['g' => ['templates' => "{{ pick('l') }}{{ pick('l') }}"]], new Randomizer(new WaitingEngine(150)), new Limits(milliseconds: 100, drawMilliseconds: 100), timer: new SystemTimer(threads: false));

        self::assertSame('aa', $generator->draw('g')->first());
    }

    #[DataProvider('threads')]
    public function testALoopThatNeverEndsIsStopped(bool $threads): void
    {
        // A billion turns, which neither the steps nor the memory stop: only the time does.
        $template = str_repeat('{% for i in [0, 1, 2, 3, 4, 5, 6, 7, 8, 9] %}', 9).str_repeat('{% endfor %}', 9);
        $generator = Catalogs::generator([], ['g' => ['templates' => $template]], limits: new Limits(milliseconds: 20, steps: \PHP_INT_MAX), timer: new SystemTimer($threads));

        $this->expectExceptionObject(LimitExceeded::of('milliseconds per result', 20));

        $generator->draw('g');
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function threads(): iterable
    {
        yield 'on the processor time' => [false];
        yield 'on the monotonic clock' => [true];
    }

    public function testReplaceIsBoundedBeforeItReplaces(): void
    {
        // Five letters, each grown by one: ten bytes.
        self::assertSame('bbbbbbbbbb', $this->generator("{{ 'aaaaa'|replace({'a': 'bb'}) }}", new Limits(bytes: 10))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('bytes made by "replace"', 10));

        $this->generator("{{ 'aaaaab'|replace({'a': 'bb'}) }}", new Limits(bytes: 10))->draw('g');
    }

    public function testReplaceCountsEverySearch(): void
    {
        $this->expectExceptionObject(LimitExceeded::of('bytes made by "replace"', 10));

        // 6 bytes, then a and b grown by one each: 4 + 2 = 12.
        $this->generator("{{ 'aaaabb'|replace({'a': 'xx', 'b': 'yy'}) }}", new Limits(bytes: 10))->draw('g');
    }

    public function testReplaceThatShortensIsBoundedByItsText(): void
    {
        self::assertSame('bb', $this->generator("{{ 'aaaa'|replace({'aa': 'b'}) }}", new Limits(bytes: 4))->draw('g')->first());
    }

    public function testReplaceWorksLikeTwigsOwn(): void
    {
        self::assertSame('a-c 2 x', $this->generator("{{ 'abc 1 x'|replace({'b': '-', '': 'z', 1: 2, 'x': null})|trim }} x")->draw('g')->first());
        self::assertSame('', $this->generator("{{ none|replace({'a': 'b'}) }}")->draw('g')->first());
        self::assertSame('b', $this->generator("{{ pick('l', where: {}, not: ['b', 'c'])|replace({'a': 'b'}) }}")->draw('g')->first());
    }

    public function testJoinIsBounded(): void
    {
        self::assertSame('ab-cd', $this->generator("{{ ['ab', 'cd']|join('-') }}", new Limits(bytes: 5))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('bytes made by "join"', 5));

        $this->generator("{{ ['ab', 'cd']|join('--') }}", new Limits(bytes: 5))->draw('g');
    }

    public function testJoinCountsTheLongerOfItsTwoGlues(): void
    {
        $this->expectExceptionObject(LimitExceeded::of('bytes made by "join"', 4));

        $this->generator("{{ ['a', 'b']|join('', ' & ') }}", new Limits(bytes: 4))->draw('g');
    }

    public function testJoinWorksLikeTwigsOwn(): void
    {
        self::assertSame('a, b and c', $this->generator("{{ ['a', 'b', 'c']|join(', ', ' and ') }}")->draw('g')->first());
        self::assertSame('a, b, c', $this->generator("{{ ['a', 'b', 'c']|join(', ', ', ') }}")->draw('g')->first());
        self::assertSame('abc', $this->generator("{{ pick('l', 3)|join|length == 3 ? 'abc' : 'no' }}")->draw('g')->first());
        self::assertSame('a', $this->generator("{{ ['a']|join(', ', ' and ') }}")->draw('g')->first());
        self::assertSame('[]', $this->generator("[{{ []|join(', ') }}]")->draw('g')->first());
        self::assertSame('7', $this->generator('{{ 7|join }}')->draw('g')->first());
        self::assertSame('1-2', $this->generator("{{ {x: 1, y: 2}|join('-') }}")->draw('g')->first());
    }

    public function testBetweenGivesAWholeNumberInItsRange(): void
    {
        self::assertSame('3', $this->generator('{{ between(3, 3) }}')->draw('g')->first());

        foreach ($this->generator('{{ between(-2, 2) }}')->draw('g', new Draw(20))->results as $number) {
            self::assertContains($number, ['-2', '-1', '0', '1', '2']);
        }
    }

    public function testBetweenCountsAsAPick(): void
    {
        $this->expectExceptionObject(LimitExceeded::of('picks per result', 1));

        $this->generator('{{ between(1, 2) }}{{ between(1, 2) }}', new Limits(picks: 1))->draw('g');
    }

    public function testAnEmptyRangeFails(): void
    {
        $this->expectException(GenerationFailed::class);
        $this->expectExceptionMessageIsOrContains('The template "g:template:0" failed: The range from 5 to 3 is empty.');

        $this->generator('{{ between(5, 3) }}')->draw('g');
    }

    public function testGenerateGivesVariables(): void
    {
        $generator = Catalogs::generator([], [
            'g' => ['templates' => "{{ generate('h', with: {hero: 'Ada', n: 2}) }}"],
            'h' => ['vars' => ['shout' => '{{ hero|upper }}'], 'templates' => '{{ shout }} {{ n }}'],
        ]);

        self::assertSame('ADA 2', $generator->draw('g')->first());
    }

    public function testGenerateGivesVariablesToEachOfSeveralResults(): void
    {
        $generator = Catalogs::generator(self::ABC, [
            'g' => ['templates' => "{{ generate('h', 3, {hero: 'Ada'})|join(',') }}"],
            'h' => ['templates' => "{{ hero }}{{ pick('l') }}"],
        ]);

        self::assertCount(3, explode(',', Documents::text($generator->draw('g')->first())));
    }

    public function testTheNamesOfTheVariablesAGeneratorReceivesAreChecked(): void
    {
        foreach (['loop', 'state', 'previous', '_x', '1x', 'a-b', '0'] as $name) {
            $generator = Catalogs::generator([], [
                'g' => ['templates' => "{{ generate('h', with: {'".$name."': 1}) }}"],
                'h' => ['templates' => 'x'],
            ]);

            try {
                $generator->draw('g');
                self::fail(\sprintf('The name "%s" was given.', $name));
            } catch (GenerationFailed $generationFailed) {
                self::assertStringContainsString(\sprintf('"%s" is not a name of a variable given to a generator.', $name), $generationFailed->getMessage());
            }
        }
    }

    public function testReplaceDoesNotCountWhatItShortens(): void
    {
        // Forty bytes; 'x' shortens each of them, 'xx' grows each of its twenty occurrences by four: 40 + 80.
        $this->expectExceptionObject(LimitExceeded::of('bytes made by "replace"', 100));

        $this->generator("{{ '".str_repeat('x', 40)."'|replace({'x': '', 'xx': 'xxxxxx'}) }}", new Limits(bytes: 100))->draw('g');
    }

    public function testJoinWritesItsValuesAsTexts(): void
    {
        self::assertSame('a and b', $this->generator("{{ {x: 'a', y: 'b'}|join(', ', ' and ') }}")->draw('g')->first());
        self::assertSame('', $this->generator("{{ []|join(', ', ' and ') }}")->draw('g')->first());
        self::assertSame('1.5, 1', $this->generator("{{ [1.5, true]|join(', ') }}")->draw('g')->first());

        try {
            $this->generator("{{ ['a', none]|join('-') }}")->draw('g');
            self::fail('A null was joined.');
        } catch (GenerationFailed $generationFailed) {
            self::assertStringContainsString('A text is expected, not null.', $generationFailed->getMessage());
        }
    }

    public function testTheNameOfAVariableGivenToAGeneratorEndsAtItsEnd(): void
    {
        $generator = Catalogs::generator([], [
            'g' => ['templates' => "{{ generate('h', with: {\"a\\n\": 1}) }}"],
            'h' => ['templates' => 'x'],
        ]);

        $this->expectException(GenerationFailed::class);

        $generator->draw('g');
    }

    public function testTheStepsComeAfterTheSandbox(): void
    {
        self::assertSame(10, new StepVisitor()->getPriority());
    }

    public function testTheNewLimitsAreAtLeastOne(): void
    {
        foreach (['steps', 'bytes', 'megabytes', 'drawMegabytes', 'files', 'fileBytes', 'loadBytes', 'values', 'templates', 'templateBytes', 'catalogBytes', 'letters'] as $limit) {
            try {
                new Limits(...[$limit => 0]);
                self::fail(\sprintf('The limit "%s" took 0.', $limit));
            } catch (InvalidDefinition $invalidDefinition) {
                self::assertSame(\sprintf('limits: the limit "%s" is a whole number of at least 1', $limit), $invalidDefinition->getMessage());
            }
        }

        $limits = new Limits();
        self::assertSame([10_000, 65_536, 16, 64], [$limits->steps, $limits->bytes, $limits->megabytes, $limits->drawMegabytes]);
        self::assertSame([1000, 2_097_152, 16_777_216, 1_000_000], [$limits->files, $limits->fileBytes, $limits->loadBytes, $limits->values]);
        self::assertSame([5000, 65_536, 1_048_576, 100_000], [$limits->templates, $limits->templateBytes, $limits->catalogBytes, $limits->letters]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function expressionsThatGrow(): iterable
    {
        yield 'concatenations' => [self::LONG.'{{ ['.implode(', ', array_fill(0, 8, 's ~ s')).']|length }}'];
        yield 'interpolations' => [self::LONG.'{{ ['.implode(', ', array_fill(0, 8, '"#{s}#{s}"')).']|length }}'];
        yield 'outputs' => [self::LONG.str_repeat('{{ s }}', 8)];
        yield 'filters' => [self::LONG.'{{ ['.implode(', ', array_fill(0, 8, 's|upper')).']|length }}'];
        yield 'replacements' => [self::LONG.'{{ ['.implode(', ', array_fill(0, 8, "s|replace({'a': 'c'})")).']|length }}'];
        yield 'joins' => [self::LONG.'{{ ['.implode(', ', array_fill(0, 8, "[s, s]|join('')")).']|length }}'];
        yield 'spreads' => ["{% set a = pick('many', 1000) %}{{ [".implode(', ', array_fill(0, 100, '...a')).']|length }}'];
        yield 'picks' => ['{{ ['.implode(', ', array_fill(0, 2500, "pick('few', 17)")).']|length }}'];
        yield 'arrays nested at each assignment' => ['{% set a = [] %}'.str_repeat("{% for x in pick('l', 3) %}", 7).'{% set a = [a'.str_repeat(', 1', 63).'] %}'.str_repeat('{% endfor %}', 7).'{{ a|length }}'];
        yield 'a captured text' => [self::LONG.'{% set x %}'.str_repeat('{{ s }}', 8).'{% endset %}{{ x|length }}'];
    }

    #[DataProvider('expressionsThatGrow')]
    public function testAnExpressionStopsAtTheLimitOfMemory(string $template): void
    {
        $entries = static fn (int $count): array => array_map(static fn (int $entry): string => 'e'.$entry, range(1, $count));
        $limits = new Limits(picks: 100_000, milliseconds: 60_000, bytes: 10_000_000, megabytes: 1);
        $generator = Catalogs::generator(self::ABC + ['few' => $entries(17), 'many' => $entries(1000)], ['g' => ['templates' => $template]], limits: $limits);

        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 1));

        $generator->draw('g');
    }

    public function testTheCopiesThatCleanATextAreReserved(): void
    {
        // The text of an entry is not the result's: the output takes its bytes once, and its cleaning twice more.
        $lists = static fn (int $bytes): array => ['long' => [str_repeat('a', $bytes)]];
        $generators = ['g' => ['templates' => "{{ pick('long') }}"]];

        self::assertSame(300_000, \strlen(Documents::text(Catalogs::generator($lists(300_000), $generators, limits: new Limits(megabytes: 1))->draw('g')->first())));

        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 1));

        Catalogs::generator($lists(400_000), $generators, limits: new Limits(megabytes: 1))->draw('g');
    }

    public function testACopyIsMeasuredByWhatItHolds(): void
    {
        self::assertSame(4, GeneratorExtension::copyBytes('éa ', 1));
        self::assertSame(12, GeneratorExtension::copyBytes('éa ', 3));
        self::assertSame(6, GeneratorExtension::copyBytes(new Entry('é'), 3));
        self::assertSame(120, GeneratorExtension::copyBytes(['a', 'bbbb', []], 3));

        foreach ([null, 12, 1.5, true, new Limits()] as $value) {
            self::assertSame(0, GeneratorExtension::copyBytes($value, 3));
        }
    }

    public function testTheValuesOfAnExpressionAreLeftAsTheyAre(): void
    {
        $templates = [
            "{{ none ~ 'a' ~ 1 ~ true ~ 1.5 }}" => 'a111.5',
            "{{ x|default('z')|upper }}" => 'Z',
            '{% apply upper|title %}ab cd{% endapply %}' => 'Ab Cd',
            "{% set e = pick('l', where: {}, not: ['b', 'c']) %}{{ e ~ e }}{{ e }}{{ e|upper }}{{ e.text }}" => 'aaaAa',
            '{{ 1 + 2.5 }}' => '3.5',
            "{{ ({a: 'x'} + {b: 'y'})|join(',') }}" => 'x,y',
            "{{ [...['a', 'b'], ...['c']]|join(',') }}" => 'a,b,c',
            "{{ [1, 2, 3]|slice(1)|join(',') }}" => '2,3',
        ];

        foreach ($templates as $template => $expected) {
            self::assertSame($expected, $this->generator($template)->draw('g')->first(), $template);
        }
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function copies(): iterable
    {
        yield 'both sides of a concatenation' => ['{{ (a ~ b)|length }}', 2, ', 1)'];
        yield 'both sides of a union' => ['{{ (a + b)|length }}', 2, ', 1)'];
        yield 'a spread' => ['{{ [...a]|length }}', 1, ', 1)'];
        yield 'an output' => ['{{ a }}', 1, ', 1)'];
        yield 'a constant' => ["{{ ('a' ~ 'b')|length|abs }}", 1, ', 1)'];
        yield 'a filter that makes no text' => ['{% if a|length %}{% endif %}', 0, ', 1)'];

        foreach (['capitalize', 'title', 'upper', 'lower', 'trim', 'slice(1)', 'upper_first', 'elide', 'article', 'agree', 'plural'] as $filter) {
            yield 'the filter '.$filter => ['{% if a|'.$filter.' %}{% endif %}', 1, ', 3)'];
        }
    }

    #[DataProvider('copies')]
    public function testEachCopyIsReservedOnce(string $template, int $expected, string $end): void
    {
        $producer = new Producer(Catalogs::of(), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));
        $twig = new ReflectionProperty($producer, 'twig')->getValue($producer);
        self::assertInstanceOf(Environment::class, $twig);
        // The output that ends some of the templates is reserved too.
        $outputs = str_contains($template, '|length') && str_starts_with($template, '{{') && !str_contains($template, '|abs') ? 1 : 0;
        $twig->setLoader(new ArrayLoader(['g' => $template]));
        $compiled = $twig->compileSource(new Source($template, 'g'));

        self::assertSame($expected + $outputs, substr_count($compiled, ']->reserve('), $compiled);
        self::assertStringContainsString(0 === $expected ? '' : $end, $compiled);
    }

    public function testAnExpressionThatGivesNoValueIsLeftAsItIs(): void
    {
        $visitor = new ReserveVisitor();
        $environment = new Environment(new ArrayLoader());
        $yielded = new ContextVariable('s', 1);
        $yielded->setAttribute('is_generator', true);
        self::assertSame($yielded, $visitor->leaveNode(new PrintNode($yielded, 1), $environment)->getNode('expr'));

        // A node two parents share is visited twice, and reserved once.
        $shared = $visitor->leaveNode(new PrintNode(new ContextVariable('s', 1), 1), $environment);
        $reserved = $shared->getNode('expr');
        self::assertInstanceOf(ReserveNode::class, $reserved);
        self::assertSame($reserved, $visitor->leaveNode($shared, $environment)->getNode('expr'));
    }

    public function testTheMemoryIsCheckedAfterTheSandbox(): void
    {
        self::assertSame(10, new ReserveVisitor()->getPriority());
    }

    public function testAResultAloneIsBoundByItsOwnMemoryOnly(): void
    {
        $run = new Run(new Randomizer(), new Limits(megabytes: 2, drawMegabytes: 1), new SteppingTimer(0.0), 'en');
        $run->reserve(1_500_000);

        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 2));

        $run->reserve(2_200_000);
    }

    public function testAStepChecksTheMemory(): void
    {
        $run = new Run(new Randomizer(), new Limits(megabytes: 1), new SteppingTimer(0.0), 'en');
        $run->step();

        $kept = str_repeat('a', 2_000_000);

        try {
            $run->step();
            self::fail('The step went past the limit of memory.');
        } catch (LimitExceeded $limitExceeded) {
            self::assertSame(LimitExceeded::of('megabytes per result', 1)->getMessage(), $limitExceeded->getMessage());
        }

        self::assertSame(2_000_000, \strlen($kept));
    }

    public function testACopyCountsInTheMemoryOfTheDrawBeforeItIsMade(): void
    {
        $run = new Run(new Randomizer(), new Limits(megabytes: 4, drawMegabytes: 1), new SteppingTimer(0.0), 'en', drawMemory: new MemoryMeter());

        $this->expectExceptionObject(LimitExceeded::of('megabytes per draw', 1));

        $run->reserve(2_000_000);
    }

    public function testWhatTheEngineKeepsIsCountedByNoLimit(): void
    {
        $draw = new MemoryMeter();
        $run = new Run(new Randomizer(), new Limits(megabytes: 1, drawMegabytes: 1), new SteppingTimer(0.0), 'en', drawMemory: $draw);
        $kept = $run->apart(static fn (): string => str_repeat('a', 3_000_000));
        $run->reserve(900_000);
        self::assertSame(3_000_000, \strlen($kept));
        self::assertLessThan(100_000, abs($draw->grown()));

        // What is freed apart loosens nothing either.
        $run->apart(static function () use (&$kept): void {
            $kept = '';
        });
        self::assertLessThan(100_000, abs($draw->grown()));

        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 1));

        $run->reserve(1_100_000);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function bodiesThatGrow(): iterable
    {
        $vars = ['v' => self::LONG.'{{ s }}'];

        yield 'grid' => [['vars' => $vars, 'map' => ['layout' => 'square', 'width' => 4, 'height' => 4, 'cell' => '{{ v }}']]];
        yield 'graph' => [['vars' => $vars, 'map' => ['layout' => 'graph', 'nodes' => 16, 'cell' => '{{ v }}']]];
        yield 'fields' => [['vars' => $vars, 'fields' => array_fill_keys(array_map(static fn (int $field): string => 'f'.$field, range(1, 16)), '{{ v }}')]];
    }

    /**
     * @param array<string, mixed> $definition
     */
    #[DataProvider('bodiesThatGrow')]
    public function testTheCellsAndFieldsAResultKeepsCountInItsMemory(array $definition): void
    {
        $this->expectExceptionObject(LimitExceeded::of('megabytes per result', 1));

        Catalogs::generator([], ['g' => $definition], limits: new Limits(megabytes: 1))->draw('g');
    }

    public function testTheResultsOfADrawCountTogetherInItsMemory(): void
    {
        // An entry printed twice: a result keeps two megabytes of its own.
        $generator = Catalogs::generator(['long' => [str_repeat('a', 1_000_000)]], ['g' => ['templates' => "{{ pick('long') }}{{ pick('long') }}"]]);
        self::assertCount(20, $generator->draw('g', new Draw(20))->results);
        // A draw starts from nothing, whatever the last one took.
        self::assertCount(20, $generator->draw('g', new Draw(20))->results);

        $this->expectExceptionObject(LimitExceeded::of('megabytes per draw', 64));

        $generator->draw('g', new Draw(40));
    }

    public function testTheResultsOfAGeneratorWithAStateCountTogetherToo(): void
    {
        $definition = ['state' => ['n' => ['start' => '1', 'next' => '{{ state.n + 1 }}']], 'templates' => "{{ pick('long') }}{{ pick('long') }}"];

        $this->expectExceptionObject(LimitExceeded::of('megabytes per draw', 64));

        Catalogs::generator(['long' => [str_repeat('a', 1_000_000)]], ['g' => $definition])->draw('g', new Draw(40));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function filtersThatUnfold(): iterable
    {
        // Fourteen doublings of an array that holds itself twice: 49 149 values and arrays, a few hundred bytes.
        $doubled = static fn (string $start): string => '{% set a = '.$start.' %}'.str_repeat('{% set a = [a, a] %}', 14);

        yield 'not' => [$doubled("['x']")."{{ pick('l', not: a) }}"];
        yield 'where' => [$doubled("['x']")."{{ pick('l', where: {kind: a})|length }}"];
        yield 'empty arrays' => [$doubled('[]')."{{ pick('l', not: a) }}"];
        yield 'another filter' => [$doubled("['x']").'{{ a|length }}'];
    }

    #[DataProvider('filtersThatUnfold')]
    public function testTheValuesAFilterUnfoldsAreCounted(string $template): void
    {
        $lists = ['l' => [['text' => 'a', 'tags' => ['kind' => 'x']]]];

        $this->expectExceptionObject(LimitExceeded::of('values per array', 10_000));

        Catalogs::generator($lists, ['g' => ['templates' => $template]])->draw('g');
    }

    public function testAFilterHoldsAsManyValuesAsTheLimitOfSteps(): void
    {
        // Two arrays and three texts, in their order: five values.
        $template = "{{ pick('l', not: ['a', ['b', ['x']]]) }}";
        self::assertSame('c', $this->generator($template, new Limits(steps: 5))->draw('g')->first());
        // Each filter counts its own.
        self::assertSame('cc', $this->generator($template.$template, new Limits(steps: 5))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('values per array', 4));

        $this->generator($template, new Limits(steps: 4))->draw('g');
    }

    public function testTheTimeIsCheckedBeforeAFilterUnfolds(): void
    {
        $reads = static function (string $not): int {
            $timer = new SteppingTimer(0.0);
            Catalogs::generator(self::ABC, ['g' => ['templates' => "{{ pick('l', 1, not: ".$not.')|length }}']], timer: $timer)->draw('g');

            return $timer->reads;
        };

        self::assertSame($reads('[]') + 1, $reads("['a']"));
        self::assertSame($reads('[]'), $reads("'a'"));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function comparisons(): iterable
    {
        foreach (['==', '!=', '<', '>', '<=', '>=', '<=>', '===', '!==', 'is same as', 'in', 'not in'] as $operator) {
            yield $operator => [$operator];
        }
    }

    #[DataProvider('comparisons')]
    public function testTheValuesAComparisonUnfoldsAreCounted(string $operator): void
    {
        $doubled = static fn (string $name): string => '{% set '.$name." = ['x'] %}".str_repeat('{% set '.$name.' = ['.$name.', '.$name.'] %}', 14);
        $right = 'is same as' === $operator ? '(b)' : 'b';

        $this->expectExceptionObject(LimitExceeded::of('values per array', 10_000));

        $this->generator($doubled('a').$doubled('b').'{{ a '.$operator.' '.$right.' ? 1 : 2 }}')->draw('g');
    }

    public function testAComparisonHoldsAsManyValuesAsTheLimitOfSteps(): void
    {
        // Two arrays and three texts, in their order: five values.
        $template = "{{ ['a', ['b', ['x']]] == ['a', ['b', ['x']]] ? 'same' : 'other' }}";
        self::assertSame('same', $this->generator($template, new Limits(steps: 5))->draw('g')->first());

        $this->expectExceptionObject(LimitExceeded::of('values per array', 4));

        $this->generator($template, new Limits(steps: 4))->draw('g');
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function timedExpressions(): iterable
    {
        yield 'a comparison of arrays' => ['{{ [1] == [2] ? 1 : 2 }}', 1];
        yield 'a comparison of numbers' => ['{{ 1 == 2 ? 1 : 2 }}', 0];
        yield 'an arrow function, at each value' => ['{{ ([1, 2, 3] has some v => false) ? 1 : 2 }}', 3];
        yield 'another operator' => ['{{ 1 + 2 }}', 0];
    }

    #[DataProvider('timedExpressions')]
    public function testTheTimeIsCheckedInsideAnExpression(string $template, int $checks): void
    {
        $reads = static function (string $template): int {
            $timer = new SteppingTimer(0.0);
            Catalogs::generator(self::ABC, ['g' => ['templates' => $template]], timer: $timer)->draw('g');

            return $timer->reads;
        };

        self::assertSame($reads('{{ 1 }}') + $checks, $reads($template));
    }

    public function testAFilterRefusesWhatIsNotAText(): void
    {
        $this->expectException(GenerationFailed::class);
        $this->expectExceptionMessageIsOrContains('A text is expected, not null.');

        $this->generator("{{ pick('l', not: ['a', [none]]) }}")->draw('g');
    }

    private function generator(string $template, Limits $limits = new Limits()): Generator
    {
        return Catalogs::generator(self::ABC, ['g' => ['templates' => $template]], limits: $limits);
    }
}
