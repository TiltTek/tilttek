<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

use Closure;
use Error as PhpError;
use Generator;
use InvalidArgumentException;
use LogicException;
use Random\Randomizer;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use Stringable;
use Throwable;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Exception\DiceException;
use Tilttek\Generator\Definition\Attribution;
use Tilttek\Generator\Definition\Body;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Definition\Entry;
use Tilttek\Generator\Definition\EntryList;
use Tilttek\Generator\Definition\Field;
use Tilttek\Generator\Definition\GenerateField;
use Tilttek\Generator\Definition\GeneratorDefinition;
use Tilttek\Generator\Definition\GraphBody;
use Tilttek\Generator\Definition\GridBody;
use Tilttek\Generator\Definition\MapLayout;
use Tilttek\Generator\Definition\MarkovChain;
use Tilttek\Generator\Definition\ObjectBody;
use Tilttek\Generator\Definition\Template;
use Tilttek\Generator\Definition\TemplateField;
use Tilttek\Generator\Definition\TextBody;
use Tilttek\Generator\Draw;
use Tilttek\Generator\DrawResult;
use Tilttek\Generator\Exception\ExhaustedList;
use Tilttek\Generator\Exception\GenerationFailed;
use Tilttek\Generator\Exception\GeneratorException;
use Tilttek\Generator\Exception\InvalidCatalog;
use Tilttek\Generator\Exception\LimitExceeded;
use Tilttek\Generator\Exception\UnknownTag;
use Tilttek\Generator\Grammar\ArticleKind;
use Tilttek\Generator\Grammar\Gender;
use Tilttek\Generator\Grammar\Grammar;
use Tilttek\Generator\Grammar\Grammars;
use Tilttek\Generator\Limits;
use Tilttek\Generator\Timer;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Loader\ArrayLoader;
use Twig\NodeTraverser;
use Twig\Sandbox\SandboxInterface;
use Twig\Source;

/**
 * Makes the results of a catalog: compiles its templates in a dedicated Twig environment, checks them, and renders
 * them in its `Twig\Sandbox\Sandbox` with the functions that pick, generate and roll and the filters of the grammars.
 *
 * @internal
 */
final class Producer
{
    /**
     * The most tag filters whose entries a list keeps.
     */
    public const int POOLS_PER_LIST = 64;

    /**
     * The most Markov models kept, all lists together.
     */
    public const int MODELS = 256;

    private readonly Environment $twig;

    private readonly SandboxInterface $sandbox;

    private readonly ArrayLoader $loader;

    private readonly PausedTimer $timer;

    /**
     * @var array<string, EntryList> the lists read, by name
     */
    private array $lists = [];

    /**
     * @var array<string, GeneratorDefinition> the generators read, by name, whose templates the loader has
     */
    private array $generators = [];

    /**
     * @var array<string, true> the templates Twig has loaded, by name
     */
    private array $loaded = [];

    private ?Run $run = null;

    /**
     * @var array<string, Attribution> the attributions of the lists, entries and generators the draw used, by their texts
     */
    private array $credits = [];

    /**
     * @var array<string, array<string, array{list<Entry>, list<int>}>> by list and digest of the tags a pick filtered on, the entries that match them and their running weights
     */
    private array $pools = [];

    /**
     * @var list<array{string, string, MarkovModel}> what the Markov lists learnt, by list and digest of the tags, the oldest first
     */
    private array $models = [];

    public function __construct(
        private readonly Catalog $catalog,
        private readonly Limits $limits,
        private readonly string $locale,
        private readonly Grammars $grammars,
        private readonly DiceRoller $dice,
        Timer $timer,
        string|false $cache = false,
    ) {
        $this->timer = new PausedTimer($timer);
        $this->loader = new ArrayLoader();
        $twig = new SandboxedTwig($this->loader, $cache);
        $this->twig = $twig->environment;
        $this->sandbox = $twig->sandbox;
        $this->twig->addExtension(new GeneratorExtension($this));
        $this->twig->addNodeVisitor(new DepthVisitor());
        $this->twig->addNodeVisitor(new ReserveVisitor());
        $this->twig->addNodeVisitor(new CompareVisitor());
    }

    /**
     * Every problem of the catalog: an unknown language, a filter or a generator that does not exist, a dice
     * expression that does not parse, a template that does not compile, leaves the sandbox or names a list, a tag or
     * a generator that does not exist.
     *
     * @return list<Problem>
     *
     * @throws InvalidCatalog when the templates are too many or too long to be read
     */
    public function check(): array
    {
        $problems = [];
        $sources = $this->sources();

        foreach ($this->catalog->generators() as $generator) {
            array_push($problems, ...$this->checkDefinition($generator->name, $generator));
        }

        foreach ($sources as $name => $source) {
            array_push($problems, ...$this->checkTemplate($name, $source));
        }

        return $problems;
    }

