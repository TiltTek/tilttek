<?php

declare(strict_types=1);

/*
 * Extracts the tables of Dungeon World from the XML files of the authors' repository.
 *
 *     php data/tools/extract-dungeon-world.php <directory> <extract.json>
 *
 * <directory> is the root of https://github.com/Sagelt/Dungeon-World at the commit `build.php` pins. The files are
 * untrusted data: they are read without entity substitution nor network access. The names, the figures and the tags are
 * taken, never the prose; the script stops when a table does not hold the number of records it expects, so that a
 * changed source fails loudly instead of giving a partial extract.
 */

const STYLE = 'http://ns.adobe.com/AdobeInDesign/4.0/';
const CLASSES = ['Bard', 'Cleric', 'Druid', 'Fighter', 'Paladin', 'Ranger', 'Thief', 'Wizard'];
const ITEMS = [
    'Weapons' => 'weapons',
    'Armor' => 'armor',
    'Dungeon Gear' => 'gear',
    'Poisons' => 'poisons',
    'Services' => 'services',
    'Meals' => 'meals',
    'Transport' => 'transport',
    'Land and Buildings' => 'buildings',
    'Bribes' => 'bribes',
    'Gifts and Finery' => 'finery',
    'Hoards' => 'hoards',
];
const COUNTS = [
    'attributes' => 6, 'classes' => 8, 'basic-moves' => 8, 'special-moves' => 13, 'class-moves' => 192,
    'cleric-spells' => 33, 'wizard-spells' => 30, 'weapons' => 16, 'armor' => 4, 'gear' => 12, 'poisons' => 4,
    'services' => 15, 'meals' => 3, 'transport' => 11, 'buildings' => 8, 'bribes' => 5, 'finery' => 7, 'hoards' => 5,
    'magic-items' => 39, 'monsters' => 154,
];

/** @var list<string> $argv */
$argv = $_SERVER['argv'] ?? [];

if (3 !== count($argv)) {
    fail('Usage: php data/tools/extract-dungeon-world.php <directory> <extract.json>');
}

[, $root, $target] = $argv;
$tables = ['attributes' => []];

foreach (['Strength' => 'STR', 'Dexterity' => 'DEX', 'Constitution' => 'CON', 'Intelligence' => 'INT', 'Wisdom' => 'WIS', 'Charisma' => 'CHA'] as $name => $abbreviation) {
    $tables['attributes'][] = ['key' => strtolower($name), 'name' => $name, 'abbreviation' => $abbreviation];
}

foreach (CLASSES as $class) {
    $page = page($root, $class);
    $text = clean($page->textContent);

    if (1 !== preg_match('/maximum HP is (\d+)\+Constitution\. Your base damage is (d\d+)\./', $text, $match)) {
        fail(sprintf('The hit points and damage of "%s" are not found.', $class));
    }

    $tables['classes'][] = record($class, sprintf('Maximum HP %s+Constitution, base damage %s.', $match[1], $match[2]));
    $tables['class-moves'] = [...$tables['class-moves'] ?? [], ...classMoves($page, $class)];
}

$section = null;

foreach (elements(page($root, 'Moves')) as $element) {
    if ('h1' === $element->localName) {
        $section = 'Basic Moves' === clean($element->textContent) ? 'basic-moves' : 'special-moves';
    } elseif ('BasicMoveName' === style($element) && null !== $section) {
        $tables[$section][] = record(clean($element->textContent));
    }
}

foreach (['Cleric', 'Wizard'] as $class) {
    $tables[strtolower($class).'-spells'] = spells(page($root, $class.'_Spells'));
}

$section = null;

foreach (elements(page($root, 'Equipment')) as $element) {
    if ('h2' === $element->localName) {
        $section = ITEMS[clean($element->textContent)] ?? null;
    } elseif ('MagicItem' === style($element)) {
        $tables['magic-items'][] = tagged($element);
    } elseif ('Item' === style($element)) {
        $tables[$section ?? fail('An item has no section.')][] = tagged($element);
    }
}

foreach (glob($root.'/text/monster_settings/*.xml') ?: [] as $file) {
    $tables['monsters'] = [...$tables['monsters'] ?? [], ...monsters(page($root, 'monster_settings/'.basename($file, '.xml')))];
}

