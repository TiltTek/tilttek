<?php

declare(strict_types=1);

namespace Tilttek\RpgDataSrd52\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\DiceExpression;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Package\DataPackageReader;
use Tilttek\RpgSystems\Package\InstalledDataPackages;
use Tilttek\RpgSystems\RuleVariant;

/**
 * The package as an application installs it: read back by tilttek/rpg-systems with its strict reader, its records as
 * the publisher's file gives them, and the attribution its licence asks for wherever the material goes.
 *
 * A data package has no code of its own: the classes of tilttek/rpg-systems it runs are covered by the tests of that
 * package, and lie outside the sources the mutation testing of this monorepo measures.
 */
#[CoversNothing]
final class SrdFiveTwoPackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-srd-5.2';

    private const string ATTRIBUTION = 'This work includes material from the System Reference Document 5.2.1 (“SRD 5.2.1”) by Wizards of the Coast LLC, available at https://www.dndbeyond.com/srd. The SRD 5.2.1 is licensed under the Creative Commons Attribution 4.0 International License, available at https://creativecommons.org/licenses/by/4.0/legalcode.';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['srd-5.2'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $reader = new DataPackageReader();
        $manifest = $reader->manifest($this->root);
        $system = $reader->load($this->root);

        self::assertSame([self::NAME, 'srd-5.2', '5.2.1'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['srd-5.2', '5.2.1', 'System Reference Document 5.2'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $source = $system->provenance;

        self::assertSame(['System Reference Document 5.2.1', Licence::CcBy40, self::ATTRIBUTION, 'Wizards of the Coast LLC'], [$source->title, $source->licence, $source->attribution, $source->author]);
        self::assertSame('https://www.dndbeyond.com/srd', $source->url?->toString());
        self::assertSame([$source], $system->provenances());
    }

    public function testTheRecordsAreThoseOfTheSource(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $terms = ['skill' => [18, 'skill.acrobatics', 'skill.survival'], 'condition' => [15, 'condition.blinded', 'condition.unconscious'], 'damage-type' => [13, 'damage-type.acid', 'damage-type.thunder'], 'magic-school' => [8, 'magic-school.abjuration', 'magic-school.transmutation']];

        self::assertSame(['str', 'dex', 'con', 'int', 'wis', 'cha'], array_map(static fn (Attribute $attribute): string => $attribute->key, $system->attributes()));

        foreach ($system->attributes() as $attribute) {
            self::assertSame([1, 30], [$attribute->minimum, $attribute->maximum], $attribute->key);
        }

        self::assertSame(array_keys($terms), $system->categories());

        foreach ($terms as $category => [$count, $first, $last]) {
            $records = $system->terms($category);

            self::assertCount($count, $records, $category);
            self::assertSame([$first, $last], [$records[0]->key, $records[$count - 1]->key], $category);
        }

        self::assertSame(['d20-test' => '1d20', 'advantage' => '2d20kh1', 'disadvantage' => '2d20kl1'], array_combine(
            array_map(static fn (DiceExpression $expression): string => $expression->key, $system->diceExpressions()),
            array_map(static fn (DiceExpression $expression): string => $expression->notation, $system->diceExpressions()),
        ));
        self::assertSame([], array_map(static fn (RuleVariant $variant): string => $variant->key, $system->variants()));

        $difficulties = [];

        foreach ($system->difficulties() as $difficulty) {
            $bands = [];

            foreach ($difficulty->bands as $band) {
                $bands[$band->key] = $band->number;
            }

            $difficulties[$difficulty->key] = [$difficulty->method, $bands];
        }

        self::assertSame(['check' => ['check', ['very-easy' => 5, 'easy' => 10, 'medium' => 15, 'hard' => 20, 'very-hard' => 25, 'nearly-impossible' => 30]], 'encounter' => ['budget', ['low' => null, 'moderate' => null, 'high' => null]]], $difficulties);
        self::assertSame([], $system->partyRoles());
    }

    public function testThePublishersFileIsNamedByItsDigest(): void
    {
        $upstream = new DataPackageReader()->manifest($this->root)->upstream;

        self::assertCount(1, $upstream);
        self::assertSame(
            ['SRD 5.2.1, English', 'https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf', '8974902d109d6e63672d7c490bde9ccf052410503d9cfa768237154fbc5e3d87', 6031375, 'en'],
            [$upstream[0]->title, $upstream[0]->url->toString(), $upstream[0]->sha256, $upstream[0]->bytes, $upstream[0]->locale],
        );
    }

    public function testTheAttributionGoesWithTheMaterial(): void
    {
        $system = new DataPackageReader()->load($this->root);

        self::assertSame(new AttributionRenderer()->text($system, all: true)."\n", file_get_contents($this->root.'/ATTRIBUTION.txt'));
        self::assertStringStartsWith(self::ATTRIBUTION.' (', (string) file_get_contents($this->root.'/ATTRIBUTION.txt'));

        foreach (['LICENSE', 'README.md'] as $file) {
            self::assertStringContainsString(self::ATTRIBUTION, (string) file_get_contents($this->root.'/'.$file), $file);
        }

        self::assertStringContainsString((string) Licence::CcBy40->url(), (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterial(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, Licence::CcBy40->value, InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.1.1@dev']],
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