    /**
     * Reads every list and compiles every template of a checked catalog, so that no draw has to.
     */
    public function compile(): void
    {
        $this->lists = $this->catalog->lists();

        foreach ($this->catalog->generators() as $generator) {
            foreach ($this->templatesOf($this->generator($generator->name)) as $template => $source) {
                $this->load($template);
            }
        }
    }

    public function draw(string $name, Draw $draw, Randomizer $randomizer): DrawResult
    {
        $definition = $this->generator($name);

        if ($draw->count > $this->limits->results) {
            throw LimitExceeded::of('results per draw', $this->limits->results);
        }

        // The time and the memory of the whole draw count from here: every result, and every attempt of a unique draw.
        $started = $this->timer->now();
        $memory = new MemoryMeter();
        $this->credits = [];

        if ($definition->hasState()) {
            return $this->remember($definition, $draw, $randomizer, $started, $memory);
        }

        $make = fn (): mixed => $this->once($randomizer, fn (): mixed => $this->produce($definition), $started, $memory);
        $results = $draw->unique ? $this->distinct($draw->count, $make) : array_map(static fn (): mixed => $make(), range(1, $draw->count));

        return new DrawResult($name, $results, $draw->count, attributions: $this->credits());
    }

    /**
     * `pick('list')`, `pick('list', 2)`, `pick('list', where: {gender: 'f'})`, `pick('list', not: [a, b])`: one entry,
     * or several without duplicates, chosen by weight among those whose tags match and whose text is not excluded.
     *
     * @param array<array-key, mixed> $where
     *
     * @return Entry|list<Entry>
     */
    public function pick(string $list, ?int $count = null, array $where = [], mixed $not = []): Entry|array
    {
        $run = $this->run();
        $entries = $this->list($list);
        $tags = $this->where($entries, $where);
        $excluded = $this->texts($not);
        [$candidates, $running] = $this->pool($entries, $tags);

        if ($entries->markov instanceof MarkovChain && [] !== $candidates) {
            $this->credit($entries->attribution);

            return $this->invent($list, $this->model($list, $entries->markov, $tags, $candidates), $tags, $count, $excluded);
        }

        if (null === $count && [] === $excluded && [] !== $candidates) {
            $run->tick();

            return $this->credited($candidates[$this->choose($running, $run->randomizer)], $entries);
        }

        $candidates = array_values(array_filter($candidates, static fn (Entry $entry): bool => !\in_array($entry->text, $excluded, true)));
        $picked = [];

        while (\count($picked) < ($count ?? 1) && [] !== $candidates) {
            $run->tick();
            $entry = $candidates[$this->weighted(array_map(static fn (Entry $entry): int => $entry->weight, $candidates), $run->randomizer)];
            $picked[] = $this->credited($entry, $entries);
            $candidates = array_values(array_filter($candidates, static fn (Entry $candidate): bool => $candidate->text !== $entry->text));
        }

        if (null !== $count) {
            return $picked;
        }

        return $picked[0] ?? throw ExhaustedList::named($list);
    }

    /**
     * `generate('npc')`, `generate('dish', 3)`, `generate('story', with: {hero: name})`: another generator's result, or
     * several without duplicates; the values given `with` are variables of its templates.
     *
     * @param array<array-key, mixed> $with
     */
    public function generate(string $name, ?int $count = null, array $with = []): mixed
    {
        $definition = $this->generator($name);
        $with = $this->with($with);

        if (null === $count) {
            return $this->produce($definition, $with);
        }

        return $this->distinct($count, fn (): mixed => $this->produce($definition, $with));
    }

    /**
     * `between(1, 100)`: a whole number from the first to the second, both included, with the draw's randomness.
     */
    public function between(int $min, int $max): int
    {
        if ($min > $max) {
            throw new InvalidArgumentException(\sprintf('The range from %d to %d is empty.', $min, $max));
        }

        $run = $this->run();
        $run->tick();

        return $run->randomizer->getInt($min, $max);
    }

    /**
     * One step of a template: a turn of a loop or an assignment (see `StepVisitor`).
     */
    public function step(): void
    {
        $this->run()->step();
    }

    /**
     * Checks that a copy of this many bytes fits in the limits of memory (see `ReserveVisitor`).
     */
    public function reserve(int $bytes): void
    {
        $this->run()->reserve($bytes);
    }

    /**
     * Checks the time at a turn of an arrow function and before an array is gone through, and that this array holds no
     * more values than the limit of steps (see `CompareVisitor`).
     */
    public function compared(mixed $value, bool $turn): void
    {
        if ($turn || \is_array($value)) {
            $this->run()->checkTime();
        }

        if (\is_array($value)) {
            iterator_count($this->unfolded($value));
        }
    }

