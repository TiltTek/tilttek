<?php

declare(strict_types=1);

/*
 * Imports an extract written by `extract.php` with the profile of its source, writes the data package — `system.json`,
 * `rpg-data.json` and `ATTRIBUTION.txt` — and reads it back with the strict reader of tilttek/rpg-systems.
 *
 *     php data/tools/build.php <source> [<upstream file>]
 *
 * <source> is srd-5.1, srd-5.2, fate-core, pf2e, 24xx, boundless, breathless, charge, firelights,
 * basic-roleplaying or dungeon-world; the extract is read from data/extracts/<source>.json and the
 * package is written into packages/rpg-data-<source>/, a package of the monorepo split like the others. The upstream
 * file is the one the extract was taken from: its digest and size go into the manifest, so that anyone can check the
 * import against the publisher's file. Without it, the package is rebuilt from the same extract — after a change of the
 * import profile, whose records the source states once for all — and keeps the upstream files its manifest already
 * names.
 *
 * Pathfinder Second Edition has no upstream file: its publisher prints the rules under the ORC licence in books and
 * distributes no reference document as a file. Its extract holds the ORC notice alone, no table, and its package holds
 * the records its import profile states, read against the books the notice names.
 *
 * Boundless, Breathless and Firelights are read from a web page, which is no file whose digest holds: their packages name
 * no upstream file either. 24XX and Charge are read from a file itch.io gives at an address that expires: the manifest
 * names the page that offers it. Dungeon World is read from the XML files of its authors' repository: the upstream file
 * is then the root of the repository, and the manifest names each file at the pinned commit. The profiles of these
 * systems, and that of Basic Roleplaying, are in profiles.php.
 */

use Tilttek\RpgSystems\Format\SystemWriter;
use Tilttek\RpgSystems\Import\Importer;
use Tilttek\RpgSystems\Import\ImportProfile;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\DataPackageWriter;
use Tilttek\RpgSystems\Package\UpstreamFile;
use Tilttek\RpgSystems\Provenance;

require dirname(__DIR__, 2).'/vendor/autoload.php';

/** @var array<string, ImportProfile> $profiles */
$profiles = require __DIR__.'/profiles.php';

/**
 * What each source is: its profile, its version, its provenance — the attribution comes from the extract, copied from
 * the source itself — and the upstream file it is imported from.
 *
 * @var array<string, array{profile: ImportProfile, title: string, licence: Licence, author: string, url: string, file: ?array{title: string, url: string, locale: string}, files?: list<string>}>
 */
