<?php

declare(strict_types=1);

namespace Tilttek\RpgSystems\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\DiceExpression;
use Tilttek\RpgSystems\Difficulty;
use Tilttek\RpgSystems\Format\SystemReader;
use Tilttek\RpgSystems\Import\Importer;
use Tilttek\RpgSystems\Import\ImportProfile;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackage;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\UpstreamFile;
use Tilttek\RpgSystems\RuleVariant;

/**
 * The data packages built from the open sources, read back with the strict reader. They are packages of the monorepo,
 * next to this one, and the extracts they were built from are kept in its `data/` directory; a checkout of this
 * package alone has neither, and the tests are then skipped.
 */
#[CoversClass(DataPackage::class)]
#[CoversClass(DataPackageReader::class)]
#[CoversClass(UpstreamFile::class)]
#[CoversClass(SystemReader::class)]
final class PublishedDataPackagesTest extends TestCase
{
    private const string PACKAGES = __DIR__.'/../../../..';

    private const string EXTRACTS = __DIR__.'/../../../../../data/extracts';

    /**
     * @return iterable<string, array{string, string, string, Licence, non-empty-string, array<string, int>, list<string>, list<string>, list<string>, 9?: int, 10?: int}>
     */
    public static function packages(): iterable
    {
        yield 'SRD 5.1' => ['rpg-data-srd-5.1', 'srd-5.1', '5.1', Licence::CcBy40, 'This work includes material taken from the System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC', ['skill' => 18, 'condition' => 15, 'damage-type' => 13, 'magic-school' => 8], ['d20-roll', 'advantage', 'disadvantage'], ['encumbrance', 'skills-with-different-abilities'], ['check'], 6, 1];
        yield 'SRD 5.2.1' => ['rpg-data-srd-5.2', 'srd-5.2', '5.2.1', Licence::CcBy40, 'This work includes material from the System Reference Document 5.2.1 (“SRD 5.2.1”) by Wizards of the Coast LLC', ['skill' => 18, 'condition' => 15, 'damage-type' => 13, 'magic-school' => 8], ['d20-test', 'advantage', 'disadvantage'], [], ['check', 'encounter'], 6, 1];
        yield 'Fate Core' => ['rpg-data-fate-core', 'fate-core', '2013', Licence::CcBy30, 'This work is based on Fate Core System and Fate Accelerated Edition', ['skill' => 18, 'approach' => 6, 'ladder' => 11], ['fate-roll'], [], [], 0, 1];
        yield 'Pathfinder Second Edition' => ['rpg-data-pf2e', 'pf2e', '2023', Licence::Orc, 'This product is licensed under the ORC License located at the Library of Congress at TX 9-307-067', [], ['check', 'fortune', 'misfortune'], ['automatic-bonus-progression', 'dual-class', 'free-archetype', 'proficiency-without-level'], ['simple', 'level', 'encounter']];
        yield '24XX' => ['rpg-data-24xx', '24xx', '1.41', Licence::CcBy40, '24XX rules are CC BY Jason Tocci.', ['skill' => 17, 'specialty' => 6, 'origin' => 3, 'armor' => 3, 'cybernetic' => 7, 'tool' => 6, 'weapon' => 6, 'ship-function' => 7, 'surname' => 20, 'nickname' => 20, 'demeanor' => 20, 'ship-name' => 20], ['skill', 'skill-hindered', 'skill-d8', 'skill-d10', 'skill-d12', 'skill-helped', 'skill-hindered-helped', 'skill-d8-helped', 'skill-d10-helped', 'skill-d12-helped', 'job-pay', 'job-search'], [], ['outcome', 'job-search', 'credits'], 0, 1];
        yield 'Boundless' => ['rpg-data-boundless', 'boundless', '1.4', Licence::Orc, 'This product is based on Boundless, published by Fari RPGs', ['condition' => 4, 'position' => 5, 'pool' => 3, 'physique' => 6, 'age' => 6, 'look' => 6, 'speech' => 6, 'physical-spell' => 6, 'physical-effect' => 6, 'ethereal-spell' => 6, 'ethereal-effect' => 6], ['pool-p2', 'pool-p4', 'pool-p6', 'pool-p8', 'fortune-very-likely', 'fortune-likely', 'fortune-even', 'fortune-unlikely', 'fortune-very-unlikely', 'damage-weak', 'damage-standard', 'damage-dangerous', 'damage-deadly', 'damage-bad-position', 'damage-good-position', 'short-rest', 'starting-coins'], [], ['position', 'check', 'critical-save', 'enemy', 'character'], 4];
        yield 'Breathless' => ['rpg-data-breathless', 'breathless', '2e', Licence::Orc, 'This product is based on Breathless, published by Fari RPGs', ['skill' => 6, 'position' => 5, 'weapon' => 20, 'long-range-weapon' => 12, 'occupation' => 20, 'location' => 20], ['rating-d4', 'rating-d6', 'rating-d8', 'rating-d10', 'rating-d12', 'grit'], [], ['check', 'luck', 'loot', 'item', 'ratings', 'harm']];
        yield 'Charge' => ['rpg-data-charge', 'charge', '1.2', Licence::CcBy40, 'This work is based on Charge, product of Fari RPGs', ['action' => 12, 'detail' => 3, 'risk' => 3, 'effect' => 3, 'outcome' => 4, 'boost' => 2, 'teamwork' => 3, 'consequence' => 5], ['pool-0', 'pool-1', 'pool-2', 'pool-3', 'pool-4'], [], ['outcome', 'determination', 'mission', 'momentum', 'consequence-rating', 'clock', 'character'], 0, 1];
        yield 'Basic Roleplaying' => ['rpg-data-basic-roleplaying', 'basic-roleplaying', '2023', Licence::Orc, 'This product is based on the following Licensed Material: "Basic Roleplaying: Universal Game Engine,"', ['characteristic-roll' => 6, 'skill-category' => 6, 'skill' => 57, 'profession' => 44, 'magic-spell' => 30, 'mutation' => 30, 'psychic-ability' => 21, 'sorcery-spell' => 45, 'superpower' => 34, 'weapon' => 12, 'armor' => 14], ['skill', 'characteristic', 'size-and-intelligence'], [], ['skill-base-chance', 'skill-rating', 'success', 'damage-modifier'], 7, 1];
        yield 'Dungeon World' => ['rpg-data-dungeon-world', 'dungeon-world', '2023', Licence::CcBy30, 'This work is based on Dungeon World (https://github.com/Sagelt/Dungeon-World), by Sage LaTorra and Adam Koebel.', ['class' => 8, 'basic-move' => 8, 'special-move' => 13, 'class-move' => 192, 'cleric-spell' => 33, 'wizard-spell' => 30, 'weapon' => 16, 'armor' => 4, 'gear' => 12, 'poison' => 4, 'service' => 15, 'meal' => 3, 'transport' => 11, 'building' => 8, 'bribe' => 5, 'finery' => 7, 'hoard' => 5, 'magic-item' => 39, 'monster' => 154], ['move', 'damage-bard', 'damage-cleric', 'damage-druid', 'damage-fighter', 'damage-paladin', 'damage-ranger', 'damage-thief', 'damage-wizard'], [], ['move', 'modifier', 'character'], 6, 24];
        yield 'Firelights' => ['rpg-data-firelights', 'firelights', '2026-12-26', Licence::CcBy40, 'This work is based on Firelights, product of Fari RPGs', ['approach' => 3, 'outcome' => 3, 'action' => 7, 'curse' => 4], ['action'], [], ['approaches', 'cards', 'journey', 'curse', 'oracle'], 0, 0];
    }

