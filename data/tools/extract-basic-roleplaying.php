<?php

declare(strict_types=1);

/*
 * Extracts the tables of Basic Roleplaying from the text of its ORC Content Document.
 *
 *     php data/tools/extract-basic-roleplaying.php <text of the PDF> <extract.json>
 *
 * The text is the one `pdf-text.swift` writes, on macOS: another reader of PDF cuts the lines and the cells elsewhere.
 * It is untrusted data, read as text alone. The names and the figures are taken, never the prose; the script stops when
 * a table does not hold the number of records it expects, so that a changed source fails loudly instead of giving a
 * partial extract.
 */

const ATTRIBUTION = 'This product is based on the following Licensed Material: "Basic Roleplaying: Universal Game Engine," copyright © 2024 Chaosium Inc., by Jason Durall and Steve Perrin. Powered by BRP. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.chaosium.com/orclicense, www.azoralaw.com/orclicense, www.gencon.com/orclicense and others. All warranties are disclaimed as set forth therein.';
// Written for the package: the document describes each characteristic in a paragraph.
const CHARACTERISTICS = [
    'Strength' => 'Brawn and muscle power.',
    'Constitution' => 'Health and vitality.',
    'Size' => 'Height and mass.',
    'Intelligence' => 'Reasoning and memory.',
    'Power' => 'Willpower and spirit.',
    'Dexterity' => 'Agility and speed.',
    'Charisma' => 'Leadership and charm.',
];
const CATEGORIES = 'Combat|Communication|Manipulation|Mental|Perception|Physical';
// The names of the armor table in the order of speech; the table cuts the word Cuirbouilli short.
const ARMOR = [
    'Clothing, Heavy' => 'Heavy Clothing',
    'Leather, Soft' => 'Soft Leather',
    'Leather, Hard' => 'Hard Leather',
    'Leather, Cuirbouill' => 'Cuirbouilli Leather',
    'Padded/Quilted' => 'Padded or Quilted',
    'Padded/Quilted, Heavy' => 'Heavy Padded or Quilted',
    'Ring' => 'Ring',
    'Scale' => 'Scale',
    'Lamellar' => 'Lamellar',
    'Chain' => 'Chain',
    'Plate, Half' => 'Half Plate',
    'Plate, Full' => 'Full Plate',
    'Helmet, Light' => 'Light Helmet',
    'Helmet, Heavy' => 'Heavy Helmet',
];
const COUNTS = [
    'characteristics' => 7, 'characteristic-rolls' => 6, 'skill-categories' => 6, 'skills' => 57, 'professions' => 44,
    'magic-spells' => 30, 'mutations' => 30, 'psychic-abilities' => 21, 'sorcery-spells' => 45, 'superpowers' => 34,
    'weapons' => 12, 'armor' => 14,
];

/** @var list<string> $argv */
$argv = $_SERVER['argv'] ?? [];

if (3 !== count($argv)) {
    fail('Usage: php data/tools/extract-basic-roleplaying.php <text of the PDF> <extract.json>');
}

[, $source, $target] = $argv;
$text = is_file($source) ? (string) file_get_contents($source) : '';

if (!str_contains($text, 'Basic Roleplaying - Universal Game Engine - ORC Content Document')) {
    fail('The text is not that of the ORC Content Document.');
}

$text = (string) preg_replace('/^=== page \d+\nBasic Roleplaying ORC Content Document Chaosium, Inc\.\n\d+\n/m', '', $text);

