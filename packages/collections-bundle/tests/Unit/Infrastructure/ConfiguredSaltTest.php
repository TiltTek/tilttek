<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\CollectionsBundle\Infrastructure\DependencyInjection\ConfiguredSalt;
use Tilttek\CollectionsBundle\Infrastructure\DependencyInjection\DerivedSalt;

#[CoversClass(ConfiguredSalt::class)]
final class ConfiguredSaltTest extends TestCase
{
    public function testASaltOf32BytesIsKept(): void
    {
        self::assertSame(str_repeat('l', 32), ConfiguredSalt::of(str_repeat('l', 32), DerivedSalt::LOOT));
    }

    #[TestWith([null, 'empty'])]
    #[TestWith(['', 'empty'])]
    #[TestWith(['lllllllllllllllllllllllllllllll', 'too short'])]
    public function testAnEmptyOrShortSaltIsRefused(?string $salt, string $reason): void
    {
        $this->expectExceptionObject(InvalidCollection::because(\sprintf('The salt of "tilttek_collections.loot" is %s: give the environment variable of "tilttek_collections.loot.salt" a secret of at least 32 bytes.', $reason)));

        ConfiguredSalt::of($salt, DerivedSalt::LOOT);
    }
}
