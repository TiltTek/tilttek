<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\LarpCrafting\CardCheck;
use Tilttek\LarpCrafting\CardSigner;
use Tilttek\LarpCrafting\Crockford;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;
use Tilttek\LarpCrafting\ItemCard;
use Tilttek\LarpCrafting\ItemCards;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\JobState;
use Tilttek\LarpCrafting\Text;

#[CoversClass(ItemCards::class)]
#[CoversClass(ItemCard::class)]
#[CoversClass(CardSigner::class)]
#[CoversClass(CardCheck::class)]
#[CoversClass(Crockford::class)]
#[CoversClass(Text::class)]
final class ItemCardsTest extends TestCase
{
    private const string SECRET = 'a secret of the game, 32 bytes!!';

    public function testAFinishedCraftPrintsOneCardPerItemGiven(): void
    {
        $expires = new DateTimeImmutable('2027-07-16 18:00:00 UTC');
        $cards = new ItemCards(new CardSigner(self::SECRET))->issue($this->finished([new ItemQuantity('iron-sword', 2), new ItemQuantity('potion')]), ['iron-sword' => ['metal', 'weapon']], $expires);

        self::assertCount(3, $cards);
        self::assertSame(['iron-sword', 'iron-sword', 'potion'], array_map(static fn (ItemCard $card): string => $card->item, $cards));
        self::assertSame(['metal', 'weapon'], $cards[0]->tags);
        self::assertSame([], $cards[2]->tags);
        self::assertSame('k1', $cards[0]->craft);
        self::assertSame($expires, $cards[0]->expiresAt);
        self::assertSame(Crockford::encode(hash('sha256', "k1\niron-sword\n1", true)), $cards[0]->serial);
        self::assertSame(Crockford::encode(hash('sha256', "k1\niron-sword\n2", true)), $cards[1]->serial);
        self::assertSame(Crockford::encode(hash('sha256', "k1\npotion\n1", true)), $cards[2]->serial);
        self::assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{12}$/', $cards[0]->code);
        self::assertNotSame($cards[0]->code, $cards[1]->code);
        self::assertEquals($cards, new ItemCards(new CardSigner(self::SECRET))->issue($this->finished([new ItemQuantity('iron-sword', 2), new ItemQuantity('potion')]), ['iron-sword' => ['metal', 'weapon']], $expires));

        $signer = new CardSigner(self::SECRET);

        foreach ($cards as $card) {
            self::assertSame(CardCheck::Valid, $signer->check($card->serial, $card->item, $card->expiresAt, $card->code, new DateTimeImmutable('2027-07-15 12:00:00 UTC')));
        }
    }

    public function testTheCodeIsTheFirst60BitsOfAnHmacUnderAKeyDerivedFromTheSecret(): void
    {
        $serial = '0123456789AB';
        $key = hash_hkdf('sha256', self::SECRET, 32, 'tilttek/larp-crafting item card');

        self::assertSame(Crockford::encode(hash_hmac('sha256', "0123456789AB\npotion\n", $key, true)), new CardSigner(self::SECRET)->sign($serial, 'potion'));
        self::assertSame(Crockford::encode(hash_hmac('sha256', "0123456789AB\npotion\n1800000000", $key, true)), new CardSigner(self::SECRET)->sign($serial, 'potion', new DateTimeImmutable('@1800000000')));
    }

    public function testACheckTellsGenuineExpiredOrNot(): void
    {
        $signer = new CardSigner(self::SECRET);
        $expires = new DateTimeImmutable('2027-07-16 18:00:00 UTC');
        $code = $signer->sign('0123456789AB', 'potion', $expires);
        $before = new DateTimeImmutable('2027-07-16 17:59:59 UTC');

        self::assertSame(CardCheck::Valid, $signer->check('0123456789AB', 'potion', $expires, $code, $before));
        self::assertTrue($signer->check('0123456789AB', 'potion', $expires, $code, $before)->isValid());
        self::assertSame(CardCheck::Expired, $signer->check('0123456789AB', 'potion', $expires, $code, $expires));
        self::assertFalse(CardCheck::Expired->isValid());
        self::assertFalse(CardCheck::Invalid->isValid());
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AC', 'potion', $expires, $code, $before));
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AB', 'poison', $expires, $code, $before));
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AB', 'potion', $expires->modify('+1 day'), $code, $before));
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AB', 'potion', null, $code, $before));
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AB', 'Potion', $expires, $code, $before));
        self::assertSame(CardCheck::Invalid, $signer->check('0123456789AB', 'potion', $expires, 'short', $before));
        self::assertSame(CardCheck::Invalid, $signer->check('short', 'potion', $expires, $code, $before));
        self::assertSame(CardCheck::Valid, $signer->check('0123456789AB', 'potion', null, $signer->sign('0123456789AB', 'potion'), new DateTimeImmutable('2100-01-01')));
    }

    public function testACodeTypedBackIsForgiven(): void
    {
        $signer = new CardSigner(self::SECRET);
        $code = $signer->sign('0123456789AB', 'potion');
        $now = new DateTimeImmutable();
        $typed = strtolower(substr($code, 0, 4).'-'.substr($code, 4, 4).' '.substr($code, 8));

        self::assertSame(CardCheck::Valid, $signer->check('0123-4567 89ab', 'potion', null, $typed, $now));
        self::assertSame(CardCheck::Valid, $signer->check('O123456789AB', 'potion', null, $code, $now));
        self::assertSame('0110ABCDEFGH', Crockford::normalize('oILO abcd-efgh'));
        self::assertNull(Crockford::normalize('0123456789AU'));
        self::assertNull(Crockford::normalize('0123456789ABC'));
        self::assertNull(Crockford::normalize('0123456789A'));
        self::assertNull(Crockford::normalize("0123456789AB\n"));
    }

