<?php

declare(strict_types=1);

namespace Tilttek\RpgDataBasicRoleplaying\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Difficulty;
use Tilttek\RpgSystems\DifficultyBand;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

/**
 * The package as an application loads it, its records against the source they were read from, and its notices. It holds
 * no code.
 */
#[CoversNothing]
final class BasicRoleplayingPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-basic-roleplaying';

    private const string CREDIT = 'If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-basic-roleplaying © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['basic-roleplaying'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'basic-roleplaying', '2023'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['basic-roleplaying', '2023', 'Basic Roleplaying'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertCount(1, $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Basic Roleplaying: Universal Game Engine, ORC Content Document', Licence::Orc, 'Jason Durall and Steve Perrin, Chaosium Inc.'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://www.chaosium.com/orclicense/', $source->url?->toString());
        self::assertStringContainsString('"Basic Roleplaying: Universal Game Engine," copyright © 2024 Chaosium Inc., by Jason Durall and Steve Perrin.', $source->attribution);
        self::assertStringContainsString('Powered by BRP.', $source->attribution);
        self::assertStringContainsString('TX 9-307-067', $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfTheSource(): void
    {
        $system = $this->system();
        $terms = ['characteristic-roll' => 6, 'skill-category' => 6, 'skill' => 57, 'profession' => 44, 'magic-spell' => 30, 'mutation' => 30, 'psychic-ability' => 21, 'sorcery-spell' => 45, 'superpower' => 34, 'weapon' => 12, 'armor' => 14];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfTheSource(): void
    {
        $system = $this->system();

        self::assertCount(7, $system->attributes());
        self::assertSame(['1d100', '3d6', '2d6+6'], [$system->dice('skill')->notation, $system->dice('characteristic')->notation, $system->dice('size-and-intelligence')->notation]);
        self::assertCount(39, $system->difficulty('skill-base-chance')->numbers);
        self::assertSame(40, $system->difficulty('skill-base-chance')->number('climb'));
        self::assertSame([0, 6, 26, 51, 76, 91], array_values($this->bands($system->difficulty('skill-rating'))));
        self::assertSame([2, 13, 17, 25, 33, 41, 57, 73, 89, 105, 121, 137, 153], array_values($this->bands($system->difficulty('damage-modifier'))));
    }

    public function testTheNoticesGoWithTheMaterial(): void
    {
        $system = $this->system();

        self::assertSame(new AttributionRenderer()->text($system, all: true)."\n", file_get_contents($this->root.'/ATTRIBUTION.txt'));

        foreach (['LICENSE', 'README.md'] as $file) {
            $text = (string) file_get_contents($this->root.'/'.$file);

            self::assertStringContainsString($system->provenance->attribution, $text, $file);
            self::assertStringContainsString(self::CREDIT, $text, $file);
            self::assertStringContainsString('This package holds no Reserved Material of its own.', $text, $file);
            self::assertStringContainsString("Expressly Designated Licensed Material\n\nNone.", $text, $file);
            self::assertStringContainsString('Philippe Gamache, doing business as Le Gnome Archiviste', (string) preg_replace('/\s+/', ' ', $text), $file);
        }

        self::assertStringContainsString((string) Licence::Orc->url(), (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheLogoOfTheCreditIsUnchangedAndKeptOutOfTheLicence(): void
    {
        self::assertSame('f72dbb47b2ff76480c4780245f207ed1227af243b5f41e95acc9bcd21b5529a8', hash_file('sha256', $this->root.'/logo/powered-by-brp.png'));

        foreach (['LICENSE', 'README.md'] as $file) {
            self::assertMatchesRegularExpression('/logo.+under neither the .+ it remains\s+the property of Chaosium Inc\./s', (string) file_get_contents($this->root.'/'.$file), $file);
        }
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterialAndInstallsOnItsOwn(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, 'LicenseRef-ORC', InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.2@dev'], 'dev', true],
            [$composer['name'] ?? null, $composer['license'] ?? null, $composer['type'] ?? null, $composer['require'] ?? null, $composer['minimum-stability'] ?? null, $composer['prefer-stable'] ?? null],
        );
    }

    private function system(): GameSystem
    {
        return new DataPackageReader()->load($this->root);
    }

    /**
     * @return array<string, ?int>
     */
    private function bands(Difficulty $difficulty): array
    {
        return array_combine($difficulty->bandKeys(), array_map(static fn (DifficultyBand $band): ?int => $band->number, $difficulty->bands));
    }
}