    /**
     * `text|replace({'a': 'b'})`: Twig's `replace`, refused when the text it would return could be longer than the
     * limit of bytes — measured before any replacement is made.
     *
     * @param iterable<mixed, mixed> $from
     */
    public function replace(mixed $text, iterable $from): string
    {
        $text = null === $text ? '' : $this->text($text);
        $pairs = [];
        $bound = \strlen($text);

        foreach ($from as $search => $replacement) {
            $search = $this->text($search);
            $replacement = null === $replacement ? '' : $this->text($replacement);

            if ('' === $search) {
                continue;
            }

            $pairs[$search] = $replacement;
            // At most as many replacements as the text has occurrences of the search apart, each growing it by the
            // difference of their lengths.
            $bound += substr_count($text, $search) * max(0, \strlen($replacement) - \strlen($search));
        }

        $this->bound($bound, 'replace');

        return strtr($text, $pairs);
    }

    /**
     * `list|join(', ')`, `list|join(', ', ' and ')`: Twig's `join`, refused when the text it would return is longer
     * than the limit of bytes — measured before it is made.
     */
    public function join(mixed $values, string $glue = '', ?string $and = null): string
    {
        $values = array_map($this->text(...), is_iterable($values) ? iterator_to_array($values, false) : [$values]);
        $count = \count($values);

        if (0 === $count) {
            return '';
        }

        $this->bound(array_sum(array_map(strlen(...), $values)) + ($count - 1) * max(\strlen($glue), \strlen($and ?? $glue)), 'join');

        if (null === $and || 1 === $count) {
            return implode($glue, $values);
        }

        return implode($glue, \array_slice($values, 0, -1)).$and.$values[$count - 1];
    }

    /**
     * `roll('2d6')`: the total of a roll of `tilttek/dice`, with the draw's randomness; the first total of a pool. A
     * roll of custom dice whose faces have no value has no total, and fails the template.
     */
    public function roll(string $expression): int
    {
        $run = $this->run();
        $run->tick();

        return $this->dice->roll($this->dice->parse($expression), $run->randomizer)->totals()[0] ?? throw new InvalidArgumentException(\sprintf('The roll "%s" has no total.', $expression));
    }

