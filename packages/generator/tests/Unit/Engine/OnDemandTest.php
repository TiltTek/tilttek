<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Engine;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Randomizer;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Draw;
use Tilttek\Generator\Engine\PausedTimer;
use Tilttek\Generator\Engine\Producer;
use Tilttek\Generator\Exception\GenerationFailed;
use Tilttek\Generator\Exception\LimitExceeded;
use Tilttek\Generator\Exception\UnknownGenerator;
use Tilttek\Generator\Exception\UnknownList;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Limits;
use Tilttek\Generator\Tests\Unit\Fixture\Catalogs;
use Tilttek\Generator\Tests\Unit\Fixture\SpySource;
use Tilttek\Generator\Tests\Unit\Fixture\SteppingTimer;

/**
 * A generator built from a catalog checked before: a draw reads and compiles only what it uses, whatever names it, and
 * gives the same results within the same limits as a generator that read everything.
 */
#[CoversClass(Generator::class)]
#[CoversClass(Producer::class)]
#[CoversClass(PausedTimer::class)]
#[CoversClass(Catalog::class)]
final class OnDemandTest extends TestCase
{
    private const array LISTS = [
        'word' => ['a', 'b', 'c', 'd'],
        'kind' => ['word', 'other'],
        'other' => [['text' => 'x', 'tags' => ['size' => 'big']], ['text' => 'y', 'tags' => ['size' => 'small']], ['text' => 'z', 'tags' => ['size' => 'big']]],
        'syllables' => ['entries' => ['aelis', 'aeron', 'belan', 'celia'], 'markov' => ['order' => 1]],
        'unused' => ['u'],
    ];

    private const array GENERATORS = [
        'text' => ['templates' => ["{{ pick('word') }}", "{{ pick('word') }}!"]],
        'calls' => ['vars' => ['w' => "{{ pick('word') }}"], 'fields' => ['a' => "{{ w }}{{ generate('text') }}", 'b' => ['generate' => 'text', 'count' => 2]]],
        'dynamic' => ['templates' => "{{ pick(pick('kind')) }}{{ generate(between(1, 2) == 1 ? 'text' : 'tagged') }}"],
        'tagged' => ['templates' => "{% set size = 'big' %}{{ pick('other', where: {size: size}) }}"],
        'invented' => ['templates' => "{{ pick('syllables') }}"],
        'map' => ['map' => ['layout' => 'graph', 'nodes' => '1d4', 'extra_edges' => 1, 'cell' => ['generate' => 'text']]],
        'memory' => ['state' => ['day' => ['start' => '1', 'next' => '{{ previous.day + 1 }}'], 'word' => "{{ pick('word') }}"], 'templates' => '{{ state.day }}{{ state.word }}'],
        'lost' => ['templates' => "{{ pick(['no', 'where']|join('-')) }}"],
        'astray' => ['templates' => "{{ generate(['no', 'one']|join('-')) }}"],
        'unused' => ['templates' => "{{ pick('unused') }}"],
    ];

    #[DataProvider('provideTheReadings')]
    public function testADrawReadsOnlyWhatItUses(string $name, string ...$read): void
    {
        $source = new SpySource(Catalogs::of(self::LISTS, self::GENERATORS));
        $generator = $this->generator($source);

        self::assertSame([], $source->read);
        $generator->draw($name, new Draw(5, seed: 'x'));
        $generator->draw($name, new Draw(5, seed: 'x'));

        self::assertSame($read, $source->read);
    }

    /**
     * @return iterable<string, list<string>>
     */
    public static function provideTheReadings(): iterable
    {
        yield 'a text' => ['text', 'generator text', 'list word'];
        yield 'a structured result that calls another' => ['calls', 'generator calls', 'list word', 'generator text'];
        yield 'a tag' => ['tagged', 'generator tagged', 'list other'];
        yield 'a list that invents' => ['invented', 'generator invented', 'list syllables'];
        yield 'a map' => ['map', 'generator map', 'generator text', 'list word'];
        yield 'a memory' => ['memory', 'generator memory', 'list word'];
    }

    public function testADrawCompilesOnlyTheTemplatesItRenders(): void
    {
        $directory = sys_get_temp_dir().'/tilttek-generator-'.bin2hex(random_bytes(6));
        // A text no other test compiled: Twig writes no file for a class PHP knows already.
        $text = bin2hex(random_bytes(6));

        try {
            $catalog = Catalogs::of([], ['one' => ['templates' => $text], 'two' => ['templates' => $text], 'three' => ['vars' => ['v' => $text], 'templates' => "{{ v }}{{ generate('one') }}"]]);
            new Generator(Catalog::onDemand(new SpySource($catalog)), timer: new SteppingTimer(0.0), cache: $directory, checked: true)->draw('three');

            self::assertCount(3, $this->files($directory.'/*/*.php'));
        } finally {
            array_map(unlink(...), $this->files($directory.'/*/*.php'));
            array_map(rmdir(...), $this->files($directory.'/*'));
            rmdir($directory);
        }
    }

