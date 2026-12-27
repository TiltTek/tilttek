<?php

declare(strict_types=1);

namespace Tilttek\RpgDataFirelights\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

/**
 * The package as an application loads it, its records against the source they were read from, and its notices. It holds
 * no code.
 */
#[CoversNothing]
final class FirelightsPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-firelights';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['firelights'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'firelights', '2026-12-26'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['firelights', '2026-12-26', 'Firelights'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertSame([], $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Firelights Creator Kit', Licence::CcBy40, 'René-Pier Deshaies-Gélinas, Fari RPGs'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://farirpgs.com/firelights/creator-kit', $source->url?->toString());
        self::assertStringContainsString('René-Pier Deshaies-Gélinas', $source->attribution);
        self::assertStringContainsString('https://creativecommons.org/licenses/by/4.0/', $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfTheSource(): void
    {
        $system = $this->system();
        $terms = ['approach' => 3, 'outcome' => 3, 'action' => 7, 'curse' => 4];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfTheSource(): void
    {
        $system = $this->system();

        self::assertCount(0, $system->attributes());
        self::assertSame('2d6', $system->dice('action')->notation);
        self::assertSame([2, 1, 0], $system->difficulty('approaches')->number('starting'));
        self::assertSame(['drawn' => 2, 'ace' => 1, 'jack' => 11, 'queen' => 12, 'king' => 13], $system->difficulty('cards')->numbers);
        self::assertSame(['calamity' => 5, 'screecher' => 8, 'hollow' => 8, 'talon' => 13], $system->difficulty('curse')->numbers);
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

        self::assertStringContainsString('https://creativecommons.org/licenses/by/4.0/', (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterialAndInstallsOnItsOwn(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, 'CC-BY-4.0', InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.2@dev'], 'dev', true],
            [$composer['name'] ?? null, $composer['license'] ?? null, $composer['type'] ?? null, $composer['require'] ?? null, $composer['minimum-stability'] ?? null, $composer['prefer-stable'] ?? null],
        );
    }

    private function system(): GameSystem
    {
        return new DataPackageReader()->load($this->root);
    }
}