    /**
     * @param non-empty-string   $attribution the first words of the attribution statement
     * @param array<string, int> $terms       the number of terms of each category, in their order
     * @param list<string>       $dice        the keys of the dice expressions
     * @param list<string>       $variants    the keys of the rule variants
     * @param list<string>       $numbers     the keys of the difficulty numbers
     * @param int                $attributes  the number of attributes
     * @param int                $files       the number of upstream files the manifest names
     */
    #[DataProvider('packages')]
    public function testAPublishedPackageReadsBackStrictly(string $directory, string $system, string $version, Licence $licence, string $attribution, array $terms, array $dice, array $variants, array $numbers, int $attributes = 0, int $files = 0): void
    {
        $path = self::PACKAGES.'/'.$directory;

        if (!is_dir($path) || !is_dir(self::EXTRACTS)) {
            self::markTestSkipped('The data packages and their extracts are kept in the monorepo.');
        }

        $reader = new DataPackageReader();
        $package = $reader->manifest($path);
        $loaded = $reader->load($path);

        self::assertSame(['tilttek/'.$directory, $system, $version], [$package->name, $package->system, $package->version]);
        self::assertSame([$system, $version], [$loaded->key, $loaded->version]);
        self::assertSame($licence, $loaded->provenance->licence);
        self::assertStringStartsWith($attribution, $loaded->provenance->attribution);
        self::assertTrue($loaded->provenance->equals($package->source));
        self::assertSame(array_keys($terms), $loaded->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($loaded->terms($category)), $loaded->categories()));
        self::assertSame($dice, array_map(static fn (DiceExpression $expression): string => $expression->key, $loaded->diceExpressions()));
        self::assertCount($attributes, $loaded->attributes());
        self::assertSame($variants, array_map(static fn (RuleVariant $variant): string => $variant->key, $loaded->variants()));
        self::assertSame($numbers, array_map(static fn (Difficulty $difficulty): string => $difficulty->key, $loaded->difficulties()));
        self::assertSame([], $loaded->partyRoles());
        self::assertEquals(new Importer()->import($this->profile($system), $this->extract($directory), $loaded->provenance)->difficulties(), $loaded->difficulties());

