<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Engine;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Randomizer;
use ReflectionProperty;
use Tilttek\Dice\DiceRoller;
use Tilttek\Generator\Definition\Entry;
use Tilttek\Generator\Draw;
use Tilttek\Generator\Engine\MarkovModel;
use Tilttek\Generator\Engine\Producer;
use Tilttek\Generator\Engine\ReferenceCollector;
use Tilttek\Generator\Grammar\Grammars;
use Tilttek\Generator\Limits;
use Tilttek\Generator\Tests\Unit\Fixture\Catalogs;
use Tilttek\Generator\Tests\Unit\Fixture\Documents;
use Tilttek\Generator\Tests\Unit\Fixture\SteppingTimer;

#[CoversClass(Producer::class)]
#[CoversClass(ReferenceCollector::class)]
final class ProducerTest extends TestCase
{
    public function testTheFunctionsWorkDuringADrawOnly(): void
    {
        $producer = new Producer(Catalogs::of(['l' => ['a']]), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        $this->expectExceptionObject(new LogicException('The generator functions are called during a draw only.'));

        $producer->pick('l');
    }

    public function testTheFunctionsFailAgainOnceADrawIsOver(): void
    {
        $producer = new Producer(Catalogs::of(['l' => ['a']], ['g' => ['templates' => "{{ pick('l') }}"]]), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));
        self::assertSame('a', $producer->draw('g', new Draw(), new Randomizer())->first());

        $this->expectExceptionObject(new LogicException('The generator functions are called during a draw only.'));

        $producer->pick('l');
    }

    public function testWhatIsKeptBetweenDrawsDoesNotHoldTheTagsOfThePicks(): void
    {
        $entry = ['text' => 'abc', 'tags' => ['kind' => 'x']];
        $catalog = Catalogs::of(
            ['w' => [$entry], 'm' => ['markov' => ['order' => 1, 'allow_entries' => true], 'entries' => [$entry]]],
            ['g' => ['templates' => "{% set kind = ['x', \"\\xff\", '".str_repeat('z', 20000)."'] %}{{ pick('w', where: {kind: kind}) }}{{ pick('m', where: {kind: kind}) }}"]],
        );
        $producer = new Producer($catalog, new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));
        $producer->draw('g', new Draw(), new Randomizer());

