<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\SoundboardBundle\Infrastructure\Twig\KitComponents;

#[CoversClass(KitSubdirectoryPass::class)]
#[CoversClass(KitComponents::class)]
final class KitSubdirectoryPassTest extends TestCase
{
    public function testTheSubdirectoryOfTheToolkitUnlessTheBundleSaysIt(): void
    {
        self::assertSame('ui', $this->process(null, 'ui'));
        self::assertSame('', $this->process(null, null));
        self::assertSame('', $this->process(null, false));
        self::assertSame('kit', $this->process('kit', 'ui'));

        $container = new ContainerBuilder();
        new KitSubdirectoryPass()->process($container);
        self::assertFalse($container->hasDefinition(KitComponents::class));
    }

    public function testTheNamesOfTheComponents(): void
    {
        self::assertSame('Card:Title', new KitComponents()->name('Card:Title'));
        self::assertSame('ui:Button', new KitComponents('/ui/')->name('Button'));
        self::assertSame('kit:ui:Card', new KitComponents('kit/ui')->name('Card'));
        self::assertSame(['button', 'card'], KitComponents::RECIPES);
    }

    private function process(?string $configured, string|false|null $toolkit): mixed
    {
        $container = new ContainerBuilder();
        $container->register(KitComponents::class, KitComponents::class)->setArguments([$configured]);

        if (false !== $toolkit) {
            $container->setParameter(KitSubdirectoryPass::TOOLKIT_SUBDIRECTORY, $toolkit);
        }

        new KitSubdirectoryPass()->process($container);

        return $container->getDefinition(KitComponents::class)->getArgument(0);
    }
}
