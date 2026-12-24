<?php

declare(strict_types=1);

/*
 * Extracts the tables an import profile of tilttek/rpg-systems reads from the files a publisher distributes, and the
 * attribution statement each source asks for, copied from the file itself.
 *
 *     php data/tools/extract.php <source> <upstream file> <extract.json>
 *
 * <source> is srd-5.1, srd-5.2 or fate-core. The upstream file is the publisher's PDF for the SRDs, and the archive of
 * the Fate SRDs under CC BY for fate-core. The files are untrusted data: the PDFs are read by pdftotext, run without a
 * shell and with a bounded output, and the HTML of the Fate archive by the HTML parser of PHP; nothing in them is
 * executed or followed. Every record is looked up by a name the script expects, and the script stops when a name is
 * missing, found twice or gives an empty text, so that a changed upstream file fails loudly instead of giving a partial
 * extract.
 *
 * The extract is written as JSON: `{"attribution": "…", "tables": {"skills": [{…}], …}}`. `build.php` imports it.
 */

use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

/** The largest upstream file the script reads, in bytes. */
define('UPSTREAM_BYTES', 50_000_000);

/** The largest text pdftotext may give, in bytes. */
define('TEXT_BYTES', 64_000_000);

/** The most pages and lines one text of pdftotext may hold; the SRD 5.1, the longest, has about 400 pages. */
define('PAGES', 2_000);
define('LINES', 1_000_000);

/** The most tags an HTML file of the Fate archive may hold: the parser takes far more memory than the file. */
define('HTML_TAGS', 500_000);

/** The longest pdftotext may run, in seconds. */
define('SECONDS', 120);

/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];
main($arguments);

/**
 * @param list<string> $argv
 */
