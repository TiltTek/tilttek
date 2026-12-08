<?php

declare(strict_types=1);

namespace Tilttek\RpgDataPf2e\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\DiceExpression;
use Tilttek\RpgSystems\Difficulty;
use Tilttek\RpgSystems\DifficultyBand;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Import\Importer;
use Tilttek\RpgSystems\Import\ImportProfile;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\InstalledDataPackages;
use Tilttek\RpgSystems\RuleVariant;

/**
 * The package as an application installs it: read back by tilttek/rpg-systems with its strict reader, its records
 * those of the import profile, and the notices the ORC License asks for wherever the material goes.
 *
 * A data package has no code of its own: the classes of tilttek/rpg-systems it runs are covered by the tests of that
 * package, and lie outside the sources the mutation testing of this monorepo measures.
 */
#[CoversNothing]
final class PathfinderSecondEditionPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-pf2e';

    private const string ORC_NOTICE = 'This product is licensed under the ORC License located at the Library of Congress at TX 9-307-067 and available online at various locations including https://paizo.com/orclicense and others. All warranties are disclaimed as set forth therein.';

    private const string PLAYER_CORE = 'Pathfinder Player Core © 2023 Paizo Inc., Designed by Logan Bonner, Jason Bulmahn, Stephen Radney-MacFarland, and Mark Seifter.';

    private const string GM_CORE = 'Pathfinder GM Core © 2023 Paizo Inc., Designed by Logan Bonner and Mark Seifter.';

    private const string CREDIT = 'If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-pf2e © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['pf2e'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $reader = new DataPackageReader();
        $manifest = $reader->manifest($this->root);
        $system = $reader->load($this->root);

        self::assertSame([self::NAME, 'pf2e', '2023'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['pf2e', '2023', 'Pathfinder Second Edition'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
        self::assertSame([], $manifest->upstream);
    }

    public function testEveryRecordCarriesTheSourceAndTheOrcNotice(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $source = $system->provenance;

        self::assertSame(['Pathfinder Player Core and Pathfinder GM Core', Licence::Orc, 'Paizo Inc.'], [$source->title, $source->licence, $source->author]);
        self::assertSame('https://paizo.com/pathfinder', $source->url?->toString());
        self::assertStringStartsWith(self::ORC_NOTICE.' This product is based on the following Licensed Material: '.self::PLAYER_CORE.' Authors: ', $source->attribution);
        self::assertStringContainsString(' '.self::GM_CORE.' Authors: ', $source->attribution);
        self::assertStringEndsWith('and Linda Zayas-Palmer.', $source->attribution);
        self::assertSame([$source], $system->provenances());
    }

    public function testTheRecordsAreThoseOfTheImportProfile(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $profile = ImportProfile::pathfinder2e()->withVersion('2023');

        self::assertSame([], $system->attributes());
        self::assertSame([], $system->terms());
        self::assertSame([], $system->partyRoles());
        self::assertSame(['check' => '1d20', 'fortune' => '2d20kh1', 'misfortune' => '2d20kl1'], array_combine(
            array_map(static fn (DiceExpression $expression): string => $expression->key, $system->diceExpressions()),
            array_map(static fn (DiceExpression $expression): string => $expression->notation, $system->diceExpressions()),
        ));
        self::assertSame(
            ['automatic-bonus-progression' => 'Automatic Bonus Progression', 'dual-class' => 'Dual-Class Characters', 'free-archetype' => 'Free Archetype', 'proficiency-without-level' => 'Proficiency Without Level'],
            array_combine(
                array_map(static fn (RuleVariant $variant): string => $variant->key, $system->variants()),
                array_map(static fn (RuleVariant $variant): ?string => $variant->names->in('en'), $system->variants()),
            ),
        );
        self::assertEquals(new Importer()->import($profile, [], $system->provenance), $system);
    }

    public function testTheDifficultyNumbersAreThoseOfTheGmCore(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $bands = static fn (Difficulty $difficulty): array => array_combine($difficulty->bandKeys(), array_map(static fn (DifficultyBand $band): ?int => $band->number, $difficulty->bands));

        self::assertSame(['simple' => 'check', 'level' => 'level-dc', 'encounter' => 'level'], array_combine(
            array_map(static fn (Difficulty $difficulty): string => $difficulty->key, $system->difficulties()),
            array_map(static fn (Difficulty $difficulty): ?string => $difficulty->method, $system->difficulties()),
        ));
        self::assertSame(['untrained' => 10, 'trained' => 15, 'expert' => 20, 'master' => 30, 'legendary' => 40], $bands($system->difficulty('simple')));

        $level = $system->difficulty('level');
        self::assertSame(['incredibly-easy' => -10, 'very-easy' => -5, 'easy' => -2, 'hard' => 2, 'very-hard' => 5, 'incredibly-hard' => 10], $bands($level));
        self::assertSame([14, 15, 16, 18, 19, 20, 22, 23, 24, 26, 27, 28, 30, 31, 32, 34, 35, 36, 38, 39, 40, 42, 44, 46, 48, 50], $level->number('levels'));

        $encounter = $system->difficulty('encounter');
        self::assertSame(['trivial' => null, 'low' => null, 'moderate' => null, 'severe' => null, 'extreme' => null], $bands($encounter));
        self::assertSame(4, $encounter->number('party-size'));
        self::assertSame(['trivial' => 40, 'low' => 60, 'moderate' => 80, 'severe' => 120, 'extreme' => 160], $encounter->number('budgets'));
        self::assertSame(['trivial' => 10, 'low' => 15, 'moderate' => 20, 'severe' => 30, 'extreme' => 40], $encounter->number('adjustments'));
        self::assertSame([-4 => 10, -3 => 15, -2 => 20, -1 => 30, 0 => 40, 1 => 60, 2 => 80, 3 => 120, 4 => 160], $encounter->number('costs'));
    }

    public function testTheNoticesGoWithTheMaterial(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $attribution = $system->provenance->attribution;

        self::assertSame(new AttributionRenderer()->text($system, all: true)."\n", file_get_contents($this->root.'/ATTRIBUTION.txt'));
        self::assertStringStartsWith(self::ORC_NOTICE, (string) file_get_contents($this->root.'/ATTRIBUTION.txt'));

        foreach (['LICENSE', 'README.md'] as $file) {
            $text = (string) file_get_contents($this->root.'/'.$file);

            self::assertStringContainsString(self::ORC_NOTICE, $text, $file);
            self::assertStringContainsString(substr($attribution, \strlen(self::ORC_NOTICE) + 1), $text, $file);
            self::assertStringContainsString(self::CREDIT, $text, $file);
            self::assertStringContainsString('This package holds no Reserved Material of its own.', $text, $file);
            self::assertStringContainsString("Expressly Designated Licensed Material\n\nNone.", $text, $file);
        }

        self::assertStringContainsString((string) Licence::Orc->url(), (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterial(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, 'LicenseRef-ORC', InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.1.1@dev']],
            [$composer['name'] ?? null, $composer['license'] ?? null, $composer['type'] ?? null, $composer['require'] ?? null],
        );
    }

    public function testThePackageInstallsOnItsOwnWithItsDevelopmentDependencies(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(['dev', true], [$composer['minimum-stability'] ?? null, $composer['prefer-stable'] ?? null]);
    }

    public function testTheLicenceAndTheReadmeNameTheHolderOfThePackaging(): void
    {
        foreach (['LICENSE', 'README.md'] as $file) {
            $text = (string) preg_replace('/\s+/', ' ', (string) file_get_contents($this->root.'/'.$file));

            self::assertStringContainsString('Philippe Gamache, doing business as Le Gnome Archiviste', $text, $file);
            self::assertStringContainsString('a Tilttek project', $text, $file);
        }
    }
}
