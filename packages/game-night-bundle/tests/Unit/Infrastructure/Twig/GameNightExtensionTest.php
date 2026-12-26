<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Infrastructure\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GameNightBundle\Infrastructure\Twig\GameNightExtension;
use Tilttek\GameNightBundle\Infrastructure\Twig\KitComponents;

#[CoversClass(KitComponents::class)]
#[CoversClass(GameNightExtension::class)]
final class GameNightExtensionTest extends TestCase
{
    public function testAComponentIsNamedAfterItsDirectory(): void
    {
        foreach (['' => 'Alert:Title', '/' => 'Alert:Title', 'ui' => 'ui:Alert:Title', '/design/ui/' => 'design:ui:Alert:Title'] as $directory => $name) {
            self::assertSame($name, new GameNightExtension(new KitComponents($directory))->kit('Alert:Title'));
        }

        self::assertSame('Button', new KitComponents()->name('Button'));
    }
}