$sources = [
    'srd-5.1' => [
        'profile' => ImportProfile::srd51(),
        'title' => 'System Reference Document 5.1',
        'licence' => Licence::CcBy40,
        'author' => 'Wizards of the Coast LLC',
        'url' => 'https://www.dndbeyond.com/srd',
        'file' => ['title' => 'SRD 5.1, English', 'url' => 'https://media.dndbeyond.com/compendium-images/srd/5.1/SRD_CC_v5.1.pdf', 'locale' => 'en'],
    ],
    'srd-5.2' => [
        'profile' => ImportProfile::srd52()->withVersion('5.2.1'),
        'title' => 'System Reference Document 5.2.1',
        'licence' => Licence::CcBy40,
        'author' => 'Wizards of the Coast LLC',
        'url' => 'https://www.dndbeyond.com/srd',
        'file' => ['title' => 'SRD 5.2.1, English', 'url' => 'https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf', 'locale' => 'en'],
    ],
    // Fate Core has no numbered version: the version is the year of its edition, the year of its copyright notice.
    'fate-core' => [
        'profile' => ImportProfile::fateCore()->withVersion('2013'),
        'title' => 'Fate Core System and Fate Accelerated Edition',
        'licence' => Licence::CcBy30,
        'author' => 'Evil Hat Productions, LLC',
        'url' => 'https://fate-srd.com/official-licensing-fate',
        'file' => ['title' => 'Fate SRDs under CC BY, archive of HTML files', 'url' => 'https://fate-srd.com/downloads/CC-BY-SRDs.zip', 'locale' => 'en'],
    ],
    // The remastered rules have no numbered version: the version is the year of the copyright notices of the books.
    'pf2e' => [
        'profile' => ImportProfile::pathfinder2e()->withVersion('2023'),
        'title' => 'Pathfinder Player Core and Pathfinder GM Core',
        'licence' => Licence::Orc,
        'author' => 'Paizo Inc.',
        'url' => 'https://paizo.com/pathfinder',
        'file' => null,
    ],
    '24xx' => [
        'profile' => $profiles['24xx'],
        'title' => '24XX System Reference Document 1.41',
        'licence' => Licence::CcBy40,
        'author' => 'Jason Tocci',
        'url' => 'https://jasontocci.itch.io/24xx',
        'file' => ['title' => '24XX SRD.txt, version 1.41, English', 'url' => 'https://jasontocci.itch.io/24xx', 'locale' => 'en'],
    ],
    'boundless' => [
        'profile' => $profiles['boundless'],
        'title' => 'Boundless Core Rules 1.4',
        'licence' => Licence::Orc,
        'author' => 'René-Pier Deshaies-Gélinas, Fari RPGs',
        'url' => 'https://farirpgs.com/boundless/game/rules',
        'file' => null,
    ],
    'breathless' => [
        'profile' => $profiles['breathless'],
        'title' => 'Breathless SRD, second edition',
        'licence' => Licence::Orc,
        'author' => 'René-Pier Deshaies-Gélinas, Fari RPGs',
        'url' => 'https://farirpgs.com/breathless/creator-kit/breathless-srd/',
        'file' => null,
    ],
    'charge' => [
        'profile' => $profiles['charge'],
        'title' => 'Charge SRD 1.2',
        'licence' => Licence::CcBy40,
        'author' => 'René-Pier Deshaies-Gélinas, Fari RPGs',
        'url' => 'https://farirpgs.itch.io/charge-srd',
        'file' => ['title' => 'charge-srd.md, English', 'url' => 'https://farirpgs.itch.io/charge-srd', 'locale' => 'en'],
    ],
    'firelights' => [
        'profile' => $profiles['firelights'],
        'title' => 'Firelights Creator Kit',
        'licence' => Licence::CcBy40,
        'author' => 'René-Pier Deshaies-Gélinas, Fari RPGs',
        'url' => 'https://farirpgs.com/firelights/creator-kit',
        'file' => null,
    ],
    'basic-roleplaying' => [
        'profile' => $profiles['basic-roleplaying'],
        'title' => 'Basic Roleplaying: Universal Game Engine, ORC Content Document',
        'licence' => Licence::Orc,
        'author' => 'Jason Durall and Steve Perrin, Chaosium Inc.',
        'url' => 'https://www.chaosium.com/orclicense/',
        'file' => ['title' => 'Basic Roleplaying ORC Content Document, English', 'url' => 'https://www.chaosium.com/content/orclicense/BasicRoleplaying-ORC-Content-Document.pdf', 'locale' => 'en'],
    ],
    'dungeon-world' => [
        'profile' => $profiles['dungeon-world'],
        'title' => 'Dungeon World',
        'licence' => Licence::CcBy30,
        'author' => 'Sage LaTorra and Adam Koebel',
        'url' => 'https://github.com/Sagelt/Dungeon-World',
        'file' => ['title' => 'Dungeon World', 'url' => 'https://raw.githubusercontent.com/Sagelt/Dungeon-World/e67bd51c09d24518a7f989149b76094fbcc7fecc/', 'locale' => 'en'],
        'files' => [
            'LICENSE',
            'text/Bard.xml', 'text/Cleric.xml', 'text/Druid.xml', 'text/Fighter.xml', 'text/Paladin.xml',
            'text/Ranger.xml', 'text/Thief.xml', 'text/Wizard.xml', 'text/Moves.xml', 'text/Cleric_Spells.xml',
            'text/Wizard_Spells.xml', 'text/Equipment.xml', 'text/Character_Creation.xml',
            'text/Playing_the_Game.xml',
            'text/monster_settings/Caverns.xml', 'text/monster_settings/Depths.xml',
            'text/monster_settings/Experiments.xml', 'text/monster_settings/Folk.xml',
            'text/monster_settings/Hordes.xml', 'text/monster_settings/Planes.xml',
            'text/monster_settings/Swamp.xml', 'text/monster_settings/Undead.xml', 'text/monster_settings/Woods.xml',
        ],
    ],
];