    public function testTheResultsAreThoseOfAGeneratorThatReadEverything(): void
    {
        $catalog = Catalogs::of(self::LISTS, self::GENERATORS);
        $whole = new Generator($catalog, timer: new SteppingTimer(0.0));

        foreach (['text', 'calls', 'dynamic', 'tagged', 'invented', 'map', 'memory'] as $name) {
            foreach (['a', 'b', 'c'] as $seed) {
                $draw = new Draw(6, 'b' === $seed, $seed);
                self::assertSame($whole->draw($name, $draw)->toArray(), $this->generator(new SpySource($catalog))->draw($name, $draw)->toArray(), $name);
            }
        }
    }

    public function testANameUnknownAtTheDrawFailsAsBefore(): void
    {
        $source = new SpySource(Catalogs::of(self::LISTS, self::GENERATORS));

        foreach (['lost' => UnknownList::named('no-where'), 'astray' => UnknownGenerator::named('no-one'), 'nobody' => UnknownGenerator::named('nobody')] as $name => $expected) {
            foreach ([new Generator(Catalogs::of(self::LISTS, self::GENERATORS), timer: new SteppingTimer(0.0)), $this->generator($source)] as $generator) {
                try {
                    $generator->draw($name);
                    self::fail('An unknown name was drawn.');
                } catch (UnknownGenerator|UnknownList $unknown) {
                    self::assertEquals([$expected::class, $expected->getMessage()], [$unknown::class, $unknown->getMessage()]);
                }
            }
        }
    }

    public function testTheSandboxHoldsForACatalogSaidChecked(): void
    {
        $generator = $this->generator(new SpySource(Catalogs::of([], ['g' => ['templates' => "{{ 'a'|escape }}"]])));

        $this->expectException(GenerationFailed::class);
        $this->expectExceptionMessageIsOrContains('Filter "escape" is not allowed');
        $generator->draw('g');
    }

    public function testNeitherTheTimeNorTheMemoryOfAReadingCountsInTheLimits(): void
    {
        $catalog = Catalogs::of(self::LISTS, self::GENERATORS);
        $limits = new Limits(megabytes: 1, drawMegabytes: 1);

        self::assertCount(2, new Generator(Catalog::onDemand(new SpySource($catalog, 3_000_000)), $limits, timer: new SteppingTimer(0.0), checked: true)->draw('calls', new Draw(2))->results);

        // The list and the template read during the first draw each stop the clock, read twice for it. Drawn again,
        // nothing is left to read: the clock is read as often as by a generator that read everything.
        $timer = new SteppingTimer(1.0);
        $generator = new Generator(Catalog::onDemand(new SpySource($catalog)), randomizer: new Randomizer(), timer: $timer, checked: true);
        $generator->draw('text', new Draw(seed: 'x'));

        $first = $timer->reads;
        $generator->draw('text', new Draw(seed: 'x'));
        $again = $timer->reads - $first;
        self::assertSame(2 * 2, $first - $again);

        $whole = new SteppingTimer(1.0);
        $everything = new Generator($catalog, randomizer: new Randomizer(), timer: $whole);
        $built = $whole->reads;
        $everything->draw('text', new Draw(seed: 'x'));
        self::assertSame($again, $whole->reads - $built);
    }

    public function testTheLimitOfTimeStopsADrawThatReads(): void
    {
        $generator = new Generator(Catalog::onDemand(new SpySource(Catalogs::of(self::LISTS, self::GENERATORS))), new Limits(milliseconds: 5), timer: new SteppingTimer(2.0), checked: true);

        $this->expectExceptionObject(LimitExceeded::of('milliseconds per result', 5));
        $generator->draw('calls');
    }

    public function testATimerStandsStillWhileItIsPaused(): void
    {
        $timer = new PausedTimer(new SteppingTimer(1.0));

        self::assertSame(0.0, $timer->now());
        // The pause reads the clock at 1 and 4: three milliseconds that do not count.
        self::assertSame('done', $timer->pause(static function () use ($timer): string {
            self::assertSame(2.0, $timer->now());
            self::assertSame(3.0, $timer->now());

            return 'done';
        }));
        self::assertSame(2.0, $timer->now());

        try {
            $timer->pause(static fn (): never => throw new LogicException('no'));
        } catch (LogicException) {
        }

        self::assertSame(4.0, $timer->now());
    }

    private function generator(SpySource $source): Generator
    {
        return new Generator(Catalog::onDemand($source), timer: new SteppingTimer(0.0), checked: true);
    }

    /**
     * @return list<string>
     */
    private function files(string $pattern): array
    {
        $files = glob($pattern);

        return false === $files ? [] : $files;
    }
}
