<?php

declare(strict_types=1);

namespace Tilttek\RpgData24xx\Tests\Unit;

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
 * The package as an application loads it, its records against the file they were read from, and its notices. It holds
 * no code.
 */
#[CoversNothing]
final class TwentyFourXxPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-24xx';

    private const string ATTRIBUTION = '24XX rules are CC BY Jason Tocci.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['24xx'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, '24xx', '1.41'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['24xx', '1.41', '24XX'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertCount(1, $manifest->upstream);
        self::assertSame(['ce6b0b8fec63efedb7e6a917c0180ae3fdc8c15b2b9b1936223b2c3170d41dd2', 10817], [$manifest->upstream[0]->sha256, $manifest->upstream[0]->bytes]);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['24XX System Reference Document 1.41', Licence::CcBy40, 'Jason Tocci'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://jasontocci.itch.io/24xx', $source->url?->toString());
        self::assertSame(self::ATTRIBUTION, $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfTheSource(): void
    {
        $system = $this->system();
        $terms = ['skill' => 17, 'specialty' => 6, 'origin' => 3, 'armor' => 3, 'cybernetic' => 7, 'tool' => 6, 'weapon' => 6, 'ship-function' => 7, 'surname' => 20, 'nickname' => 20, 'demeanor' => 20, 'ship-name' => 20];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
        self::assertSame('Dull', $system->term('demeanor.dull')->names->in('en'));
    }

    public function testTheRollsAndNumbersAreThoseOfTheSource(): void
    {
        $system = $this->system();

        self::assertSame([], $system->attributes());
        self::assertSame('{1d8, 1d6}kh1', $system->dice('skill-d8-helped')->notation);
        self::assertSame('1d4', $system->dice('skill-hindered')->notation);
        self::assertSame(['disaster' => 1, 'setback' => 3, 'success' => 5], $this->bands($system->difficulty('outcome')));
        self::assertSame(['nothing' => 1, 'suspicious' => 3, 'choice' => 5], $this->bands($system->difficulty('job-search')));
        self::assertSame(['starting' => 2, 'item' => 1, 'battle-armor' => 2, 'hardsuit' => 3, 'ship-upgrade' => 10, 'job-search-reroll' => 1], $system->difficulty('credits')->numbers);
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

        self::assertStringContainsString((string) Licence::CcBy40->url(), (string) file_get_contents($this->root.'/LICENSE'));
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
