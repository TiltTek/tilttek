<?php

declare(strict_types=1);

namespace Tilttek\RpgDataDungeonWorld\Tests\Unit;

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
final class DungeonWorldPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-dungeon-world';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['dungeon-world'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'dungeon-world', '2023'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['dungeon-world', '2023', 'Dungeon World'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertCount(24, $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Dungeon World', Licence::CcBy30, 'Sage LaTorra and Adam Koebel'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://github.com/Sagelt/Dungeon-World', $source->url?->toString());
        self::assertStringContainsString('Sage LaTorra and Adam Koebel', $source->attribution);
        self::assertStringContainsString('Creative Commons Attribution 3.0 Unported License', $source->attribution);
        self::assertStringContainsString('System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC', $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfTheSource(): void
    {
        $system = $this->system();
        $terms = ['class' => 8, 'basic-move' => 8, 'special-move' => 13, 'class-move' => 192, 'cleric-spell' => 33, 'wizard-spell' => 30, 'weapon' => 16, 'armor' => 4, 'gear' => 12, 'poison' => 4, 'service' => 15, 'meal' => 3, 'transport' => 11, 'building' => 8, 'bribe' => 5, 'finery' => 7, 'hoard' => 5, 'magic-item' => 39, 'monster' => 154];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfTheSource(): void
    {
        $system = $this->system();

        self::assertCount(6, $system->attributes());
        self::assertSame(['2d6', '1d10', '1d4'], [$system->dice('move')->notation, $system->dice('damage-fighter')->notation, $system->dice('damage-wizard')->notation]);
        self::assertSame([2, 7, 10], array_values($this->bands($system->difficulty('move'))));
        self::assertSame([1, 4, 6, 9, 13, 16, 18], array_values($this->bands($system->difficulty('modifier'))));
        self::assertSame([16, 15, 13, 12, 9, 8], $system->difficulty('character')->number('scores'));
        self::assertSame('Group, Large. Bite (d8+1 damage), 10 HP, 3 Armor. Close, Reach.', $system->term('monster.ankheg')->descriptions->in('en'));
    }

    public function testTheNoticesGoWithTheMaterial(): void
    {
        $system = $this->system();

        self::assertSame(new AttributionRenderer()->text($system, all: true)."\n", file_get_contents($this->root.'/ATTRIBUTION.txt'));

        foreach (['LICENSE', 'README.md'] as $file) {
            $text = (string) file_get_contents($this->root.'/'.$file);

            self::assertStringContainsString($system->provenance->attribution, $text, $file);
            self::assertStringContainsString('Philippe Gamache, doing business as Le Gnome Archiviste', (string) preg_replace('/\s+/', ' ', $text), $file);
        }

        self::assertStringContainsString('https://creativecommons.org/licenses/by/3.0/', (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterialAndInstallsOnItsOwn(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, 'CC-BY-3.0', InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.2@dev'], 'dev', true],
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