$tables = [
    'characteristics' => characteristics($text),
    'characteristic-rolls' => array_map(static fn (array $match): array => record($match[1], $match[2].'×5.'), matches('/^(\w+) Roll \(([A-Z]{3})×5\)$/mu', $text)),
    'skill-categories' => names('/^• (\w+) skills /m', section($text, 'Skill Categories', 'New Skills')),
    'skills' => skills(section($text, 'Alphabetical Skill List', 'Augments and Complementary skills')),
    'professions' => professions($text),
    'magic-spells' => names('/^• ([^:]+?) \(\d\): /m', str_replace(' (type)', '', section($text, 'Magic Spell Summary', 'Blast'))),
    'mutations' => mutations($text),
    'psychic-abilities' => names('/^• ([^:]+): /m', section($text, 'Psychic Abilities Summary', 'Psychic Abilities')),
    'sorcery-spells' => sorcery(section($text, 'Sorcery Spell Summary', 'Spot Rules for Sorcery')),
    'superpowers' => names('/^([A-Z][A-Za-z\/ ]+): /m', section($text, 'Superpower Summary', 'Energy Types')),
    'weapons' => weapons(section($text, 'Primitive Melee Weapons', 'Primitive Missile Weapons')),
    'armor' => armor(section($text, 'Ancient and Medieval Armor', 'Modern Armor')),
];

foreach (COUNTS as $table => $count) {
    if ($count !== count($tables[$table])) {
        fail(sprintf('The table "%s" holds %d records, not %d.', $table, count($tables[$table]), $count));
    }
}

