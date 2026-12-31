# Drawing

`Generator::draw()` takes the name of a generator and a `Draw`, and returns a `DrawResult`:

```php
use Tilttek\Generator\Draw;

$result = $generator->draw('name.elf', new Draw(count: 5, unique: true, seed: 'table 7'));

$result->results;     // list of texts, structured results or maps
$result->first();     // the first result, or null
$result->isShort();   // fewer results than asked
$result->toArray();   // ['generator' => …, 'results' => […], 'requested' => 5, 'short' => false]
```

## Attributions

`DrawResult::$attributions` lists the `Attribution` of every list, entry and generator the results used — once each,
in the order the draw first used them —, so that the application shows the source, the licence and the attribution
of what it prints. An entry's own attribution takes the place of its list's; a word a Markov list invents carries its
list's. `toArray()` adds them under `attributions`, each as the texts it has, when there are any:

```php
$result->toArray()['attributions'];   // [['source' => 'Old tables', 'licence' => 'CC-BY-4.0'], …]
```

See [Lists and generators](lists-and-generators.md#where-the-text-comes-from).

## A state from one draw to the next

A generator with a state — a table with a memory — takes the state its last draw left, and returns the new one:

```php
$result = $generator->draw('weather', new Draw(count: 7, state: $saved));

$result->state;       // ['cell' => '13'], to keep for the next draw
$result->toArray();   // […, 'state' => ['cell' => '13']]
```

A draw's state is a map of at most `Draw::STATE_VALUES` (32) names to texts of at most `Draw::STATE_LENGTH` (1024)
characters, in UTF-8 like the seed; numbers, booleans and objects that print themselves are read as texts, anything else
is an `InvalidDefinition`. The library keeps no state: the application holds it between draws, by campaign, by table or
by person, and passes it back. A generator without a state ignores the one a draw brings, and its result has no state.
See [Tables with a memory](memory.md).

## Unique results

A unique draw — and `generate('name', 3)` in a template, and a field `{generate: name, count: 3}` — makes results one
after the other until it has enough different ones, comparing them whole, or until it has spent its attempts:
`Limits::$attempts` times the count. It never loops without end when the lists do not have enough: it returns what it
found, and `isShort()` says so. A unique draw of a generator with a state drops a result it already has together with
the state that result left.

## Randomness and seeds

A draw without a seed uses the generator's `Randomizer`: a secure engine by default, a scripted or seeded one in tests.
A draw with a seed uses `Xoshiro256StarStar` seeded with the SHA-256 of the seed: the same seed, the same catalog and
the same version of PHP give the same results, which lets a site replay a draw or share it by its seed. A seed is a
text of 1 to `Draw::SEED_LENGTH` (256) characters in UTF-8; any other is refused with `InvalidDefinition`.

## Limits

`Limits` stops a generator gone wild. Past one of these limits, the draw fails with `LimitExceeded`:

| Limit | Default | What it bounds |
|---|---|---|
| `depth` | 8 | Generators called inside each other, the drawn one included: a generator that calls itself stops. |
| `picks` | 1000 | Picks, rolls, `between`, calls, extra passages and attempts at an invented word of one result. |
| `milliseconds` | 250 | Processor time spent on one result, checked at each pick, roll, call and step, and before each template is rendered. |
| `attempts` | 10 | Attempts per result asked of a unique draw. |
| `results` | 100 | Results asked of one draw. |
| `cells` | 2500 | Cells of a map or nodes of a graph. |
| `drawMilliseconds` | 1000 | Processor time spent on the whole draw — every result, and every attempt of a unique draw —, checked like the time of a result. |
| `steps` | 10000 | Turns of every `for` loop and `{% set %}` assignments of one result; and the values and arrays that one `where:` or `not:` of a pick holds. |
| `bytes` | 65536 | The longest text, in bytes of UTF-8, that `replace` or `join` returns, measured before it is made. |
| `megabytes` | 16 | The memory one result may grow by, checked at each step and pick, and before a text or an array is copied. |
| `drawMegabytes` | 64 | The memory the whole draw may grow by, the results already made included, checked with that of a result. |
| `letters` | 100000 | The letters a Markov list learns from, the end of each entry included; and those of all the lists the generator keeps learnt. |

These bound what is read and compiled, before any draw. A loading past one of them is an `InvalidDefinition`, a catalog
an `InvalidCatalog`:

| Limit | Default | What it bounds |
|---|---|---|
| `files` | 1000 | The files one call of `FileLoader` reads. |
| `fileBytes` | 2097152 | The bytes of one file, read no further. |
| `loadBytes` | 16777216 | The bytes of all the files of one call. |
| `values` | 1000000 | The values and arrays the documents of one call hold, YAML aliases unfolded. |
| `templates` | 5000 | The templates of a catalog: templates, variables, fields, cells and values of a state. |
| `templateBytes` | 65536 | The bytes of one template, the filters of its generator included. |
| `catalogBytes` | 1048576 | The bytes of all the templates of a catalog. |

`Generator` takes the limits of the draws and of the templates, `FileLoader` those of the files: an application that
raises them gives the same `Limits` to both. What the generator keeps from one draw to the next — the entries of a list
filtered by tag, what a Markov list learnt — counts in the memory of no result and no draw.

Every template is compiled when the generator is built, so that the time limit counts the drawing only, not the first
compilation of a template. Without a cache directory (the `$cache` argument of `Generator`), Twig loads each compiled
template by `eval()`; with one, it writes each template to a PHP file of that directory and loads the file,
which an opcode cache then keeps. A long-running application gives it a directory.

An application that keeps a large catalog in a cache checks it once, when it writes the cache, then builds its generator
with `checked: true` on a `Catalog::onDemand()`, whose `CatalogSource` reads one list or one generator at a time:

```php
$generator = new Generator(Catalog::onDemand($source), $limits, cache: 'var/cache/generator', checked: true);
```

A draw then reads and compiles only what it uses. Neither the time nor the memory of a reading counts in the limits, as
when everything was read before; the sandbox and the limits hold the same. Say `checked` only of a catalog that a
`Generator` accepted with the same limits, language, grammars and dice: the names, the filters and the size of its
templates are not looked at again. `tilttek/generator-bundle` does all this.

A value of a state longer than `Draw::STATE_LENGTH` characters stops the draw with `LimitExceeded` too, since the next
draw could not bring it back.

The time is read on a `Timer`, `SystemTimer` by default: the processor time of the process, by `getrusage()`. A busy
machine that makes a draw wait for its turn spends none of its limit. No limit bounds the wait itself, since a template
has nothing to wait for: no file, no network, no pause. An application whose own grammar or randomness waits, for a
server for example, bounds that wait itself.

PHP reads the processor time of a process, not of a thread. Where threads share the process, FrankenPHP or any
thread-safe PHP, the work of the others would count: `SystemTimer` then reads the system's monotonic clock, as where
`getrusage()` is disabled, and a wait counts. Raise `milliseconds` and `drawMilliseconds` there if the server is often
overloaded. A thread-safe PHP that runs one thread by process takes `new SystemTimer(threads: false)`.

The time limits are checked
before each template is rendered — each cell of a map, each field, each value of a state —, at each pick and at each
step inside a template: a loop stops at the turn that crosses a limit ([The budget of a
result](templates.md#the-budget-of-a-result)). The time of the draw bounds a draw of many results, or a unique draw that
keeps finding the same one: twenty maps asked of a unique draw stop after a second rather than run for ten.
