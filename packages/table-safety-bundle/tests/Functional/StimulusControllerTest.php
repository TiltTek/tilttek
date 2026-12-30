<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\TableSafetyBundle\Tests\Functional\App\AssetsKernel;
use Tilttek\TableSafetyBundle\TilttekTableSafetyBundle;

/**
 * The controller as StimulusBundle loads it with AssetMapper after the installation; the kernel of the other functional
 * tests boots without them.
 */
#[CoversClass(TilttekTableSafetyBundle::class)]
final class StimulusControllerTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return AssetsKernel::class;
    }

    public function testTheControllerIsLoadedUnderTheNameThePagesGiveIt(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel();
        $mapper = self::getContainer()->get('asset_mapper');
        self::assertInstanceOf(AssetMapperInterface::class, $mapper);

        self::assertStringContainsString("controller = 'tilttek--table-safety--signals'", (string) file_get_contents(__DIR__.'/../../templates/_signals.html.twig'));
        self::assertStringContainsString('"tilttek--table-safety--signals"', (string) $mapper->getAsset('@symfony/stimulus-bundle/controllers.js')?->content);
    }
}
