<?php

declare(strict_types=1);

namespace Tilttek\RpgDataFateCore\Tests\Unit;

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
final class FateCorePackageTest extends TestCase
{
    private const string NAME = 'tilttek/rpg-data-fate-core';

    private const string ATTRIBUTION = 'This work is based on Fate Core System and Fate Accelerated Edition (found at http://www.faterpg.com/), products of Evil Hat Productions, LLC, developed, authored, and edited by Leonard Balsera, Brian Engard, Jeremy Keller, Ryan Macklin, Mike Olson, Clark Valentine, Amanda Valentine, Fred Hicks, and Rob Donoghue, and licensed for our use under the Creative Commons Attribution 3.0 Unported license (http://creativecommons.org/licenses/by/3.0/).';

    private string $root;

    protected function setUp(): void
    {
        $this->root = \dirname(__DIR__, 2);
    }

    public function testThePackageLoadsThroughTheInstalledDataPackages(): void
    {
        $packages = new InstalledDataPackages(installed: [self::NAME => $this->root]);

        self::assertSame([self::NAME], $packages->names());
        self::assertSame(['fate-core'], array_map(static fn (GameSystem $system): string => $system->key, $packages->systems()->all()));
        self::assertEquals(new DataPackageReader()->load($this->root), $packages->load(self::NAME));
    }

    public function testTheSystemIsTheOneOfTheManifest(): void
    {
        $reader = new DataPackageReader();
        $manifest = $reader->manifest($this->root);
        $system = $reader->load($this->root);

        self::assertSame([self::NAME, 'fate-core', '2013'], [$manifest->name, $manifest->system, $manifest->version]);
        self::assertSame(['fate-core', '2013', 'Fate Core System'], [$system->key, $system->version, $system->names->in('en')]);
        self::assertSame(['system.json' => hash_file('sha256', $this->root.'/system.json')], $manifest->documents);
    }

    public function testEveryRecordCarriesTheSourceAndItsAttribution(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $source = $system->provenance;

        self::assertSame(['Fate Core System and Fate Accelerated Edition', Licence::CcBy30, self::ATTRIBUTION, 'Evil Hat Productions, LLC'], [$source->title, $source->licence, $source->attribution, $source->author]);
        self::assertSame('https://fate-srd.com/official-licensing-fate', $source->url?->toString());
        self::assertSame([$source], $system->provenances());
    }

    public function testTheRecordsAreThoseOfTheSource(): void
    {
        $system = new DataPackageReader()->load($this->root);
        $terms = ['skill' => [18, 'skill.athletics', 'skill.will'], 'approach' => [6, 'approach.careful', 'approach.sneaky'], 'ladder' => [11, 'ladder.legendary', 'ladder.terrible']];

        self::assertSame([], array_map(static fn (Attribute $attribute): string => $attribute->key, $system->attributes()));

        self::assertSame(array_keys($terms), $system->categories());

        foreach ($terms as $category => [$count, $first, $last]) {
            $records = $system->terms($category);

            self::assertCount($count, $records, $category);
            self::assertSame([$first, $last], [$records[0]->key, $records[$count - 1]->key], $category);
        }

        self::assertSame(['fate-roll' => '4dF'], array_combine(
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

        self::assertSame([], $difficulties);
        self::assertSame([], $system->partyRoles());
    }

    public function testThePublishersFileIsNamedByItsDigest(): void
    {
        $upstream = new DataPackageReader()->manifest($this->root)->upstream;

        self::assertCount(1, $upstream);
        self::assertSame(
            ['Fate SRDs under CC BY, archive of HTML files', 'https://fate-srd.com/downloads/CC-BY-SRDs.zip', '24b5bbdfed0a87ea17837428df72bf4e9a1784c1a8f3e683030e7ddee9ea2134', 920452, 'en'],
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

        self::assertStringContainsString((string) Licence::CcBy30->url(), (string) file_get_contents($this->root.'/LICENSE'));
    }

    public function testTheComposerPackageCarriesTheLicenceOfTheMaterial(): void
    {
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 8, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertSame(
            [self::NAME, Licence::CcBy30->value, InstalledDataPackages::TYPE, ['tilttek/rpg-systems' => '^0.1.1@dev']],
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
