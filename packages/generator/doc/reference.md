# Reference

## The generator

| Type | Role |
|---|---|
| `Generator` | The library in one object: checks a catalog when built, and draws from it. |
| `Draw` | A draw asked for: a count, uniqueness, a seed and the state the last draw left. |
| `DrawResult` | The results of a draw, the count asked for, whether it is short, the state a generator with a memory is left in, and the attributions the results used. |
| `Tables` | The random tables the library ships in `tables/`: their names, their languages, and the directory and files of each language. |
| `Limits` | The bounds of depth, picks, time, attempts, results, cells, steps, bytes and memory; of the files read, the templates compiled and the letters learnt. |
| `MapSchema` | The JSON form of a map, versioned, and its JSON Schema. |
| `Timer`, `SystemTimer` | The clock in milliseconds of the time limits: the processor time, or the monotonic clock where threads share the process. |

## Definitions (`Tilttek\Generator\Definition`)

| Type | Role |
|---|---|
| `Catalog` | The lists and the generators by name, given at once or read on demand. |
| `Contract\CatalogSource` | Where a catalog on demand reads its lists and generators one by one. |
| `EntryList` | A list: its name, its entries and its Markov chain, if it has one; whether an entry carries a tag. |
| `MarkovChain` | How a list invents words: its order, its shortest and longest word, and whether entries come out. |
| `Entry` | An entry: its text, weight, fields, tags and attribution; read like an array in a template. |
| `GeneratorDefinition` | A generator: its name, body, variables, language, state and attribution. |
| `Attribution` | Where a text comes from: its source, its licence and the attribution to show. |
| `StateValue` | One value of a state: its start template and its next template. |
| `Body` | What a generator returns; `TextBody`, `ObjectBody`, `GridBody` and `GraphBody`. |
| `Template` | A weighted template of a `TextBody`. |
| `Field` | What fills a field or a cell: `TemplateField` or `GenerateField`. |
| `MapLayout` | `square` or `hex`. |

## Loading (`Tilttek\Generator\Loading`)

| Type | Role |
|---|---|
| `Reader` | Decoded documents into a catalog, with the place of each error; or into one document by list and by generator; `isName()`. |
| `FileLoader` | YAML and JSON files and directories into documents and a catalog. |

## Imports (`Tilttek\Generator\Import`)

| Type | Role |
|---|---|
| `TraceryImporter` | A Tracery grammar into lists and generators. |
| `PerchanceImporter` | Tables in the subset of Perchance's syntax without JavaScript into lists and generators. |
| `Imported` | What an import made: its document, the generator to start from, and the document read into a catalog. |
| `Budget` | Internal: what an import may still read, keep or write. |
| `TemplateText` | Internal: plain text and strings written in Twig's syntax. |
| `Tracery\RuleParser`, `Tracery\FreeVariables`, `Tracery\Text`, `Tracery\Tag`, `Tracery\Action` | Internal: the rules of a grammar read, and the variables each generator receives. |
| `Perchance\TableParser`, `Perchance\Branch`, `Perchance\Choice`, `Perchance\Reference`, `Perchance\Range`, `Perchance\Dice`, `Perchance\Text` | Internal: the sections and entries of the tables read. |

## Grammar (`Tilttek\Generator\Grammar`)

| Type | Role |
|---|---|
| `Grammar` | The rules of a language behind the filters. |
| `French`, `English`, `Spanish`, `German`, `Italian`, `Portuguese` | The built-in grammars. |
| `Grammars` | The grammars by locale or language, the built-in ones and an application's. |
| `ArticleKind` | `definite`, `indefinite`, `partitive`, `demonstrative`. |
| `Gender` | `m`, `f`, `n`. |

## Engine (`Tilttek\Generator\Engine`)

| Type | Role |
|---|---|
| `Problem` | One thing wrong with a catalog, and its template. |
| `Producer` | Internal: compiles the templates, checks them, and renders the results. |
| `Run` | Internal: the randomness, picks, steps, memory, time and languages of one result. |
| `StepVisitor`, `StepNode` | Internal: the step compiled at each turn of a loop and after each assignment of a template. |
| `ReserveVisitor`, `ReserveNode` | Internal: the check of memory compiled before each copy an expression makes. |
| `PausedTimer` | Internal: the clock of the limits, still while a part of the catalog is read. |
| `ProcessorTime` | Internal: the processor time in what `getrusage()` gives. |
| `MemoryMeter` | Internal: the memory a result or a draw has taken. |
| `MarkovModel` | Internal: what a Markov list learnt from its entries, and the words it writes. |
| `SandboxPolicy` | Internal: what a template may use. |
| `SandboxedTwig` | Internal: the dedicated Twig environment of the templates and the `Twig\Sandbox\Sandbox` that renders them. |
| `ReferenceCollector` | Internal: the names and the sandbox features a template uses. |
| `GeneratorExtension` | Internal: the functions and filters of the templates, `replace` and `join` bounded, the steps and the checks of memory. |

## Exceptions (`Tilttek\Generator\Exception`)

`GeneratorException`, `InvalidDefinition`, `InvalidCatalog`, `UnknownGenerator`, `UnknownList`, `UnknownTag`,
`ExhaustedList`, `LimitExceeded`, `GenerationFailed`; see [Exceptions](exceptions.md).