$ordered = [];

foreach (COUNTS as $table => $count) {
    $records = $tables[$table] ?? [];

    if ($count !== count($records)) {
        fail(sprintf('The table "%s" holds %d records, not %d.', $table, count($records), $count));
    }

    if (count($records) !== count(array_unique(array_column($records, 'key')))) {
        fail(sprintf('The table "%s" holds a key twice.', $table));
    }

    $ordered[$table] = $records;
}

$licence = clean((string) file_get_contents($root.'/LICENSE'));
$extract = ['attribution' => 'This work is based on Dungeon World (https://github.com/Sagelt/Dungeon-World), by Sage LaTorra and Adam Koebel. '.$licence, 'tables' => $ordered];
file_put_contents($target, json_encode($extract, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n");

function fail(string $message): never
{
    fwrite(\STDERR, $message."\n");

    exit(1);
}

function page(string $root, string $name): DOMDocument
{
    $page = new DOMDocument();

    if (!@$page->load($root.'/text/'.$name.'.xml', \LIBXML_NONET)) {
        fail(sprintf('The file "%s" is not read.', $name));
    }

    return $page;
}

/**
 * @return iterable<DOMElement>
 */
function elements(DOMDocument $page): iterable
{
    foreach ($page->getElementsByTagName('*') as $element) {
        yield $element;
    }
}

function style(DOMElement $element): string
{
    return $element->getAttributeNS(STYLE, 'pstyle');
}

function clean(string $text): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

function slug(string $name): string
{
    $name = strtr(mb_strtolower($name), ['’' => '', "'" => '', 'é' => 'e', 'û' => 'u']);

    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $name), '-');
}

/**
 * @return array{key: string, name: string, description?: string}
 */
function record(string $name, ?string $description = null, string $prefix = ''): array
{
    $record = ['key' => $prefix.slug($name), 'name' => $name];

    return null === $description || '' === $description ? $record : [...$record, 'description' => $description];
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function classMoves(DOMDocument $page, string $class): array
{
    $moves = [];
    $step = null;

    foreach (elements($page) as $element) {
        $text = clean($element->textContent);

        if ('h2' === $element->localName) {
            $step = match ($text) {
                'Starting Moves' => 'starting move',
                'Advanced Moves' => 'levels 2–5',
                default => null,
            };
        } elseif ('p' === $element->localName && 1 === preg_match('/^When you gain a level from 6/', $text)) {
            $step = 'levels 6–10';
        } elseif (null !== $step && 'h3' === $element->localName && ('starting move' !== $step || 'BasicMoveName' === style($element))) {
            $moves[] = record($text, sprintf('%s, %s.', $class, $step), slug($class).'-');
        }
    }

    return $moves;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function spells(DOMDocument $page): array
{
    $spells = [];

    foreach (elements($page) as $element) {
        if ('SpellName' !== style($element)) {
            continue;
        }

        $parts = explode("\t", $element->textContent, 2);

        if (!isset($parts[1])) {
            fail('A spell has no level.');
        }

        [$name, $level] = $parts;
        $spells[] = record(clean($name), preg_replace('/(?<=\d|Cantrip|Rote) (?=\p{Lu})/u', ', ', clean($level)).'.');
    }

    return $spells;
}

/**
 * @return array{key: string, name: string, description?: string}
 */
function tagged(DOMElement $element): array
{
    $parts = explode("\t", $element->textContent, 2);

    return record(clean($parts[0]), ucfirst(clean($parts[1] ?? '')));
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function monsters(DOMDocument $page): array
{
    $monsters = [];
    $name = null;
    $lines = [];

    foreach ([...elements($page), null] as $element) {
        $style = null === $element ? 'MonsterName' : style($element);

        if ('MonsterName' === $style) {
            if (null !== $name) {
                $monsters[] = record($name, implode('. ', array_filter($lines)).'.');
            }

            [$name, $tags] = explode("\t", $element->textContent ?? '', 2) + [1 => ''];
            $name = clean($name);
            $lines = [clean($tags)];
        } elseif ('MonsterStats' === $style && null !== $element) {
            $lines[] = clean(str_replace("\t", ', ', trim($element->textContent)));
        }
    }

    return $monsters;
}
