<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit;

use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\LarpEconomy\Holder;
use Tilttek\Points\Account;

#[CoversClass(Holder::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class HolderTest extends TestCase
{
    public function testACharacterHoldsTheMemberAccountOfItsSheet(): void
    {
        $holder = Holder::character(ResourceReference::of('character', '7'));

        self::assertTrue($holder->isCharacter());
        self::assertSame('member:character:7', $holder->account()->toString());
        self::assertSame('character:7', $holder->toString());
        self::assertNull($holder->npc);
        self::assertTrue(Holder::fromAccount($holder->account())->equals($holder));
        self::assertTrue(Holder::fromString('character:7')->equals($holder));
    }

    public function testAHolderTheGamePlaysHoldsARedemptionAccount(): void
    {
        $holder = Holder::npc('merchant.anna');

        self::assertFalse($holder->isCharacter());
        self::assertSame('redemption:larp-economy.npc.merchant.anna', $holder->account()->toString());
        self::assertSame('npc:merchant.anna', $holder->toString());
        self::assertNull($holder->character);
        self::assertSame('merchant.anna', Holder::fromAccount($holder->account())->npc);
        self::assertSame('merchant.anna', Holder::fromString('npc:merchant.anna')->npc);
        self::assertFalse($holder->equals(Holder::npc('bank')));
    }

    public function testACharacterIsNoReferenceOfTheKindOfTheHoldersTheGamePlays(): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('A character is a reference of another kind than "npc", which names the holders the game plays.');

        Holder::character(ResourceReference::of('npc', 'bank'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'upper case' => ['Bank'];
        yield 'a leading dot' => ['.bank'];
        yield 'a colon' => ['bank:1'];
        yield 'too long' => [str_repeat('a', 65)];
        yield 'a trailing line' => ["bank\n"];
    }

    #[DataProvider('invalidCodes')]
    public function testAnInvalidCodeIsRefused(string $code): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains('is not the code of a holder the game plays');

        Holder::npc($code);
    }

    public function testACodeIsAtMostSixtyFourCharacters(): void
    {
        self::assertSame(str_repeat('a', 64), Holder::npc(str_repeat('a', 64))->npc);
        self::assertSame('9-guild_chest.b', Holder::npc('9-guild_chest.b')->npc);
    }

    /**
     * @return iterable<string, array{Account}>
     */
    public static function accountsWithoutPurse(): iterable
    {
        yield 'the mint' => [Account::issuance('larp-economy.mint')];
        yield 'the sink' => [Account::redemption('larp-economy.sink')];
        yield 'an issuance named like a holder' => [Account::issuance('larp-economy.npc.bank')];
        yield 'expiry' => [Account::expiry()];
    }

    #[DataProvider('accountsWithoutPurse')]
    public function testAnAccountWithoutPurseHasNoHolder(Account $account): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The account "%s" holds no purse.', $account->toString()));

        Holder::fromAccount($account);
    }

    public function testAnUnreadableHolderIsRefusedWithItsCause(): void
    {
        try {
            Holder::fromString('nobody');
            self::fail('The holder was read.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidResource::class, $invalidLarpEconomy->getPrevious());
            self::assertStringContainsString('"nobody" is not a resource reference', $invalidLarpEconomy->getMessage());
        }
    }
}
