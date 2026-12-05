<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Unit\Donation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpEconomy\Donation\Identifier;
use Tilttek\LarpEconomy\Donation\Need;
use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;
use Tilttek\Points\Exception\InvalidPoints;

#[CoversClass(Need::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(InvalidLarpEconomy::class)]
final class NeedTest extends TestCase
{
    public function testANeedIsWrittenAndReadBack(): void
    {
        $need = new Need('ribbons', 'Red ribbons for the banner', 6, 2, 'xp');
        $written = ['id' => 'ribbons', 'label' => 'Red ribbons for the banner', 'quantity' => 6, 'points_per_unit' => 2, 'currency' => 'xp', 'closed' => false];

        self::assertSame($written, $need->toArray());
        self::assertEquals($need, Need::fromArray($written));
        self::assertNull(new Need('candles', 'Candles', 1, 0)->currency);
        self::assertFalse(new Need('candles', 'Candles', 1, 0)->closed);
    }

    public function testAClosedNeedKeepsTheRest(): void
    {
        $closed = new Need('ribbons', 'Ribbons', 6, 2, 'xp')->close();

        self::assertSame(['id' => 'ribbons', 'label' => 'Ribbons', 'quantity' => 6, 'points_per_unit' => 2, 'currency' => 'xp', 'closed' => true], $closed->toArray());
        self::assertEquals($closed, Need::fromArray($closed->toArray()));
    }

    public function testTheBoundsAreAccepted(): void
    {
        $need = new Need(str_repeat('a', 64), str_repeat('é', 200), 10_000, 1_000_000);

        self::assertSame(10_000, $need->quantity);
        self::assertSame(1_000_000, $need->pointsPerUnit);
        self::assertSame(1, new Need('0-a_b.c', 'x', 1, 0)->quantity);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidNeeds(): iterable
    {
        $need = ['id' => 'ribbons', 'label' => 'Ribbons', 'quantity' => 6, 'points_per_unit' => 2, 'currency' => null, 'closed' => false];
        $shape = 'A need is read from its "id", "label", "quantity", "points_per_unit", "currency" and "closed", nothing else.';

        yield 'a bad identifier' => [['id' => 'Ribbons'] + $need, '"Ribbons" is not the identifier of a need: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter or a digit.'];
        yield 'an identifier too long' => [['id' => str_repeat('a', 65)] + $need, 'is not the identifier of a need'];
        yield 'an identifier with a colon' => [['id' => 'a:b'] + $need, 'is not the identifier of a need'];
        yield 'an identifier with a trailing line' => [['id' => "a\n"] + $need, 'is not the identifier of a need'];
        yield 'a blank label' => [['label' => '   '] + $need, 'The label of a need is 1 to 200 characters of UTF-8 text without control characters.'];
        yield 'an empty label' => [['label' => ''] + $need, 'The label of a need is 1 to 200 characters'];
        yield 'a label too long' => [['label' => str_repeat('a', 201)] + $need, 'The label of a need is 1 to 200 characters'];
        yield 'a label with a line' => [['label' => "Red\nribbons"] + $need, 'The label of a need is 1 to 200 characters'];
        yield 'a label ending with a line' => [['label' => "Ribbons\n"] + $need, 'The label of a need is 1 to 200 characters'];
        yield 'a label not UTF-8' => [['label' => "Ruban\xE9"] + $need, 'The label of a need is 1 to 200 characters'];
        yield 'no unit' => [['quantity' => 0] + $need, 'A need asks for 1 to 10000 units; "ribbons" asks for 0.'];
        yield 'too many units' => [['quantity' => 10_001] + $need, 'A need asks for 1 to 10000 units; "ribbons" asks for 10001.'];
        yield 'negative points' => [['points_per_unit' => -1] + $need, 'A unit earns 0 to 1000000 points; "ribbons" offers -1.'];
        yield 'too many points' => [['points_per_unit' => 1_000_001] + $need, 'A unit earns 0 to 1000000 points; "ribbons" offers 1000001.'];
        yield 'a bad currency' => [['currency' => 'XP'] + $need, '"XP" is not a currency code'];
        yield 'an id not a text' => [['id' => 1] + $need, $shape];
        yield 'a label not a text' => [['label' => 1] + $need, $shape];
        yield 'a quantity not a whole number' => [['quantity' => '6'] + $need, $shape];
        yield 'points not a whole number' => [['points_per_unit' => 2.0] + $need, $shape];
        yield 'a currency not a text' => [['currency' => 1] + $need, $shape];
        yield 'closed not a flag' => [['closed' => 0] + $need, $shape];
        yield 'no closed' => [array_diff_key($need, ['closed' => true]), $shape];
        yield 'an extra key' => [$need + ['donors' => []], $shape];
        yield 'a missing key replaced' => [array_diff_key($need, ['currency' => true]) + ['donors' => null], $shape];
    }

    /**
     * @param array<mixed> $need
     */
    #[DataProvider('invalidNeeds')]
    public function testAnInvalidNeedIsRefused(array $need, string $message): void
    {
        $this->expectException(InvalidLarpEconomy::class);
        $this->expectExceptionMessageIsOrContains($message);

        Need::fromArray($need);
    }

    public function testTheRefusalOfTheCurrencyIsKept(): void
    {
        try {
            new Need('ribbons', 'Ribbons', 6, 2, 'XP');
            self::fail('The currency was accepted.');
        } catch (InvalidLarpEconomy $invalidLarpEconomy) {
            self::assertInstanceOf(InvalidPoints::class, $invalidLarpEconomy->getPrevious());
        }
    }
}
