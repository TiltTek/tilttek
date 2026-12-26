<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLogBundle\Infrastructure\Twig\KitComponents;
use Tilttek\PlayLogBundle\Infrastructure\Twig\PlayLogExtension;

#[CoversClass(KitComponents::class)]
#[CoversClass(PlayLogExtension::class)]
final class PlayLogExtensionTest extends TestCase
{
    public function testAComponentIsNamedAfterItsDirectory(): void
    {
        foreach (['' => 'Alert:Title', '/' => 'Alert:Title', 'ui' => 'ui:Alert:Title', '/design/ui/' => 'design:ui:Alert:Title'] as $directory => $name) {
            self::assertSame($name, new PlayLogExtension(new KitComponents($directory))->kit('Alert:Title'));
        }

        self::assertSame('Button', new KitComponents()->name('Button'));
    }
}
