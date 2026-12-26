<?php

declare(strict_types=1);

namespace Tilttek\RpgDataBreathless\Tests\Unit;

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
 * The package as an application loads it, its records against the page they were read from, and its notices. It holds
 * no code.
 */
#[CoversNothing]
final class BreathlessPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-breathless';

    private const string ATTRIBUTION = 'This product is based on Breathless, published by Fari RPGs (https://farirpgs.com/), developed and authored by Rene-Pier Deshaies-Gelinas, and is licensed for use under the Open RPG Creative License.';

    private const string ORC_NOTICE = 'This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.';

    private const string CREDIT = 'If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-breathless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['breathless'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $manifest = new DataPackageReader()->manifest($this->root);
        $system = $this->system();

        self::assertSame([self::NAME, 'breathless', '2e'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['breathless', '2e', 'Breathless'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertSame([], $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = $this->system();
        $source = $system->provenance;

        self::assertSame(['Breathless SRD, second edition', Licence::Orc, 'René-Pier Deshaies-Gélinas, Fari RPGs'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://farirpgs.com/breathless/creator-kit/breathless-srd/', $source->url?->toString());
        self::assertSame(self::ATTRIBUTION.' '.self::ORC_NOTICE, $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheTermsAreThoseOfThePage(): void
    {
        $system = $this->system();
        $terms = ['skill' => 6, 'position' => 5, 'weapon' => 20, 'long-range-weapon' => 12, 'occupation' => 20, 'location' => 20];

        self::assertSame(array_keys($terms), $system->categories());
        self::assertSame(array_values($terms), array_map(static fn (string $category): int => \count($system->terms($category)), $system->categories()));
    }

    public function testTheRollsAndNumbersAreThoseOfThePage(): void
    {
        $system = $this->system();

        self::assertSame([], $system->attributes());
        self::assertSame(['1d4', '1d6', '1d8', '1d10', '1d12', '1d12'], array_map(static fn (DiceExpression $expression): string => $expression->notation, $system->diceExpressions()));

        foreach (['check', 'luck', 'loot', 'item'] as $key) {
            self::assertSame([1, 3, 5], array_values($this->bands($system->difficulty($key))), $key);
        }

        self::assertSame([4, 6, 8, 10, 12], $system->difficulty('ratings')->number('ladder'));
        self::assertSame([10, 8, 6, 4, 4, 4], $system->difficulty('ratings')->number('starting-skills'));
        self::assertSame(['vulnerable' => 5, 'consequence' => ['minimum' => 1, 'maximum' => 3], 'safe-rest' => ['minimum' => 1, 'maximum' => 3]], $system->difficulty('harm')->numbers);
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
