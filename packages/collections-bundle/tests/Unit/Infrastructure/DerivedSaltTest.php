<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\CollectionsBundle\Infrastructure\DependencyInjection\DerivedSalt;

#[CoversClass(DerivedSalt::class)]
final class DerivedSaltTest extends TestCase
{
    public function testEachDrawHasItsOwnKeyOfTheSecret(): void
    {
        self::assertSame(bin2hex(hash_hkdf('sha256', 'the secret', 32, 'tilttek_collections.loot')), DerivedSalt::of('the secret', DerivedSalt::LOOT));
        self::assertSame(bin2hex(hash_hkdf('sha256', 'the secret', 32, 'tilttek_collections.daily')), DerivedSalt::of('the secret', DerivedSalt::DAILY));
    }

    public function testAnEmptySecretIsRefused(): void
    {
        $this->expectExceptionObject(InvalidCollection::because('The salt of "tilttek_collections.loot" is derived from kernel.secret, which is empty: set APP_SECRET, or give "tilttek_collections.loot.salt" a secret of its own.'));

        DerivedSalt::of('', DerivedSalt::LOOT);
    }
}
