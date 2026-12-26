<?php

declare(strict_types=1);

namespace Tilttek\RpgDataBoundless\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Difficulty;
use Tilttek\RpgSystems\DifficultyBand;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

/**
 * The package as an application loads it, its records against the page they were read from, and its notices. It holds
 * no code.
 */
#[CoversNothing]
final class BoundlessPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-boundless';

    private const string ATTRIBUTION = 'This product is based on Boundless, published by Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and is licensed for use under the Open RPG Creative License.';

    private const string ORC_NOTICE = 'This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.';

    private const string CREDIT = 'If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-boundless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['boundless'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'boundless', '1.4'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['boundless', '1.4', 'Boundless'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertSame([], $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Boundless Core Rules 1.4', Licence::Orc, 'René-Pier Deshaies-Gélinas, Fari RPGs'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://farirpgs.com/boundless/game/rules', $source->url?->toString());
        self::assertSame(self::ATTRIBUTION.' '.self::ORC_NOTICE, $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfThePage(): void
    {
        $system = $this->system();
        $terms = ['condition' => 4, 'position' => 5, 'pool' => 3, 'physique' => 6, 'age' => 6, 'look' => 6, 'speech' => 6, 'physical-spell' => 6, 'physical-effect' => 6, 'ethereal-spell' => 6, 'ethereal-effect' => 6];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfThePage(): void
    {
        $system = $this->system();

        self::assertSame(['strength', 'agility', 'presence', 'willpower'], array_map(static fn (Attribute $attribute): string => $attribute->key, $system->attributes()));

        foreach ($system->attributes() as $attribute) {
            self::assertSame([0, 6], [$attribute->minimum, $attribute->maximum]);
        }

        self::assertSame(['2d6>=5', '4d6>=5', '6d6>=5', '8d6>=5'], array_map(static fn (string $pool): string => $system->dice($pool)->notation, ['pool-p2', 'pool-p4', 'pool-p6', 'pool-p8']));
        self::assertSame(['4d6>=5', '3d6>=5', '2d6>=5', '1d6>=5', '1d6=6'], array_map(static fn (string $odds): string => $system->dice('fortune-'.$odds)->notation, ['very-likely', 'likely', 'even', 'unlikely', 'very-unlikely']));
        self::assertSame(['1d6', '1d6+1', '1d6+2', '1d6+3', '1d6-1', '1d6+3'], array_map(static fn (string $damage): string => $system->dice('damage-'.$damage)->notation, ['weak', 'standard', 'dangerous', 'deadly', 'bad-position', 'good-position']));
        self::assertSame(['good' => 4, 'standard' => 5, 'bad' => 6], $this->bands($system->difficulty('position')));
        self::assertSame(['failure' => 0, 'partial' => 1, 'success' => 2], $this->bands($system->difficulty('check')));
        self::assertSame(['taken-out' => 0, 'wounded' => 1], $this->bands($system->difficulty('critical-save')));
        self::assertSame(['weak' => 1, 'standard' => 5, 'dangerous' => 8, 'deadly' => 13], $this->bands($system->difficulty('enemy')));
        self::assertSame(['weak' => 5, 'standard' => 8, 'dangerous' => 13], $system->difficulty('enemy')->number('maximum'));
        self::assertSame([4, 3, 2, 1], $system->difficulty('character')->number('attribute-scores'));
        self::assertSame(10, $system->difficulty('character')->number('slots'));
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
