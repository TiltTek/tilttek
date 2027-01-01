<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\Collections;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Exception\NotFound;
use Tilttek\Collections\FixedCatalog;
use Tilttek\Collections\SetComposition;
use Tilttek\Collections\Source;
use Tilttek\Collections\Store\InMemoryCompletionStore;
use Tilttek\Collections\Store\InMemoryCopyStore;
use Tilttek\Collections\Tests\Unit\Fixture\Clock;
use Tilttek\Collections\Tests\Unit\Fixture\Kit;

#[CoversClass(SetComposition::class)]
#[CoversClass(Collections::class)]
final class SetCompositionTest extends TestCase
{
    public function testASaleGivesWhatTheSetHeldWhenItWasSold(): void
    {
        $member = Kit::ref('member:1');
        $copies = new InMemoryCopyStore();
        $sold = $this->collections($copies, Kit::definition())->composition('crew');
        self::assertSame(['set' => 'crew', 'items' => ['deckhand', 'pirate', 'captain']], $sold->toArray());
        self::assertEquals($sold, SetComposition::fromArray($sold->toArray()));

        $grown = $this->collections($copies, $this->grown());
        self::assertSame('bear', array_last($grown->composition('crew')->items));

        $given = $grown->grantComposition($member, $sold, Source::Purchase, 'order:2');
        self::assertSame(['deckhand', 'pirate', 'captain'], array_map(static fn (Copy $copy): string => $copy->item, $given));
        self::assertEquals($given, $grown->grantComposition($member, $sold, Source::Purchase, 'order:2'));
        self::assertCount(3, $this->collections($copies, $this->grown())->copiesOf($member));

        // The same keys as a set given whole: an order delivered before keeps its copies.
        self::assertCount(4, $grown->grantSet($member, 'crew', Source::Purchase, 'order:2'));
        self::assertCount(4, $grown->copiesOf($member));
    }

    public function testTheCopiesAreAcquiredWhenTheSaleSays(): void
    {
        $at = new DateTimeImmutable('2026-11-01 09:00:00 UTC');
        $collections = $this->collections(new InMemoryCopyStore(), Kit::definition());
        $given = $collections->grantComposition(Kit::ref('member:1'), new SetComposition('crew', ['pirate']), Source::Purchase, 'order:4', $at);

        self::assertEquals([$at], array_map(static fn (Copy $copy): DateTimeImmutable => $copy->acquiredAt, $given));
    }

    public function testNothingIsGivenWhenAnItemLeftTheCatalog(): void
    {
        $collections = $this->collections(new InMemoryCopyStore(), Kit::definition());

        try {
            $collections->grantComposition(Kit::ref('member:1'), new SetComposition('crew', ['deckhand', 'kraken']), Source::Purchase, 'order:3');
            self::fail('An item the catalog does not have was given.');
        } catch (NotFound) {
            self::assertSame([], $collections->copiesOf(Kit::ref('member:1')));
        }
    }

    /**
     * @param list<string> $items
     */
    #[DataProvider('refused')]
    public function testACompositionIsChecked(string $set, array $items, string $message): void
    {
        $this->expectException(InvalidCollection::class);
        $this->expectExceptionMessageIsOrContains($message);
        new SetComposition($set, $items);
    }

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no item' => ['crew', [], 'The composition of "crew" names at least one item, each once.'];
        yield 'an item twice' => ['crew', ['pirate', 'pirate'], 'The composition of "crew" names at least one item, each once.'];
        yield 'not a set code' => ['Crew', ['pirate'], '"Crew" is not a'];
        yield 'not an item code' => ['crew', ['Pirate'], '"Pirate" is not a'];
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function collections(InMemoryCopyStore $copies, array $definition): Collections
    {
        return new Collections(FixedCatalog::fromArray($definition), $copies, new InMemoryCompletionStore(), new Clock());
    }

    /**
     * @return array<string, mixed>
     */
    private function grown(): array
    {
        $definition = Kit::definition();
        $definition['items']['bear'] = [...$definition['items']['pirate'], 'sets' => ['crew']];

        return $definition;
    }
}