    public function upperFirst(mixed $text): string
    {
        $text = $this->text($text);

        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    public function elide(mixed $text): string
    {
        return $this->grammar()->elide($this->text($text));
    }

    /**
     * `word|article`, `word|article('indefinite')`, `word|article('definite', 'f', true)`: the word with its article,
     * by its `gender` field unless a gender is given, in the plural when asked.
     */
    public function article(mixed $subject, string $kind = 'definite', ?string $gender = null, bool $plural = false): string
    {
        $word = $plural ? $this->plural($subject) : $this->text($subject);
        $gender ??= $subject instanceof Entry ? $subject->grammar('gender') : null;

        return $this->grammar()->article($word, ArticleKind::from($kind), Gender::from($gender ?? 'm'), $plural);
    }

    /**
     * `adjective|agree(noun)`, `adjective|agree('f')`, `adjective|agree('f', true)`: the adjective in the gender and
     * number of a noun entry, or of those given; its `f`, `mp` and `fp` fields first, the language's rules otherwise.
     */
    public function agree(mixed $subject, mixed $with = null, bool $plural = false): string
    {
        $gender = $with instanceof Entry ? $with->grammar('gender') : (null === $with ? null : $this->text($with));
        $plural = $plural || ($with instanceof Entry && 'p' === $with->grammar('number'));
        $feminine = Gender::Feminine === Gender::from($gender ?? 'm');
        $form = $subject instanceof Entry ? $subject->grammar(($feminine ? 'f' : 'm').($plural ? 'p' : '')) : null;

        if (null !== $form) {
            return $form;
        }

        $singular = $this->text($subject);

        if ($feminine) {
            $singular = ($subject instanceof Entry ? $subject->grammar('f') : null) ?? $this->grammar()->feminine($singular);
        }

        return $plural ? $this->grammar()->plural($singular) : $singular;
    }

    /**
     * `word|plural`, `word|plural(count)`: the plural of a word — its `plural` field first — or the word itself when
     * the count takes the singular.
     */
    public function plural(mixed $subject, ?int $count = null): string
    {
        if (null !== $count && !$this->grammar()->isPlural($count)) {
            return $this->text($subject);
        }

        return ($subject instanceof Entry ? $subject->grammar('plural') : null) ?? $this->grammar()->plural($this->text($subject));
    }

    /**
     * The template names of the whole catalog and their sources, counted as they are gathered: a catalog with too many,
     * or too long, is refused before any is read by Twig.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $sources = [];
        $bytes = 0;

        foreach ($this->templates() as $name => $source) {
            $sources[$name] = $source;
            $bytes += \strlen($source);

            if (\count($sources) > $this->limits->templates) {
                throw new InvalidCatalog([new Problem('catalog', \sprintf('it has more than %d templates', $this->limits->templates))]);
            }

            if (\strlen($source) > $this->limits->templateBytes) {
                throw new InvalidCatalog([new Problem($name, \sprintf('it takes more than %d bytes', $this->limits->templateBytes))]);
            }

            if ($bytes > $this->limits->catalogBytes) {
                throw new InvalidCatalog([new Problem('catalog', \sprintf('its templates take more than %d bytes', $this->limits->catalogBytes))]);
            }
        }

        return $sources;
    }

    /**
     * The templates of every generator, one by one.
     *
     * @return iterable<string, string>
     */
    private function templates(): iterable
    {
        foreach ($this->catalog->generators() as $generator) {
            yield from $this->templatesOf($generator);
        }
    }

    /**
     * The templates of a generator one by one, by name: `name:template:0`, `name:var:gender`, `name:field:keeper`, `name:cell`,
     * `name:state:weather:start`, `name:state:weather:next`.
     *
     * @return iterable<string, string>
     */
    private function templatesOf(GeneratorDefinition $generator): iterable
    {
        $name = $generator->name;

        foreach ($generator->state as $value => $state) {
            yield $name.':state:'.$value.':start' => $state->start;

            if (null !== $state->next) {
                yield $name.':state:'.$value.':next' => $state->next;
            }
        }

        foreach ($generator->vars as $var => $source) {
            yield $name.':var:'.$var => $source;
        }

        yield from $this->bodyTemplates($name, $generator->body);
    }

    /**
     * The templates of a body; a text generator's filters wrap each of its templates.
     *
     * @return iterable<string, string>
     */
    private function bodyTemplates(string $name, Body $body): iterable
    {
        if ($body instanceof TextBody) {
            $filters = implode('|', array_filter($body->filters, static fn (string $filter): bool => 1 === preg_match('/^[a-z_][a-z0-9_]*$/', $filter)));

            foreach ($body->templates as $index => $template) {
                yield $name.':template:'.$index => '' === $filters ? $template->source : '{% apply '.$filters.' %}'.$template->source.'{% endapply %}';
            }
        }

        if ($body instanceof ObjectBody) {
            foreach ($body->fields as $field => $value) {
                if ($value instanceof TemplateField) {
                    yield $name.':field:'.$field => $value->source;
                }
            }
        }

        if (($body instanceof GridBody || $body instanceof GraphBody) && $body->cell instanceof TemplateField) {
            yield $name.':cell' => $body->cell->source;
        }
    }

    /**
     * @return list<Problem>
     */
    private function checkDefinition(string $name, GeneratorDefinition $generator): array
    {
        $problems = [];

        if (null !== $generator->locale && !$this->grammars->has($generator->locale)) {
            $problems[] = new Problem($name, \sprintf('no grammar is known for the language "%s"', $generator->locale));
        }

        $body = $generator->body;
        $fields = $body instanceof ObjectBody ? $body->fields : [];

        if ($body instanceof TextBody) {
            foreach ($body->filters as $filter) {
                if (1 !== preg_match('/^[a-z_][a-z0-9_]*$/', $filter)) {
                    $problems[] = new Problem($name, \sprintf('"%s" is not a filter name', $filter));
                }
            }
        }

        if ($body instanceof GridBody || $body instanceof GraphBody) {
            $fields['cell'] = $body->cell;
        }

        if ($body instanceof GraphBody && \is_string($body->nodes)) {
            try {
                $this->dice->parse($body->nodes);
            } catch (DiceException $exception) {
                $problems[] = new Problem($name, \sprintf('the number of nodes "%s" does not roll: %s', $body->nodes, $exception->getMessage()));
            }
        }

        foreach ($fields as $field => $value) {
            if ($value instanceof GenerateField && !$this->catalog->hasGenerator($value->generator)) {
                $problems[] = new Problem($name.':'.$field, \sprintf('the generator "%s" does not exist', $value->generator));
            }
        }

        return $problems;
    }

    /**
     * @return list<Problem>
     */
    private function checkTemplate(string $name, string $source): array
    {
        $collector = new ReferenceCollector();

        try {
            new NodeTraverser($this->twig, [$collector])->traverse($this->twig->parse($this->twig->tokenize(new Source($source, $name))));
            new SandboxPolicy()->checkSecurity($collector->tags, $collector->filters, $collector->functions, $collector->tests);
        } catch (Error $error) {
            return [new Problem($name, $error->getRawMessage())];
        } catch (PhpError) {
            // Twig reads nested parentheses by recursion, and PHP stops it when its stack is full.
            return [new Problem($name, 'a template nests too many levels to be read')];
        }

        $problems = $collector->range ? [new Problem($name, 'the range operator ".." is not allowed')] : [];

        foreach ($collector->references as $reference) {
            if ('generate' === $reference['function']) {
                if (!$this->catalog->hasGenerator($reference['name'])) {
                    $problems[] = new Problem($name, \sprintf('the generator "%s" does not exist', $reference['name']));
                }

                continue;
            }

            if (!$this->catalog->hasList($reference['name'])) {
                $problems[] = new Problem($name, \sprintf('the list "%s" does not exist', $reference['name']));

                continue;
            }

            foreach ($reference['tags'] as $tag) {
                if (!$this->catalog->list($reference['name'])->hasTag($tag)) {
                    $problems[] = new Problem($name, \sprintf('no entry of the list "%s" has the tag "%s"', $reference['name'], $tag));
                }
            }
        }

        return $problems;
    }

    /**
     * @param array<string, mixed> $with
     */
    private function produce(GeneratorDefinition $definition, array $with = []): mixed
    {
        return $this->make($definition, null, $with)[0];
    }

    /**
     * One result and the state it leaves: the state first, from the previous one, then the variables, then the body.
     *
     * @param array<string, string>|null $previous
     * @param array<string, mixed>       $with     the variables the caller gives
     *
     * @return array{mixed, array<string, string>}
     */
    private function make(GeneratorDefinition $definition, ?array $previous, array $with = []): array
    {
        $run = $this->run();
        $run->enter($definition->locale ?? $this->locale);
        $this->credit($definition->attribution);

        try {
            $state = $this->advance($definition, $previous);
            $context = ($definition->hasState() ? ['previous' => $previous ?? [], 'state' => $state] : []) + $with;

            return [$this->body($definition, $context), $state];
        } finally {
            $run->leave();
        }
    }

    /**
     * The state after one result: each value, in order, given by its start template when the previous state has none,
     * by its next template otherwise, or kept. Its templates see the previous state as `previous`, and as `state` the
     * values given so far over the previous ones.
     *
     * @param array<string, string>|null $previous
     *
     * @return array<string, string>
     */
    private function advance(GeneratorDefinition $definition, ?array $previous): array
    {
        $previous ??= [];
        $current = array_intersect_key($previous, $definition->state);

        foreach ($definition->state as $name => $value) {
            $kind = \array_key_exists($name, $previous) ? (null === $value->next ? null : 'next') : 'start';

            if (null === $kind) {
                continue;
            }

            $text = $this->render($definition->name.':state:'.$name.':'.$kind, ['previous' => $previous, 'state' => $current]);

            if (mb_strlen($text) > Draw::STATE_LENGTH) {
                throw LimitExceeded::of('characters per state value', Draw::STATE_LENGTH);
            }

            $current[$name] = $text;
        }

        return array_replace(array_map(static fn (): string => '', $definition->state), $current);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function body(GeneratorDefinition $definition, array $context): mixed
    {
        foreach (array_keys($definition->vars) as $var) {
            $context[$var] = $this->render($definition->name.':var:'.$var, $context);
        }

        $body = $definition->body;

        if ($body instanceof TextBody) {
            $index = $this->weighted(array_map(static fn (Template $template): int => $template->weight, $body->templates), $this->run()->randomizer);

            return $this->render($definition->name.':template:'.$index, $context);
        }

        if ($body instanceof ObjectBody) {
            $result = [];

            foreach ($body->fields as $name => $field) {
                $result[$name] = $context[$name] = $this->fill($field, $definition->name.':field:'.$name, $context);
            }

            return $result;
        }

        if ($body instanceof GridBody) {
            return $this->grid($definition->name, $body, $context);
        }

        if ($body instanceof GraphBody) {
            return $this->graph($definition->name, $body, $context);
        }

        throw new LogicException(\sprintf('The generator "%s" has a body of an unknown kind.', $definition->name));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function fill(Field $field, string $template, array $context): mixed
    {
        if ($field instanceof GenerateField) {
            return $this->generate($field->generator, $field->count);
        }

        return $this->render($template, $context);
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array{layout: string, width: int, height: int, cells: list<array<string, mixed>>}
     */
    private function grid(string $name, GridBody $body, array $context): array
    {
        if ($body->width * $body->height > $this->limits->cells) {
            throw LimitExceeded::of('cells per map', $this->limits->cells);
        }

        $cells = [];

        for ($y = 0; $y < $body->height; ++$y) {
            for ($x = 0; $x < $body->width; ++$x) {
                $place = MapLayout::Square === $body->layout ? ['x' => $x, 'y' => $y] : ['col' => $x, 'row' => $y, 'q' => $x - intdiv($y, 2), 'r' => $y];
                $cells[] = $place + ['value' => $this->fill($body->cell, $name.':cell', $place + $context)];
            }
        }

        return ['layout' => $body->layout->value, 'width' => $body->width, 'height' => $body->height, 'cells' => $cells];
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array{layout: string, nodes: list<array{id: int, value: mixed}>, edges: list<array{int, int}>}
     */
    private function graph(string $name, GraphBody $body, array $context): array
    {
        $count = max(1, \is_int($body->nodes) ? $body->nodes : $this->roll($body->nodes));

        if ($count > $this->limits->cells) {
            throw LimitExceeded::of('cells per map', $this->limits->cells);
        }

        $randomizer = $this->run()->randomizer;
        $nodes = [];
        $edges = [];

        for ($id = 0; $id < $count; ++$id) {
            $nodes[] = ['id' => $id, 'value' => $this->fill($body->cell, $name.':cell', ['index' => $id, 'count' => $count] + $context)];

            if ($id > 0) {
                $edges[($other = $randomizer->getInt(0, $id - 1)).'-'.$id] = [$other, $id];
            }
        }

        $extra = min($body->extraEdges, intdiv($count * ($count - 1), 2) - ($count - 1));

        while ($extra > 0) {
            $this->run()->tick();
            $one = $randomizer->getInt(0, $count - 1);
            $other = $randomizer->getInt(0, $count - 1);
            $pair = [min($one, $other), max($one, $other)];

            if ($pair[0] !== $pair[1] && !isset($edges[$pair[0].'-'.$pair[1]])) {
                $edges[$pair[0].'-'.$pair[1]] = $pair;
                --$extra;
            }
        }

        ksort($edges, \SORT_NATURAL);

        return ['layout' => 'graph', 'nodes' => $nodes, 'edges' => array_values($edges)];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context): string
    {
        $this->load($template);
        $this->run()->checkTime();

        try {
            $output = $this->sandbox->render($template, $context);
        } catch (Error $error) {
            throw $this->unwrap($template, $error);
        }

        // The spaces are gathered in a copy of the text, trimmed in another.
        $this->run()->reserve(2 * \strlen($output));

        return trim(preg_replace('/\s+/u', ' ', $output) ?? $output);
    }

    /**
     * The list of this name, read from the catalog the first time a pick asks for it.
     */
    private function list(string $name): EntryList
    {
        return $this->lists[$name] ??= $this->aside(fn (): EntryList => $this->catalog->list($name));
    }

    /**
     * The generator of this name, read from the catalog the first time a draw asks for it, its templates given to Twig.
     */
    private function generator(string $name): GeneratorDefinition
    {
        return $this->generators[$name] ??= $this->aside(function () use ($name): GeneratorDefinition {
            $generator = $this->catalog->generator($name);

            foreach ($this->templatesOf($generator) as $template => $source) {
                $this->loader->setTemplate($template, $source);
            }

            return $generator;
        });
    }

    /**
     * Loads a template before it is first rendered, compiled if the cache does not have it.
     */
    private function load(string $template): void
    {
        $this->loaded[$template] ??= $this->aside(function () use ($template): true {
            $this->twig->load($template);

            return true;
        });
    }

    /**
     * Reads or compiles a part of the catalog. It is kept for the next draws, so neither its time nor its memory counts
     * against the limits of the one that needs it first, as when the whole catalog was compiled beforehand.
     *
     * @template T
     *
     * @param-immediately-invoked-callable $work
     *
     * @param Closure(): T $work
     *
     * @return T
     */
    private function aside(Closure $work): mixed
    {
        $run = $this->run;

        return $run instanceof Run ? $this->timer->pause(static fn (): mixed => $run->apart($work)) : $work();
    }

    private function unwrap(string $template, Error $error): Throwable
    {
        for ($cause = $error->getPrevious(); $cause instanceof Throwable; $cause = $cause->getPrevious()) {
            if ($cause instanceof GeneratorException) {
                return $cause;
            }
        }

        return GenerationFailed::in($template, $error->getPrevious() ?? $error);
    }

    /**
     * Makes one result in a run of its own: a long-running process keeps no randomizer from one draw to the next.
     *
     * @template T
     *
     * @param Closure(): T $work
     * @param float        $started when the draw started
     * @param MemoryMeter  $memory  what the draw has taken
     *
     * @return T
     */
    private function once(Randomizer $randomizer, Closure $work, float $started, MemoryMeter $memory): mixed
    {
        $this->run = new Run($randomizer, $this->limits, $this->timer, $this->locale, $started, $memory);

        try {
            return $work();
        } finally {
            $this->run = null;
        }
    }

    /**
     * The draw of a generator with a state: each result starts from the state the one before left — the first from the
     * state the draw brings, or from nothing — and the draw returns the state of its last result. A unique draw drops a
     * result it already has, and the state that result left.
     */
    private function remember(GeneratorDefinition $definition, Draw $draw, Randomizer $randomizer, float $started, MemoryMeter $memory): DrawResult
    {
        $state = $draw->state;
        $results = [];
        $seen = [];
        $attempts = $draw->unique ? $draw->count * $this->limits->attempts : $draw->count;

        for ($attempt = 0; $attempt < $attempts && \count($results) < $draw->count; ++$attempt) {
            [$result, $next] = $this->once($randomizer, fn (): array => $this->make($definition, $state), $started, $memory);

            if ($draw->unique) {
                $key = $this->fingerprint($result);

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
            }

            $results[] = $result;
            $state = $next;
        }

        return new DrawResult($definition->name, $results, $draw->count, $state, $this->credits());
    }

    /**
     * Words a Markov list invents, one or several without duplicates, none of them excluded and — unless the chain
     * allows it — none of them an entry; each attempt counts as a pick. An invented word carries the tags the pick
     * filtered on.
     *
     * @param array<string, list<string>> $tags
     * @param list<string>                $excluded
     *
     * @return Entry|list<Entry>
     */
    private function invent(string $list, MarkovModel $model, array $tags, ?int $count, array $excluded): Entry|array
    {
        $run = $this->run();
        $taken = array_fill_keys(array_map(mb_strtolower(...), $excluded), true);
        $picked = [];

        for ($attempt = 0; $attempt < ($count ?? 1) * MarkovChain::ATTEMPTS && \count($picked) < ($count ?? 1); ++$attempt) {
            $run->tick();
            $word = $model->word($run->randomizer);
            $key = mb_strtolower((string) $word);

            if (null === $word || isset($taken[$key]) || (!$model->chain->allowEntries && $model->knows($key))) {
                continue;
            }

            $taken[$key] = true;
            $picked[] = new Entry($word, 1, [], $tags);
        }

        if (null !== $count) {
            return $picked;
        }

        return $picked[0] ?? throw ExhaustedList::invented($list, MarkovChain::ATTEMPTS);
    }

    /**
     * Results made one after the other until there are enough different ones, or until the attempts the limits allow
     * are spent.
     *
     * @param Closure(): mixed $make
     *
     * @return list<mixed>
     */
    private function distinct(int $count, Closure $make): array
    {
        $results = [];

        for ($attempt = 0; $attempt < $count * $this->limits->attempts && \count($results) < $count; ++$attempt) {
            $result = $make();
            $results[$this->fingerprint($result)] = $result;
        }

        return array_values($results);
    }

    /**
     * What tells a result from another, without keeping a second copy of it.
     */
    private function fingerprint(mixed $result): string
    {
        return hash('xxh128', json_encode($result, \JSON_THROW_ON_ERROR));
    }

    /**
     * An index chosen by weight; a single choice takes no randomness.
     *
     * @param list<int> $weights
     */
    private function weighted(array $weights, Randomizer $randomizer): int
    {
        if (1 === \count($weights)) {
            return 0;
        }

        $roll = $randomizer->getInt(1, array_sum($weights));

        foreach ($weights as $index => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $index;
            }
        }

        throw new LogicException('A weighted choice always finds an index.');
    }

    /**
     * The entries of a list whose tags match and their running weights: computed at the first pick that filters the
     * list on these tags, and kept, since a catalog does not change. A list keeps at most `POOLS_PER_LIST` of them, so
     * that a long-running process does not grow with tags drawn at random; the others are computed at each pick.
     *
     * @param array<string, list<string>> $tags
     *
     * @return array{list<Entry>, list<int>}
     */
    private function pool(EntryList $list, array $tags): array
    {
        $key = $this->digest($tags);

        if (isset($this->pools[$list->name][$key])) {
            return $this->pools[$list->name][$key];
        }

        if (\count($this->pools[$list->name] ?? []) >= self::POOLS_PER_LIST) {
            return $this->filter($list, $tags);
        }

        return $this->run()->apart(fn (): array => $this->pools[$list->name][$key] = $this->filter($list, $tags));
    }

    /**
     * @param array<string, list<string>> $tags
     *
     * @return array{list<Entry>, list<int>}
     */
    private function filter(EntryList $list, array $tags): array
    {
        $candidates = array_values(array_filter($list->entries, static fn (Entry $entry): bool => $entry->matches($tags)));
        $running = [];
        $total = 0;

        foreach ($candidates as $entry) {
            $running[] = $total += $entry->weight;
        }

        return [$candidates, $running];
    }

    /**
     * What the tags of a pick are kept as from a draw to the next: a template chooses how long they are.
     * Each text is hashed first, since `json_encode()` refuses the bytes that are not UTF-8.
     *
     * @param array<string, list<string>> $tags
     */
    private function digest(array $tags): string
    {
        $digests = array_map(static fn (array $values): array => array_map(static fn (string $value): string => hash('sha256', $value), $values), $tags);

        return hash('sha256', json_encode($digests, \JSON_THROW_ON_ERROR));
    }

    /**
     * What a Markov list learnt from the entries these tags leave: learnt at the first pick, and always kept, the oldest
     * models leaving to make room under the limit of letters. A list past that limit alone is refused before it is
     * learnt.
     *
     * @param array<string, list<string>> $tags
     * @param list<Entry>                 $entries
     */
    private function model(string $list, MarkovChain $chain, array $tags, array $entries): MarkovModel
    {
        $key = $this->digest($tags);
        $kept = array_find($this->models, static fn (array $model): bool => $model[0] === $list && $model[1] === $key);

        if (null !== $kept) {
            return $kept[2];
        }

        $letters = MarkovModel::lettersOf($entries);

        if ($letters > $this->limits->letters) {
            throw LimitExceeded::of('letters learnt by a list', $this->limits->letters);
        }

        return $this->run()->apart(function () use ($list, $chain, $key, $entries, $letters): MarkovModel {
            $letters += array_sum(array_map(static fn (array $model): int => $model[2]->letters, $this->models));

            while ([] !== $this->models && ($letters > $this->limits->letters || \count($this->models) >= self::MODELS)) {
                $letters -= array_shift($this->models)[2]->letters;
            }

            $model = MarkovModel::learn($chain, $entries);
            $this->models[] = [$list, $key, $model];

            return $model;
        });
    }

    /**
     * The index an entry is chosen at by weight, from the running weights: the same index, for the same roll, as
     * `weighted()` finds by walking the weights.
     *
     * @param list<int> $running
     */
    private function choose(array $running, Randomizer $randomizer): int
    {
        if (1 === \count($running)) {
            return 0;
        }

        $high = \count($running) - 1;
        $roll = $randomizer->getInt(1, $running[$high]);
        $low = 0;

        while ($low < $high) {
            $middle = intdiv($low + $high, 2);

            if ($running[$middle] < $roll) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        return $low;
    }

    /**
     * @param array<array-key, mixed> $where
     *
     * @return array<string, list<string>>
     */
    private function where(EntryList $list, array $where): array
    {
        $tags = [];

        foreach ($where as $tag => $values) {
            $tag = (string) $tag;

            if (!$list->hasTag($tag)) {
                throw UnknownTag::in($list->name, $tag);
            }

            $tags[$tag] = $this->texts($values);
        }

        return $tags;
    }

    /**
     * The texts of a `where` or a `not`, whatever the arrays they are in. Arrays that hold the same one several times
     * share it in memory, and unfold here: their values are counted, and the time checked.
     *
     * @return list<string>
     */
    private function texts(mixed $values): array
    {
        if (!\is_array($values)) {
            return [$this->text($values)];
        }

        if ([] === $values) {
            return [];
        }

        $this->run()->checkTime();
        $texts = [];

        foreach ($this->unfolded($values) as $value) {
            if (!\is_array($value)) {
                $texts[] = $this->text($value);
            }
        }

        return $texts;
    }

    /**
     * Every value and array an array holds, at any depth, up to the limit of steps.
     *
     * @param array<array-key, mixed> $values
     *
     * @return Generator<int, mixed>
     */
    private function unfolded(array $values): Generator
    {
        $count = 0;

        foreach (new RecursiveIteratorIterator(new RecursiveArrayIterator($values, RecursiveArrayIterator::CHILD_ARRAYS_ONLY), RecursiveIteratorIterator::SELF_FIRST) as $value) {
            if (++$count > $this->limits->steps) {
                throw LimitExceeded::of('values per array', $this->limits->steps);
            }

            yield $value;
        }
    }

    private function text(mixed $value): string
    {
        if (\is_scalar($value) || $value instanceof Stringable) {
            return (string) $value;
        }

        throw new InvalidArgumentException(\sprintf('A text is expected, not %s.', get_debug_type($value)));
    }

    /**
     * The variables given to `generate()`: names of a letter then letters, digits or `_`, never `loop`, `state` or
     * `previous`.
     *
     * @param array<array-key, mixed> $with
     *
     * @return array<string, mixed>
     */
    private function with(array $with): array
    {
        foreach (array_keys($with) as $name) {
            if (!\is_string($name) || 1 !== preg_match('/^[A-Za-z]\w*$/D', $name) || \in_array($name, ['loop', ...GeneratorDefinition::STATE_NAMES], true)) {
                throw new InvalidArgumentException(\sprintf('"%s" is not a name of a variable given to a generator.', $name));
            }
        }

        /** @var array<string, mixed> $with */
        return $with;
    }

    /**
     * Refuses a text a filter would make past the limit of bytes, or of memory.
     */
    private function bound(int $bytes, string $filter): void
    {
        if ($bytes > $this->limits->bytes) {
            throw LimitExceeded::of(\sprintf('bytes made by "%s"', $filter), $this->limits->bytes);
        }

        $this->reserve($bytes);
    }

    /**
     * An entry picked, whose attribution — or its list's — the draw keeps.
     */
    private function credited(Entry $entry, EntryList $list): Entry
    {
        $this->credit($entry->attribution ?? $list->attribution);

        return $entry;
    }

    /**
     * The attributions the draw used so far, in the order it first used them.
     *
     * @return list<Attribution>
     */
    private function credits(): array
    {
        return array_values($this->credits);
    }

    private function credit(?Attribution $attribution): void
    {
        if ($attribution instanceof Attribution) {
            $this->credits[implode("\0", [$attribution->source, $attribution->licence, $attribution->attribution])] ??= $attribution;
        }
    }

    private function grammar(): Grammar
    {
        return $this->grammars->for($this->run()->locale());
    }

    private function run(): Run
    {
        return $this->run ?? throw new LogicException('The generator functions are called during a draw only.');
    }
}