        // Every record carries the package's one source, and the notices the package ships are the renderer's.
        self::assertSame([$loaded->provenance], $loaded->provenances());
        self::assertSame(new AttributionRenderer()->text($loaded, all: true)."\n", file_get_contents($path.'/ATTRIBUTION.txt'));

        // The manifest names the publisher's file, by its address, digest and size; books and web pages are no file.
        self::assertCount($files, $package->upstream);

        foreach ($package->upstream as $file) {
            self::assertSame('en', $file->locale);
            self::assertStringStartsWith('https://', $file->url->toString());
            self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $file->sha256);
        }

        // The Composer package carries the licence of its material, by its SPDX identifier or, for the ORC licence,
        // which has none, by a reference of its own.
        $composer = json_decode((string) file_get_contents($path.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertSame(['tilttek/'.$directory, Licence::Orc === $licence ? 'LicenseRef-ORC' : $licence->value, 'tilttek-rpg-data'], [$composer['name'] ?? null, $composer['license'] ?? null, $composer['type'] ?? null]);
        self::assertSame(['tilttek/rpg-systems' => '^0.2@dev'], $composer['require'] ?? null);

        // The package is split to its own repository with the files every split package shows.
        foreach (['README.md', 'LICENSE', 'CHANGELOG.md', 'CONTRIBUTING.md', 'SECURITY.md', 'CODE_OF_CONDUCT.md'] as $file) {
            self::assertFileExists($path.'/'.$file);
        }

        self::assertMatchesRegularExpression('/^## (?:Unreleased$|\d+\.\d+\.\d+(?:-[a-z]+(?:\.\d+)?)? - \d{4}-\d{2}-\d{2}$)/m', (string) file_get_contents($path.'/CHANGELOG.md'));
        self::assertStringContainsString('('.str_replace('-', ' ', $licence->value).')', (string) file_get_contents($path.'/CONTRIBUTING.md'));
    }

    /**
     * The profile a package is built with: its records the source states once for all are those of the package.
     */
    private function profile(string $system): ImportProfile
    {
        return match ($system) {
            'srd-5.1' => ImportProfile::srd51(),
            'srd-5.2' => ImportProfile::srd52()->withVersion('5.2.1'),
            'pf2e' => ImportProfile::pathfinder2e()->withVersion('2023'),
            'fate-core' => ImportProfile::fateCore()->withVersion('2013'),
            default => $this->pageProfile($system),
        };
    }

    /**
     * The profile of a system read from a web page, kept beside the script that builds its package.
     */
    private function pageProfile(string $system): ImportProfile
    {
        $profiles = require self::EXTRACTS.'/../tools/profiles.php';
        self::assertIsArray($profiles);
        $profile = $profiles[$system] ?? null;
        self::assertInstanceOf(ImportProfile::class, $profile);

        return $profile;
    }

    /**
     * @return array<mixed>
     */
    private function extract(string $directory): array
    {
        $extract = json_decode((string) file_get_contents(self::EXTRACTS.'/'.substr($directory, \strlen('rpg-data-')).'.json'), true, 64, \JSON_THROW_ON_ERROR);
        self::assertIsArray($extract);
        self::assertIsArray($extract['tables'] ?? null);

        return $extract['tables'];
    }
}