/** @var list<string> $argv */
$argv = $_SERVER['argv'] ?? [];

if (!in_array(count($argv), [2, 3], true) || !isset($sources[$argv[1]])) {
    fwrite(\STDERR, "Usage: php data/tools/build.php <srd-5.1|srd-5.2|fate-core|pf2e|24xx|boundless|breathless|charge|firelights|basic-roleplaying|dungeon-world> [<upstream file>]\n");

    exit(1);
}

$key = $argv[1];
$upstream = $argv[2] ?? null;
$source = $sources[$key];

if (null !== $upstream && null === $source['file']) {
    fwrite(\STDERR, sprintf("The source \"%s\" has no upstream file.\n", $key));

    exit(1);
}
$data = dirname(__DIR__);
$directory = dirname(__DIR__, 2).'/packages/rpg-data-'.$key;

$extract = json_decode((string) file_get_contents($data.'/extracts/'.$key.'.json'), true, 64, \JSON_THROW_ON_ERROR);

if (!is_array($extract) || !is_string($extract['attribution'] ?? null) || !is_array($extract['tables'] ?? null)) {
    fwrite(\STDERR, "The extract is not an attribution and tables.\n");

    exit(1);
}

$provenance = new Provenance($source['title'], $source['licence'], $extract['attribution'], $source['author'], $source['url']);
$system = new Importer()->import($source['profile'], $extract['tables'], $provenance);
$files = match (true) {
    null === $source['file'] => [],
    null === $upstream => new DataPackageReader()->manifest($directory)->upstream,
    isset($source['files']) => array_map(static fn (string $file): UpstreamFile => new UpstreamFile($source['file']['title'].', '.$file, $source['file']['url'].$file, (string) hash_file('sha256', $upstream.'/'.$file), (int) filesize($upstream.'/'.$file), $source['file']['locale']), $source['files']),
    default => [new UpstreamFile($source['file']['title'], $source['file']['url'], (string) hash_file('sha256', $upstream), (int) filesize($upstream), $source['file']['locale'])],
};

if (!is_dir($directory) && !mkdir($directory) && !is_dir($directory)) {
    fwrite(\STDERR, sprintf("\"%s\" cannot be created.\n", $directory));

    exit(1);
}

$package = new DataPackageWriter()->write($directory, 'tilttek/rpg-data-'.$key, $system, $files);

// The package must read back, strictly, to the same system.
$reader = new DataPackageReader();
$read = $reader->load($directory);

if (new SystemWriter()->toJson($read) !== new SystemWriter()->toJson($system) || $reader->manifest($directory)->documents !== $package->documents) {
    fwrite(\STDERR, "The package does not read back to the system it was written from.\n");

    exit(1);
}

fwrite(\STDOUT, sprintf(
    "%s %s: %d attributes, %d terms, %d dice expressions, %d rule variants, %d difficulty numbers, %d party roles\n",
    $package->name,
    $package->version,
    count($system->attributes()),
    count($system->terms()),
    count($system->diceExpressions()),
    count($system->variants()),
    count($system->difficulties()),
    count($system->partyRoles()),
));
