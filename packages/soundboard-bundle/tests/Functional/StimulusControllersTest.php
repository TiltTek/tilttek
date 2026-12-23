<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\SoundboardBundle\Tests\Functional\App\AssetsKernel;
use Tilttek\SoundboardBundle\TilttekSoundboardBundle;

/**
 * The two controllers loaded by StimulusBundle with AssetMapper; the kernel of the other functional tests boots
 * without it.
 */
#[CoversClass(TilttekSoundboardBundle::class)]
final class StimulusControllersTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return AssetsKernel::class;
    }

    public function testTheControllersEnabledInControllersJsonAreLoaded(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel();
        $mapper = self::getContainer()->get('asset_mapper');
        self::assertInstanceOf(AssetMapperInterface::class, $mapper);

        $controllers = (string) $mapper->getAsset('@symfony/stimulus-bundle/controllers.js')?->content;
        self::assertStringContainsString('"tilttek--soundboard-bundle--player"', $controllers);
        self::assertStringContainsString('"tilttek--soundboard-bundle--remote"', $controllers);
    }
}