    public function testCardsSignedUnderPreviousSecretsStillCheck(): void
    {
        $old = new CardSigner(str_repeat('o', 32));
        $code = $old->sign('0123456789AB', 'potion');
        $now = new DateTimeImmutable();
        $previous = [str_repeat('a', 32), str_repeat('b', 32), str_repeat('c', 32), str_repeat('o', 32)];

        self::assertSame(CardCheck::Valid, new CardSigner(self::SECRET, $previous)->check('0123456789AB', 'potion', null, $code, $now));
        self::assertSame(CardCheck::Invalid, new CardSigner(self::SECRET, [str_repeat('o', 32).'!'])->check('0123456789AB', 'potion', null, $code, $now));
        self::assertNotSame($code, new CardSigner(self::SECRET, $previous)->sign('0123456789AB', 'potion'));
        self::assertSame(CardCheck::Valid, new CardSigner(str_repeat('o', 32), [self::SECRET])->check('0123456789AB', 'potion', null, $code, $now));

        $this->expectExceptionObject(InvalidLarpCrafting::because('At most 4 previous secrets are accepted; 5 were given.'));
        new CardSigner(self::SECRET, [...$previous, str_repeat('d', 32)]);
    }

    public function testASecretIsAtLeast32Bytes(): void
    {
        foreach ([[str_repeat('s', 31), []], [self::SECRET, [str_repeat('s', 31)]]] as [$secret, $previous]) {
            try {
                new CardSigner($secret, $previous);
                self::fail('A short secret is refused.');
            } catch (InvalidLarpCrafting $invalid) {
                self::assertSame('A secret of the item cards is at least 32 bytes.', $invalid->getMessage());
            }
        }
    }

    public function testASerialOrAnItemOutOfItsShapeIsNotSigned(): void
    {
        $signer = new CardSigner(self::SECRET);

        foreach (['0123-456789AB', '0123456789ab', 'O123456789AB', '0123456789A'] as $serial) {
            try {
                $signer->sign($serial, 'potion');
                self::fail('A serial out of its shape is refused.');
            } catch (InvalidLarpCrafting $invalid) {
                self::assertSame("A serial number is 12 characters of Crockford's base 32.", $invalid->getMessage());
            }
        }

        $this->expectException(InvalidLarpCrafting::class);
        $signer->sign('0123456789AB', 'Potion');
    }

    public function testCrockfordEncodesTheFirst60Bits(): void
    {
        self::assertSame('000000000000', Crockford::encode(str_repeat("\0", 32)));
        self::assertSame('ZZZZZZZZZZZZ', Crockford::encode(str_repeat("\xFF", 32)));
        self::assertSame('ZZZZZZZZZZZZ', Crockford::encode(str_repeat("\xFF", 7)."\xF0"));
        self::assertSame('ZZZZZZZZZZZY', Crockford::encode(str_repeat("\xFF", 7)."\xE0"));
        self::assertSame('0123456789AB', Crockford::encode("\x00\x44\x32\x14\xc7\x42\x54\xb6"));
    }

    public function testOnlyAFinishedCraftPrintsCards(): void
    {
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');
        $running = new Job('k1', ResourceReference::of('character', '7'), 'iron-sword', 1, JobState::Running, [], [], [], [new ItemQuantity('iron-sword')], $at, $at->modify('+30 minutes'));

        $this->expectExceptionObject(LarpCraftRefused::because('The craft "k1" gives its cards once finished; it is running.'));
        new ItemCards(new CardSigner(self::SECRET))->issue($running);
    }

    public function testACraftPrints1000CardsAtMost(): void
    {
        $cards = new ItemCards(new CardSigner(self::SECRET));
        self::assertCount(1000, $cards->issue($this->finished([new ItemQuantity('arrow', 999), new ItemQuantity('bow')])));

        $this->expectExceptionObject(LarpCraftRefused::because('A craft prints at most 1000 cards; "k1" gave 1001 items.'));
        $cards->issue($this->finished([new ItemQuantity('arrow', 999), new ItemQuantity('bow', 2)]));
    }

    public function testACardPrints16TagsAtMostEachACode(): void
    {
        $cards = new ItemCards(new CardSigner(self::SECRET));
        $tags = array_map(static fn (int $i): string => 'tag-'.$i, range(1, 16));
        self::assertSame($tags, $cards->issue($this->finished([new ItemQuantity('potion')]), ['potion' => $tags])[0]->tags);

        try {
            $cards->issue($this->finished([new ItemQuantity('potion')]), ['potion' => ['Bad']]);
            self::fail('A tag out of its shape is refused.');
        } catch (InvalidLarpCrafting $invalidLarpCrafting) {
            self::assertStringStartsWith('The code of a tag is', $invalidLarpCrafting->getMessage());
        }

        $this->expectExceptionObject(InvalidLarpCrafting::because('A card prints at most 16 tags; "potion" has 17.'));
        $cards->issue($this->finished([new ItemQuantity('potion')]), ['potion' => [...$tags, 'tag-17']]);
    }

    /**
     * @param list<ItemQuantity> $produced
     */
    private function finished(array $produced): Job
    {
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');

        return new Job('k1', ResourceReference::of('character', '7'), 'iron-sword', 1, JobState::Finished, [], [], [], $produced, $at, $at, $at);
    }
}