        foreach (['pools', 'models'] as $kept) {
            $value = new ReflectionProperty($producer, $kept)->getValue($producer);
            self::assertIsArray($value);
            self::assertNotSame([], $value);
            self::assertStringNotContainsString('zzzz', serialize($value), $kept);
        }
    }

    public function testAListKeepsTheEntriesOfABoundedNumberOfTagFilters(): void
    {
        self::assertSame(64, Producer::POOLS_PER_LIST);
        $picks = implode('', array_map(static fn (int $kind): string => "{{ pick('w', 2, where: {kind: 'k".$kind."'})|join }}", range(1, Producer::POOLS_PER_LIST + 1)));
        $entries = array_map(static fn (int $kind): array => ['text' => 'item', 'tags' => ['kind' => 'k'.$kind]], range(1, Producer::POOLS_PER_LIST + 1));
        $catalog = Catalogs::of(['w' => [...$entries, ['text' => 'sword', 'tags' => ['kind' => 'blade']]]], ['g' => ['templates' => $picks."{{ pick('w', where: {kind: 'blade'}) }}"]]);
        $producer = new Producer($catalog, new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        // The filter past the bound is computed at each pick, and still finds its entries.
        self::assertSame(str_repeat('item', Producer::POOLS_PER_LIST + 1).'sword', $producer->draw('g', new Draw(), new Randomizer())->first());
        $pools = new ReflectionProperty($producer, 'pools')->getValue($producer);
        self::assertIsArray($pools);
        self::assertIsArray($pools['w']);
        self::assertCount(Producer::POOLS_PER_LIST, $pools['w']);
    }

    public function testTheEntriesOfATagFilterAreKeptOnce(): void
    {
        $producer = new Producer(Catalogs::of(['l' => ['a']], ['g' => ['templates' => "{{ pick('l') }}{{ pick('l') }}"]]), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));
        $producer->draw('g', new Draw(2), new Randomizer());

        $pools = new ReflectionProperty($producer, 'pools')->getValue($producer);
        self::assertIsArray($pools);
        self::assertIsArray($pools['l']);
        self::assertCount(1, $pools['l']);

        new ReflectionProperty($producer, 'pools')->setValue($producer, ['l' => array_map(static fn (): array => [[new Entry('kept')], [1]], $pools['l'])]);
        self::assertSame('keptkept', $producer->draw('g', new Draw(), new Randomizer())->first());
    }

    public function testTheModelsKeptStayUnderTheLimitOfLetters(): void
    {
        // Each list learns from nine letters and three ends of words: twelve, and two lists fill the limit.
        $lists = [];

        foreach (['a', 'b', 'c'] as $name) {
            $lists[$name] = ['entries' => [$name.'xy', $name.'yx', $name.'xx'], 'markov' => ['order' => 1, 'min_length' => 1, 'allow_entries' => true]];
        }

        $producer = new Producer(Catalogs::of($lists, ['g' => ['templates' => "{{ pick('a')|length }}{{ pick('b')|length }}"], 'h' => ['templates' => "{{ pick('c')|length }}"]]), new Limits(letters: 24), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        $producer->draw('g', new Draw(3), new Randomizer());
        self::assertSame(['a', 'b'], $this->models($producer));
        // The oldest leaves first, and only as many as the new one needs.
        $producer->draw('h', new Draw(), new Randomizer());
        self::assertSame(['b', 'c'], $this->models($producer));
        $producer->draw('g', new Draw(), new Randomizer());
        self::assertSame(['a', 'b'], $this->models($producer));
    }

    public function testAsManyModelsLeaveAsANewOneNeeds(): void
    {
        // Three letters and an end for each of the first two lists, eleven and an end for the last.
        $markov = ['order' => 1, 'min_length' => 1, 'allow_entries' => true];
        $lists = ['a' => ['entries' => ['abc'], 'markov' => $markov], 'b' => ['entries' => ['abc'], 'markov' => $markov], 'long' => ['entries' => ['abcdefghijk'], 'markov' => $markov]];
        $producer = new Producer(Catalogs::of($lists, ['g' => ['templates' => "{{ pick('a')|length }}{{ pick('b')|length }}{{ pick('long')|length }}"]]), new Limits(letters: 14), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        $producer->draw('g', new Draw(), new Randomizer());

        self::assertSame(['long'], $this->models($producer));
    }

    public function testTheModelsKeptAreABoundedNumber(): void
    {
        self::assertSame(256, Producer::MODELS);
        $lists = [];

        for ($list = 0; $list <= Producer::MODELS; ++$list) {
            $lists['l'.$list] = ['entries' => ['abc'], 'markov' => ['order' => 1, 'allow_entries' => true]];
        }

        $picks = static fn (int $lists): string => implode('', array_map(static fn (int $list): string => "{{ pick('l".$list."')|length }}", range(0, $lists - 1)));
        $producer = new Producer(Catalogs::of($lists, ['full' => ['templates' => $picks(Producer::MODELS)], 'more' => ['templates' => "{{ pick('l".Producer::MODELS."')|length }}"]]), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        $producer->draw('full', new Draw(), new Randomizer());
        self::assertCount(Producer::MODELS, $this->models($producer));
        self::assertSame('l0', $this->models($producer)[0]);
        $producer->draw('more', new Draw(), new Randomizer());
        self::assertCount(Producer::MODELS, $this->models($producer));
        self::assertSame('l1', $this->models($producer)[0]);
    }

    public function testAListLearnsOnceByTagsAsked(): void
    {
        $lists = ['n' => ['entries' => [['text' => 'aaa', 'tags' => ['g' => 'f']], ['text' => 'bbb', 'tags' => ['g' => 'm']]], 'markov' => ['order' => 1, 'min_length' => 1, 'max_length' => 2]]];
        $producer = new Producer(Catalogs::of($lists, ['g' => ['templates' => "{{ pick('n', where: {g: 'f'}) }}{{ pick('n', where: {g: 'm'}) }}{{ pick('n', where: {g: 'f'})|length }}"]]), new Limits(), 'en', new Grammars(), new DiceRoller(), new SteppingTimer(0.0));

        self::assertMatchesRegularExpression('/^a+b+\d$/', Documents::text($producer->draw('g', new Draw(), new Randomizer())->first()));
        self::assertSame(['n', 'n'], $this->models($producer));
    }

    /**
     * @return list<string> the lists of the Markov models kept, the oldest first
     */
    private function models(Producer $producer): array
    {
        /** @var list<array{string, array<string, list<string>>, MarkovModel}> $models */
        $models = new ReflectionProperty($producer, 'models')->getValue($producer);

        return array_column($models, 0);
    }

    public function testTheCollectorRunsAtTheDefaultPriority(): void
    {
        self::assertSame(0, new ReferenceCollector()->getPriority());
    }
}
