<?php

declare(strict_types=1);

namespace Tilttek\RpgDataCharge\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\DiceExpression;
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
final class ChargePackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-charge';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['charge'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'charge', '1.2'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['charge', '1.2', 'Charge'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertCount(1, $manifest->upstream);
        self::assertSame(['68ae87069174686533a9badef27c02ddfb976384a1f456ec08103a1b2ad51fe8', 40254], [$manifest->upstream[0]->sha256, $manifest->upstream[0]->bytes]);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Charge SRD 1.2', Licence::CcBy40, 'René-Pier Deshaies-Gélinas, Fari RPGs'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://farirpgs.itch.io/charge-srd', $source->url?->toString());
        self::assertStringContainsString('René-Pier Deshaies-Gélinas', $source->attribution);
        self::assertStringContainsString('https://creativecommons.org/licenses/by/4.0/', $source->attribution);
        self::assertStringContainsString('Blades in the Dark', $source->attribution);
        self::assertStringContainsString('John Harper', $source->attribution);
        self::assertStringContainsString('http://creativecommons.org/licenses/by/3.0/', $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfTheSource(): void
    {
        $system = $this->system();
        $terms = ['action' => 12, 'detail' => 3, 'risk' => 3, 'effect' => 3, 'outcome' => 4, 'boost' => 2, 'teamwork' => 3, 'consequence' => 5];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfTheSource(): void
    {
        $system = $this->system();

        self::assertCount(0, $system->attributes());
        self::assertSame(['2d6kl1', '1d6', '2d6kh1', '3d6kh1', '4d6kh1'], array_map(static fn (DiceExpression $dice): string => $dice->notation, $system->diceExpressions()));
        self::assertSame(['bad' => 1, 'partial' => 4, 'full' => 6], $this->bands($system->difficulty('outcome')));
        self::assertSame(['suffered' => 1, 'reduced' => 4, 'avoided' => 6], $this->bands($system->difficulty('determination')));
        self::assertSame(['high' => 1, 'moderate' => 4, 'low' => 6], $this->bands($system->difficulty('mission')));
        self::assertSame(['low' => 1, 'moderate' => 2, 'high' => 3], $system->difficulty('consequence-rating')->numbers);
        self::assertSame(['starting' => 2, 'gain' => ['partial' => 1, 'full' => 2, 'critical' => 3], 'push' => 2, 'assist' => 1, 'flashback' => ['minimum' => 0, 'maximum' => 2]], $system->difficulty('momentum')->numbers);
        self::assertSame(['sizes' => [4, 6, 8], 'progress' => ['limited' => 1, 'standard' => 2, 'great' => 3], 'danger' => ['low' => 1, 'moderate' => 2, 'high' => 3], 'stress' => 4], $system->difficulty('clock')->numbers);
        self::assertSame(['action-dots' => 7, 'starting-action-maximum' => 2, 'bonus-dice-maximum' => 2], $system->difficulty('character')->numbers);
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
        self::assertStringContainsString('https://creativecommons.org/licenses/by/3.0/', (string) file_get_contents($this->root.'/LICENSE'));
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

    /**
     * @return array<string, ?int>
     */
    private function bands(Difficulty $difficulty): array
    {
        return array_combine($difficulty->bandKeys(), array_map(static fn (DifficultyBand $band): ?int => $band->number, $difficulty->bands));
    }
}