if (false === file_put_contents($target, json_encode(['attribution' => ATTRIBUTION, 'tables' => $tables], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n")) {
    fail(sprintf('"%s" cannot be written.', $target));
}

function fail(string $message): never
{
    fwrite(\STDERR, $message."\n");

    exit(1);
}

/**
 * The lines between two headings, each alone on its line.
 */
function section(string $text, string $start, string $end): string
{
    if (1 !== preg_match('/^'.preg_quote($start, '/').'\n(.*?)^'.preg_quote($end, '/').'$/msu', $text, $match)) {
        fail(sprintf('The section "%s" is not found.', $start));
    }

    return $match[1];
}

/**
 * @return list<array<int|string, string>>
 */
function matches(string $pattern, string $text): array
{
    if (false === preg_match_all($pattern, $text, $matches, \PREG_SET_ORDER)) {
        fail(sprintf('The pattern "%s" cannot be applied.', $pattern));
    }

    return $matches;
}

/**
 * @return array{key: string, name: string, description?: string}
 */
function record(string $name, ?string $description = null): array
{
    $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', str_replace(['’', '(', ')'], '', strtolower($name))), '-');

    return ['key' => $key, 'name' => $name] + (null === $description ? [] : ['description' => $description]);
}

/**
 * @param list<array{key: string, name: string, description?: string}> $records
 *
 * @return list<array{key: string, name: string, description?: string}>
 */
function alphabetical(array $records): array
{
    usort($records, static fn (array $one, array $other): int => $one['key'] <=> $other['key']);

    return $records;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function names(string $pattern, string $text): array
{
    return array_map(static fn (array $match): array => record($match[1]), matches($pattern, $text));
}

/**
 * @return list<array{key: string, name: string, abbreviation: string, description: string}>
 */
function characteristics(string $text): array
{
    $records = [];

    foreach (CHARACTERISTICS as $name => $description) {
        if (1 !== preg_match('/^'.$name.' \(([A-Z]{3})\)$/m', $text, $match)) {
            fail(sprintf('The characteristic "%s" is not found.', $name));
        }

        $records[] = ['key' => strtolower($name), 'name' => $name, 'abbreviation' => $match[1], 'description' => $description];
    }

    return $records;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function skills(string $list): array
{
    $records = [];

    foreach (matches('/^(.+?)(?: \((?:various|optional)\))? ('.CATEGORIES.') ((?:\d|DEX|INT|per ).*)$/m', $list) as [, $name, $category, $chance]) {
        $chance = (string) preg_replace(['/\b0(\d%)/', '/(?<=DEX)x/'], ['$1', '×'], $chance);
        $records[] = record($name, sprintf('%s. Base chance: %s.', $category, $chance));
    }

    return $records;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function professions(string $text): array
{
    // Three columns, whose cells only a space separates: Computer Tech is the one name of two words.
    $list = str_replace('Computer Tech', 'Computer_Tech', section($text, 'A List of Professions', 'Artist'));
    $names = str_replace('_', ' ', preg_split('/\s+/', trim($list)) ?: []);

    foreach ($names as $name) {
        if (1 !== preg_match('/^'.$name.'$/m', $text)) {
            fail(sprintf('The profession "%s" has no entry.', $name));
        }
    }

    return alphabetical(array_map(record(...), $names));
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function mutations(string $text): array
{
    $records = [];

    foreach (matches('/^(\d\d(?:–\d\d)?) ([A-Z].+)$/mu', section($text, 'Random Mutations Table', 'Adaptability')) as [, $roll, $row]) {
        // Nothing separates the name from its description: the name is the one that heads an entry of its own.
        $words = explode(' ', str_replace('*', '', $row));

        while ([] !== $words && 1 !== preg_match('/^'.preg_quote(implode(' ', $words), '/').'$/m', $text)) {
            array_pop($words);
        }

        if ([] !== $words) {
            $records[] = record(implode(' ', $words), sprintf('Rolled on %s.', $roll));
        }
    }

    return $records;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function sorcery(string $summary): array
{
    $records = [];

    foreach (matches('/^(.+) \((\d)(?:[–-](\d))?\): /mu', $summary) as $match) {
        $records[] = record($match[1], isset($match[3]) ? sprintf('Levels %s–%s.', $match[2], $match[3]) : sprintf('Level %s.', $match[2]));
    }

    return alphabetical($records);
}

/**
 * The rows of a table whose cells are cut over several lines, on one line.
 */
function rows(string $table): string
{
    return (string) preg_replace('/\s+/', ' ', $table);
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function weapons(string $table): array
{
    $rows = str_replace(
        // The last words of two cells of the short spear come after its row.
        ['Weapon Skill Base Dmg Attk Special Range Hands HP Parry STR/DEX Mal Value SIZ/Enc ', 'Spear, Spear 15 1D6+1+dm 1 Impaling Long 1H or 15 Yes 7/8 — Cheap 2.0 Short 2H'],
        ['', 'Spear, Short Spear 15 1D6+1+dm 1 Impaling Long 1H or 2H 15 Yes 7/8 — Cheap 2.0'],
        rows($table),
    );
    $records = [];

    foreach (matches('/([A-Z][a-z]+(?:,? [A-Z][a-z]+)?) (Axe|Club|Brawl|Dagger|Other|Spear) (\d\d) (Special|1D\d+(?:\+(?:\d+|dm|flame))*)\d? 1 ([A-Z][a-z]+) (?:Short|Medium|Long) (1H or 2H|1H|2H|—) (\d+|—) /u', $rows) as [, $name, $skill, $base, $damage, $special, $hands, $points]) {
        $figures = [$skill, sprintf('base chance %d%%', (int) $base), 'damage '.('Special' === $damage ? 'special' : $damage), 'Entangle' === $special ? 'entangling' : strtolower($special)];

        if ('—' !== $hands) {
            $figures[] = $hands;
        }

        if ('—' !== $points) {
            $figures[] = $points.' hit points';
        }

        $records[] = record(implode(' ', array_reverse(explode(', ', $name))), implode(', ', $figures).'.');
    }

    return $records;
}

/**
 * @return list<array{key: string, name: string, description?: string}>
 */
function armor(string $table): array
{
    $rows = rows($table);
    $records = [];

    foreach (ARMOR as $source => $name) {
        if (1 !== preg_match('/(?<!\w)'.preg_quote($source, '/').' (\+?)(\d) (\+\d|\dD\d+(?:–\d)?)(?: points?)? (None|Light|Moderate|Cumbersome) /iu', $rows, $match)) {
            fail(sprintf('The armor "%s" is not found.', $source));
        }

        [, $sign, $value, $random, $burden] = $match;
        $burden = 'None' === $burden ? 'no' : strtolower($burden);
        $records[] = record($name, sprintf('' === $sign ? 'Armor value %s, or %s rolled; %s burden.' : 'Armor value +%s, or %s to the roll; %s burden.', $value, strtoupper($random), $burden));
    }

    return $records;
}