function main(array $argv): void
{
    if (4 !== count($argv)) {
        fail('Usage: php data/tools/extract.php <srd-5.1|srd-5.2|fate-core> <upstream file> <extract.json>');
    }

    [, $source, $upstream, $output] = $argv;

    if (!is_file($upstream) || filesize($upstream) > UPSTREAM_BYTES) {
        fail(sprintf('"%s" is not a file of at most %d bytes.', $upstream, UPSTREAM_BYTES));
    }

    $extract = match ($source) {
        'srd-5.1' => srd51($upstream),
        'srd-5.2' => srd52($upstream),
        'fate-core' => fateCore($upstream),
        default => fail(sprintf('Unknown source "%s".', $source)),
    };

    $json = json_encode($extract, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n";

    if (false === file_put_contents($output, $json)) {
        fail(sprintf('"%s" cannot be written.', $output));
    }

    foreach ($extract['tables'] as $table => $rows) {
        fwrite(\STDOUT, sprintf("%-14s %3d records\n", $table, count($rows)));
    }
}

function fail(string $message): never
{
    fwrite(\STDERR, $message."\n");

    exit(1);
}

// The System Reference Document 5.1 -----------------------------------------------------------------------------------

/**
 * @return array{attribution: string, tables: array<string, list<array<string, mixed>>>}
 */
function srd51(string $pdf): array
{
    $lines = columns($pdf, 612, 792, 'System Reference Document 5.1');
    $abilities = ['str' => ['STR', 'Strength'], 'dex' => ['DEX', 'Dexterity'], 'con' => ['CON', 'Constitution'], 'int' => ['INT', 'Intelligence'], 'wis' => ['WIS', 'Wisdom'], 'cha' => ['CHA', 'Charisma']];
    $skills = ['Acrobatics', 'Animal Handling', 'Arcana', 'Athletics', 'Deception', 'History', 'Insight', 'Intimidation', 'Investigation', 'Medicine', 'Nature', 'Perception', 'Performance', 'Persuasion', 'Religion', 'Sleight of Hand', 'Stealth', 'Survival'];
    $conditions = ['Blinded', 'Charmed', 'Deafened', 'Exhaustion', 'Frightened', 'Grappled', 'Incapacitated', 'Invisible', 'Paralyzed', 'Petrified', 'Poisoned', 'Prone', 'Restrained', 'Stunned', 'Unconscious'];
    $damageTypes = ['Acid', 'Bludgeoning', 'Cold', 'Fire', 'Force', 'Lightning', 'Necrotic', 'Piercing', 'Poison', 'Psychic', 'Radiant', 'Slashing', 'Thunder'];
    $schools = ['Abjuration', 'Conjuration', 'Divination', 'Enchantment', 'Evocation', 'Illusion', 'Necromancy', 'Transmutation'];

    // An ability's description is the paragraph under its heading, in "Using Ability Scores": the heading, then a line
    // that starts with the ability's name ("Strength measures…", "Wisdom reflects…").
    $tables = ['ability-scores' => []];

    foreach ($abilities as $index => [$abbreviation, $name]) {
        $at = only($lines, static fn (int $i): bool => $name === $lines[$i] && str_starts_with($lines[$i + 1] ?? '', $name.' '), $name);
        $tables['ability-scores'][] = ['index' => $index, 'name' => $abbreviation, 'full_name' => $name, 'desc' => paragraphs(entry($lines, $at + 1))];
    }

    // A skill is a run-in heading in its ability's checks: " Athletics. Your Strength (Athletics) check covers…", up to
    // the next run-in heading — another skill, or "Other Strength Checks." — or the end of the block.
    $runIn = '/^ ?(?:'.implode('|', array_map(preg_quote(...), $skills)).'|Other \w+ Checks)\. /u';
    $from = only($lines, static fn (int $i): bool => 'Strength' === $lines[$i] && str_starts_with($lines[$i + 1] ?? '', 'Strength measures'), 'Strength');
    $to = only($lines, static fn (int $i): bool => str_starts_with(ltrim($lines[$i]), 'Other Charisma Checks. '), 'Other Charisma Checks');
    $tables['skills'] = rows($skills, static function (string $name) use ($lines, $runIn, $from, $to): array {
        $at = only($lines, static fn (int $i): bool => $i > $from && $i < $to && str_starts_with(ltrim($lines[$i]), $name.'. '), $name);

        return ['desc' => paragraphs(runIn($lines, $at, $name, $runIn))];
    });

    // The conditions are the entries of "Appendix PH-A: Conditions", each from its heading to the next heading.
    $from = only($lines, static fn (int $i): bool => 'Appendix PH-A:' === $lines[$i], 'Appendix PH-A');
    $to = only($lines, static fn (int $i): bool => 'Appendix PH-B:' === $lines[$i], 'Appendix PH-B');
    $headings = [];

    foreach ($conditions as $name) {
        $headings[$name] = only($lines, static fn (int $i): bool => $i > $from && $i < $to && $name === $lines[$i], $name);
    }

    $tables['conditions'] = rows($conditions, static function (string $name) use ($lines, $headings, $to): array {
        $at = $headings[$name];
        $next = min([$to, ...array_filter($headings, static fn (int $heading): bool => $heading > $at)]);
        $body = array_slice($lines, $at + 1, $next - $at - 1);

        return ['desc' => 'Exhaustion' === $name ? exhaustion51($body) : paragraphs($body)];
    });

    // The damage types are run-in entries of "Damage Types", in the chapter on combat.
    $from = only($lines, static fn (int $i): bool => 'Damage Types' === $lines[$i] && str_starts_with($lines[$i + 1] ?? '', 'Different attacks'), 'Damage Types');
    $runIn = '/^ ?(?:'.implode('|', $damageTypes).')\. /u';
    $tables['damage-types'] = rows($damageTypes, static function (string $name) use ($lines, $from, $runIn): array {
        $at = only($lines, static fn (int $i): bool => $i > $from && $i < $from + 80 && str_starts_with(ltrim($lines[$i]), $name.'. '), $name);

        return ['desc' => paragraphs(runIn($lines, $at, $name, $runIn))];
    });

    // A school of magic is a paragraph of "The Schools of Magic" that starts with its name: "Abjuration spells are…".
    $from = only($lines, static fn (int $i): bool => 'The Schools of Magic' === $lines[$i], 'The Schools of Magic');
    $to = only($lines, static fn (int $i): bool => $i > $from && 'Combining Magical Effects' === $lines[$i], 'Combining Magical Effects');
    $starts = [];

    foreach ($schools as $name) {
        $starts[$name] = only($lines, static fn (int $i): bool => $i > $from && $i < $to && str_starts_with($lines[$i], $name.' spells '), $name);
    }

    $tables['magic-schools'] = rows($schools, static function (string $name) use ($lines, $starts, $to): array {
        $at = $starts[$name];
        $next = min([$to, ...array_filter($starts, static fn (int $start): bool => $start > $at)]);

        return ['desc' => paragraphs(array_slice($lines, $at, $next - $at))];
    });

    return ['attribution' => attribution(lines(pdftotext($pdf, ['-f', '1', '-l', '1'])), 'This work includes material taken from the System Reference Document 5.1', 'legalcode.'), 'tables' => $tables];
}

/**
 * The table of the levels of exhaustion, which the PDF gives as two columns of cells, written as one line per level:
 * "Level 1: Disadvantage on ability checks". The paragraphs before and after the table are kept as they are.
 *
 * @param list<string> $body
 *
 * @return list<string>
 */
function exhaustion51(array $body): array
{
    $level = array_search('Level', $body, true);
    $after = array_find_key($body, static fn (string $line): bool => str_starts_with($line, 'If an already exhausted'));

    if (!is_int($level) || !is_int($after)) {
        fail('The table of the levels of exhaustion is not where it is expected.');
    }

    $cells = array_values(array_filter(array_slice($body, $level + 1, $after - $level - 1), static fn (string $line): bool => '' !== $line && 'Effect' !== $line));
    $numbers = array_values(array_filter($cells, static fn (string $cell): bool => 1 === preg_match('/^[1-6]$/D', $cell)));
    $effects = array_values(array_filter($cells, static fn (string $cell): bool => 1 !== preg_match('/^[1-6]$/D', $cell)));

    if (['1', '2', '3', '4', '5', '6'] !== $numbers || 6 !== count($effects)) {
        fail('The table of the levels of exhaustion does not have six levels.');
    }

    return [
        ...paragraphs(array_slice($body, 0, $level)),
        ...array_map(static fn (string $number, string $effect): string => sprintf('Level %s: %s', $number, $effect), $numbers, $effects),
        ...paragraphs(array_slice($body, $after)),
    ];
}

// The System Reference Document 5.2.1 ---------------------------------------------------------------------------------

/**
 * @return array{attribution: string, tables: array<string, list<array<string, mixed>>>}
 */
function srd52(string $pdf): array
{
    $lines = columns($pdf, 594, 783, 'System Reference Document 5.2.1');
    $abilities = ['str' => ['STR', 'Strength'], 'dex' => ['DEX', 'Dexterity'], 'con' => ['CON', 'Constitution'], 'int' => ['INT', 'Intelligence'], 'wis' => ['WIS', 'Wisdom'], 'cha' => ['CHA', 'Charisma']];
    $skills = ['Acrobatics', 'Animal Handling', 'Arcana', 'Athletics', 'Deception', 'History', 'Insight', 'Intimidation', 'Investigation', 'Medicine', 'Nature', 'Perception', 'Performance', 'Persuasion', 'Religion', 'Sleight of Hand', 'Stealth', 'Survival'];
    $conditions = ['Blinded', 'Charmed', 'Deafened', 'Exhaustion', 'Frightened', 'Grappled', 'Incapacitated', 'Invisible', 'Paralyzed', 'Petrified', 'Poisoned', 'Prone', 'Restrained', 'Stunned', 'Unconscious'];
    $damageTypes = ['Acid', 'Bludgeoning', 'Cold', 'Fire', 'Force', 'Lightning', 'Necrotic', 'Piercing', 'Poison', 'Psychic', 'Radiant', 'Slashing', 'Thunder'];
    $schools = ['Abjuration', 'Conjuration', 'Divination', 'Enchantment', 'Evocation', 'Illusion', 'Necromancy', 'Transmutation'];

    // The Ability Descriptions table of "The Six Abilities": an ability and what it measures.
    $from = only($lines, static fn (int $i): bool => 'Ability Descriptions' === $lines[$i], 'Ability Descriptions');
    $measures = cells($lines, $from, array_column($abilities, 1));
    $tables = ['ability-scores' => []];

    foreach ($abilities as $index => [$abbreviation, $name]) {
        $tables['ability-scores'][] = ['index' => $index, 'name' => $abbreviation, 'full_name' => $name, 'desc' => $measures[$name]];
    }

    // The Skills table spans the page: it is read from the page's layout, one row per skill — the skill, its ability
    // and its example uses.
    $layout = lines(pdftotext($pdf, ['-layout']), collapse: false);
    $header = only($layout, static fn (int $i): bool => 1 === preg_match('/^\s*Skill\s{2,}Ability\s{2,}Example Uses$/Du', $layout[$i]), 'the Skills table');
    $tables['skills'] = rows($skills, static function (string $name) use ($layout, $header): array {
        $at = only($layout, static fn (int $i): bool => $i > $header && $i < $header + 20 && 1 === preg_match('/^\s*'.preg_quote($name, '/').'\s{2,}(?:Strength|Dexterity|Intelligence|Wisdom|Charisma)\s{2,}\S/u', $layout[$i]), $name);

        return ['desc' => (string) preg_replace('/^\s*'.preg_quote($name, '/').'\s{2,}\w+\s{2,}/u', '', $layout[$at])];
    });

    // The conditions are entries of the "Rules Glossary": "Blinded [Condition]", then their text.
    $tables['conditions'] = rows($conditions, static function (string $name) use ($lines): array {
        $at = only($lines, static fn (int $i): bool => $name.' [Condition]' === $lines[$i], $name);

        // Each effect of a condition is a run-in heading of a few words: "Can’t See. You can’t see…".
        return ['desc' => paragraphs(entry($lines, $at + 1), '/^[A-Z0-9][\w’\']*(?: [\w’\']+){0,5}\. \p{Lu}/u')];
    });

    // The Damage Types table of the glossary: a type and examples of it.
    $from = only($lines, static fn (int $i): bool => 'Damage Types' === $lines[$i] && in_array('Type', array_slice($lines, $i + 1, 6), true), 'the Damage Types table');
    $examples = cells($lines, $from, $damageTypes);
    $tables['damage-types'] = rows($damageTypes, static fn (string $name): array => ['desc' => $examples[$name]]);

    // The Schools of Magic table of "Spells": a school and its typical effects.
    $from = only($lines, static fn (int $i): bool => 'Schools of Magic' === $lines[$i] && 'School' === ($lines[$i + 1] ?? ''), 'the Schools of Magic table');
    $effects = cells($lines, $from, $schools);
    $tables['magic-schools'] = rows($schools, static fn (string $name): array => ['desc' => $effects[$name]]);

    return ['attribution' => attribution(lines(pdftotext($pdf, ['-f', '1', '-l', '1'])), 'This work includes material from the System Reference Document 5.2.1', 'legalcode.'), 'tables' => $tables];
}

/**
 * The text of a glossary entry: its lines up to a blank line. A blank line followed by a line that starts in lowercase
 * is a break of column or page inside a sentence, not the end of the entry.
 *
 * @param list<string> $lines
 *
 * @return list<string>
 */
function entry(array $lines, int $from): array
{
    $body = [];

    for ($i = $from; $i < count($lines); ++$i) {
        if ('' !== $lines[$i]) {
            $body[] = $lines[$i];

            continue;
        }

        if ([] === $body) {
            continue;
        }

        $next = nextLine($lines, $i);

        if (null === $next || 1 !== preg_match('/^\p{Ll}/u', $next)) {
            break;
        }
    }

    return $body;
}

/**
 * The cells of a two-column table, as pdftotext gives them in reading order: a name on its line, then its value up to
 * the next blank line — or the rest of the name's line when the value sits on it ("Transmutation Transforms…").
 *
 * @param list<string> $lines
 * @param list<string> $names the names of the first column, in their order
 *
 * @return array<string, string>
 */
function cells(array $lines, int $from, array $names): array
{
    $cells = [];
    $i = $from;

    foreach ($names as $name) {
        for (++$i; $i < count($lines) && $i < $from + 200 && $name !== $lines[$i] && !str_starts_with($lines[$i], $name.' '); ++$i) {
        }

        if ($i >= count($lines) || $i >= $from + 200) {
            fail(sprintf('The row "%s" is missing from its table.', $name));
        }

        if ($name !== $lines[$i]) {
            $cells[$name] = substr($lines[$i], strlen($name) + 1);

            continue;
        }

        $value = [];

        for (++$i; $i < count($lines) && ([] === $value || '' !== $lines[$i]); ++$i) {
            if ('' !== $lines[$i]) {
                $value[] = $lines[$i];
            }
        }

        $cells[$name] = join_lines($value);
    }

    return $cells;
}

// Fate Core and Fate Accelerated --------------------------------------------------------------------------------------

/**
 * @return array{attribution: string, tables: array<string, list<array<string, mixed>>>}
 */
function fateCore(string $archive): array
{
    // One document at a time: the first is freed when its records are read.
    [$skills, $ladder, $attribution] = fateCoreRecords(html(unzipped($archive, 'CC-BY SRDs/Fate-Core-SRD-CC.html')));

    return [
        'attribution' => $attribution,
        'tables' => ['skills' => $skills, 'approaches' => fateApproaches(html(unzipped($archive, 'CC-BY SRDs/Fate-Accelerated-SRD-CC.html'))), 'ladder' => $ladder],
    ];
}

/**
 * The skills, the ladder and the attribution statement of Fate Core.
 *
 * @return array{list<array<string, mixed>>, list<array<string, string>>, string}
 */
function fateCoreRecords(Dom\HTMLDocument $core): array
{
    $skills = ['Athletics', 'Burglary', 'Contacts', 'Crafts', 'Deceive', 'Drive', 'Empathy', 'Fight', 'Investigate', 'Lore', 'Notice', 'Physique', 'Provoke', 'Rapport', 'Resources', 'Shoot', 'Stealth', 'Will'];

    // A skill is a heading of "The Skill List"; its description is the paragraphs under it, up to the first of the
    // actions it is rolled for ("Overcome:") or the next element that is not a paragraph.
    $h3 = byText($core, 'h3');
    $records = [];

    foreach ($skills as $name) {
        $headings = array_values(array_filter($h3, static fn (array $heading): bool => $name === $heading[1]));

        if (1 !== count($headings)) {
            fail(sprintf('The skill "%s" is found %d times.', $name, count($headings)));
        }

        $paragraphs = [];

        for ($node = $headings[0][0]->nextElementSibling; $node instanceof Dom\Element && 'P' === $node->tagName; $node = $node->nextElementSibling) {
            $paragraph = text($node);

            if (str_starts_with($paragraph, 'Overcome:')) {
                break;
            }

            if ('' !== $paragraph) {
                $paragraphs[] = $paragraph;
            }
        }

        $records[] = ['key' => strtolower($name), 'name' => $name, 'description' => nonEmpty($paragraphs, $name)];
    }

    // The ladder is the table under "The Ladder": a rating, then its adjective.
    $heading = array_values(array_filter(byText($core, 'h2'), static fn (array $h2): bool => 'The Ladder' === $h2[1]));

    if (1 !== count($heading)) {
        fail('The heading of the ladder is not found once.');
    }

    $table = $heading[0][0]->nextElementSibling;

    while ($table instanceof Dom\Element && 'TABLE' !== $table->tagName) {
        $table = $table->nextElementSibling;
    }

    if (!$table instanceof Dom\Element) {
        fail('The table of the ladder is missing.');
    }

    $ladder = [];

    foreach ($table->querySelectorAll('tr') as $row) {
        $cells = array_map(text(...), iterator_to_array($row->querySelectorAll('td')));

        if (2 !== count($cells) || 1 !== preg_match('/^[+-]?\d$/D', $cells[0]) || 1 !== preg_match('/^\p{L}+$/Du', $cells[1])) {
            fail('A row of the ladder is not a rating and an adjective.');
        }

        $ladder[] = ['key' => strtolower($cells[1]), 'name' => $cells[1], 'description' => $cells[0]];
    }

    if (11 !== count($ladder)) {
        fail(sprintf('The ladder has %d steps, not 11.', count($ladder)));
    }

    $statements = array_values(array_filter(byText($core, 'p'), static fn (array $p): bool => str_starts_with($p[1], 'This work is based on Fate Core System')));

    if (1 !== count($statements)) {
        fail('The attribution statement of Fate Core is not found once.');
    }

    return [$records, $ladder, $statements[0][1]];
}

/**
 * An approach is an item of "How to Do Stuff" in Fate Accelerated: "Careful: A Careful action is…".
 *
 * @return list<array<string, string>>
 */
function fateApproaches(Dom\HTMLDocument $accelerated): array
{
    $li = byText($accelerated, 'li');
    $records = [];

    foreach (['Careful', 'Clever', 'Flashy', 'Forceful', 'Quick', 'Sneaky'] as $name) {
        $items = array_values(array_filter($li, static fn (array $item): bool => str_starts_with($item[1], $name.': ')));

        if (1 !== count($items)) {
            fail(sprintf('The approach "%s" is found %d times.', $name, count($items)));
        }

        $records[] = ['key' => strtolower($name), 'name' => $name, 'description' => substr($items[0][1], strlen($name) + 2)];
    }

    return $records;
}

/**
 * The elements a selector finds, each with its text, read once.
 *
 * @return list<array{Dom\Element, string}>
 */
function byText(Dom\HTMLDocument $document, string $selector): array
{
    $elements = [];

    foreach ($document->querySelectorAll($selector) as $element) {
        $elements[] = [$element, text($element)];
    }

    return $elements;
}

/**
 * One file of a zip archive, read without extracting the archive to disk.
 */
function unzipped(string $archive, string $name): string
{
    $zip = new ZipArchive();

    if (true !== $zip->open($archive, ZipArchive::RDONLY)) {
        fail(sprintf('"%s" is not a zip archive.', $archive));
    }

    $stat = $zip->statName($name);

    if (false === $stat || $stat['size'] > UPSTREAM_BYTES) {
        fail(sprintf('"%s" is missing from the archive or too large.', $name));
    }

    $contents = $zip->getFromName($name);
    $zip->close();

    return false === $contents ? fail(sprintf('"%s" cannot be read.', $name)) : $contents;
}

function html(string $source): Dom\HTMLDocument
{
    if (substr_count($source, '<') > HTML_TAGS) {
        fail(sprintf('An HTML file of the archive has more than %d tags.', HTML_TAGS));
    }

    return Dom\HTMLDocument::createFromString($source, \LIBXML_NOERROR, 'UTF-8');
}

/**
 * The text of an element, its whitespace collapsed and the object replacement characters of the export removed.
 */
function text(Dom\Element $element): string
{
    return trim((string) preg_replace('/\s+/u', ' ', str_replace(["\u{FFFC}", "\u{00A0}"], ['', ' '], $element->textContent ?? '')));
}

// Reading the PDFs ----------------------------------------------------------------------------------------------------

/**
 * The text of a two-column PDF in reading order: each page's left column, then its right column, the running footer
 * of every page — its title and its page number — left out.
 *
 * @return list<string>
 */
function columns(string $pdf, int $width, int $height, string $footer): array
{
    $half = intdiv($width, 2);
    $left = explode("\f", pdftotext($pdf, ['-x', '0', '-y', '0', '-W', (string) $half, '-H', (string) $height]));
    $right = explode("\f", pdftotext($pdf, ['-x', (string) $half, '-y', '0', '-W', (string) ($width - $half), '-H', (string) $height]));
    $lines = [];

    foreach ($left as $page => $column) {
        foreach ([$column, $right[$page] ?? ''] as $text) {
            array_push($lines, ...withoutFooter(lines($text), $footer));
            $lines[] = '';
        }
    }

    return $lines;
}

/**
 * @param list<string> $lines
 *
 * @return list<string>
 */
function withoutFooter(array $lines, string $footer): array
{
    foreach (array_keys($lines, $footer, true) as $at) {
        unset($lines[$at]);

        // The page number sits next to the title, a blank line or two before or after it.
        foreach ([$at - 1, $at + 1, $at - 2, $at + 2, $at - 3, $at + 3] as $near) {
            if (1 === preg_match('/^\d{1,3}$/D', $lines[$near] ?? '')) {
                unset($lines[$near]);

                break;
            }
        }
    }

    return array_values($lines);
}

/**
 * @param list<string> $arguments
 */
function pdftotext(string $pdf, array $arguments): string
{
    // The command is a list of arguments: no shell reads the path of the file.
    $process = new Process(['pdftotext', '-enc', 'UTF-8', ...$arguments, $pdf, '-'], timeout: SECONDS);
    $process->start();
    $text = '';
    $errors = '';
    $read = 0;

    // The iterator forgets what it gave: the text is held once.
    foreach ($process as $type => $bytes) {
        $read += strlen($bytes);

        if ($read > TEXT_BYTES) {
            $process->stop(0);
            fail(sprintf('pdftotext failed: it gives more than %d bytes.', TEXT_BYTES));
        }

        if (Process::ERR === $type) {
            $errors = substr($errors.$bytes, 0, 10_000);
        } else {
            $text .= $bytes;
        }
    }

    if (!$process->isSuccessful()) {
        fail('pdftotext failed: '.$errors);
    }

    if (substr_count($text, "\f") > PAGES || substr_count($text, "\n") > LINES) {
        fail(sprintf('pdftotext failed: it gives more than %d pages or %d lines.', PAGES, LINES));
    }

    return $text;
}

/**
 * The lines of a text, normalised: the runs of spaces, tabs, carriage returns and no-break spaces the PDFs put between
 * words made one space, the soft hyphens dropped, and the runs of hyphen characters the 5.1 PDF writes for one hyphen
 * ("long--term", "hand--‑to--‑hand") made one hyphen. A leading space, which marks an indented paragraph, is kept.
 * Without `$collapse`, the runs of spaces are kept, for a text laid out in columns.
 *
 * @return list<string>
 */
function lines(string $text, bool $collapse = true): array
{
    $text = $collapse ? (string) preg_replace('/[\t\r \x{00A0}]+/u', ' ', $text) : str_replace(["\t", "\r", "\u{00A0}"], ' ', $text);
    $text = (string) preg_replace('/[-\x{2010}\x{2011}][-\x{00AD}\x{2010}\x{2011}]*|\x{00AD}/u', '-', $text);

    return array_map(rtrim(...), explode("\n", $text));
}

// Paragraphs and records ----------------------------------------------------------------------------------------------

/**
 * A run-in entry: its first line without its heading ("Athletics. "), and the lines after it up to the next run-in
 * heading, or up to a blank line followed by a line that is not a continuation.
 *
 * @param list<string> $lines
 *
 * @return list<string>
 */
function runIn(array $lines, int $at, string $name, string $headings): array
{
    $body = [substr(ltrim($lines[$at]), strlen($name) + 2)];

    for ($i = $at + 1; $i < count($lines); ++$i) {
        if (1 === preg_match($headings, $lines[$i])) {
            break;
        }

        if ('' === $lines[$i]) {
            $next = nextLine($lines, $i);

            if (null === $next || 1 !== preg_match('/^(?:\p{Ll}|•)/u', $next)) {
                break;
            }

            continue;
        }

        $body[] = $lines[$i];
    }

    return $body;
}

/**
 * The paragraphs of a block of lines: a paragraph starts at a bullet, at an indented line, at a line that matches the
 * run-in headings of the block, or after a blank line followed by a line that starts in uppercase; its lines are joined
 * into one text.
 *
 * @param list<string> $lines
 *
 * @return list<string>
 */
function paragraphs(array $lines, ?string $runIn = null): array
{
    $paragraphs = [];
    $current = [];
    $blank = false;

    foreach ($lines as $line) {
        if ('' === $line) {
            $blank = [] !== $current;

            continue;
        }

        $starts = str_starts_with($line, '•') || str_starts_with($line, ' ') || (null !== $runIn && 1 === preg_match($runIn, $line)) || ($blank && 1 !== preg_match('/^\p{Ll}/u', $line));
        $blank = false;

        if ($starts && [] !== $current) {
            $paragraphs[] = join_lines($current);
            $current = [];
        }

        $current[] = trim($line);
    }

    if ([] !== $current) {
        $paragraphs[] = join_lines($current);
    }

    return nonEmpty($paragraphs, 'a block');
}

/**
 * Lines joined into one text: with a space, or with nothing after a hyphen or a dash that ends a line before a
 * lowercase word ("storm-" "tossed"), or after a slash that ends an address ("4.0/" "legalcode").
 *
 * @param list<string> $lines
 */
function join_lines(array $lines): string
{
    $text = '';

    foreach ($lines as $line) {
        $line = trim($line);

        if ('' === $text) {
            $text = $line;

            continue;
        }

        $glued = (1 === preg_match('/[-—]$/u', $text) && 1 === preg_match('/^\p{Ll}/u', $line)) || (str_ends_with($text, '/') && 1 === preg_match('/^[a-z]+\.?$/D', $line));
        $text .= ($glued ? '' : ' ').$line;
    }

    return $text;
}

/**
 * The attribution statement of a PDF, from its first words to the line that ends it, its lines joined.
 *
 * @param list<string> $lines
 */
function attribution(array $lines, string $first, string $end): string
{
    $from = only($lines, static fn (int $i): bool => str_starts_with($lines[$i], $first), 'the attribution statement');
    $statement = [];

    for ($i = $from; $i < $from + 8 && $i < count($lines); ++$i) {
        $statement[] = $lines[$i];

        if (str_ends_with($lines[$i], $end)) {
            return join_lines($statement);
        }
    }

    fail('The attribution statement does not end where it is expected.');
}

/**
 * The index of the one line that matches; the script stops when none or several do.
 *
 * @param list<string>        $lines
 * @param callable(int): bool $matches
 */
function only(array $lines, callable $matches, string $what): int
{
    $found = array_values(array_filter(array_keys($lines), $matches));

    if (1 !== count($found)) {
        fail(sprintf('"%s" is found %d times, not once.', $what, count($found)));
    }

    return $found[0];
}

/**
 * The next non-blank line after a line, looking at most twelve lines ahead: the blank lines a break of page leaves.
 *
 * @param list<string> $lines
 */
function nextLine(array $lines, int $from): ?string
{
    for ($i = $from + 1; $i < count($lines) && $i <= $from + 12; ++$i) {
        if ('' !== $lines[$i]) {
            return $lines[$i];
        }
    }

    return null;
}

/**
 * The rows of a table: for each name, its index, its name and the fields the callable reads.
 *
 * @param list<string>                                       $names
 * @param callable(string): array{desc: list<string>|string} $fields
 *
 * @return list<array<string, mixed>>
 */
function rows(array $names, callable $fields): array
{
    return array_map(static function (string $name) use ($fields): array {
        $row = $fields($name);

        if ([] === $row['desc'] || '' === $row['desc']) {
            fail(sprintf('"%s" has no text.', $name));
        }

        return ['index' => strtolower(str_replace(' ', '-', $name)), 'name' => $name, ...$row];
    }, $names);
}

/**
 * @param list<string> $paragraphs
 *
 * @return list<string>
 */
function nonEmpty(array $paragraphs, string $what): array
{
    if ([] === $paragraphs) {
        fail(sprintf('"%s" has no text.', $what));
    }

    return $paragraphs;
}
