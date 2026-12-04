<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\DeckChanges;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\Flashcards\Exception\UnknownFlashcard;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;
use Tilttek\RpgSystems\Translations;

#[CoversClass(Deck::class)]
#[CoversClass(DeckChanges::class)]
#[CoversClass(UnknownFlashcard::class)]
final class DeckTest extends TestCase
{
    private function deck(): Deck
    {
        return new Deck('conditions', Material::text('Conditions', 'États'), [
            Material::card('custom/prone', category: 'condition'),
            Material::card('custom/stealth', 'Stealth', 'Moving unseen.', 'skill', Material::source('Other')),
            Material::card('custom/blinded', 'Blinded', 'Cannot see.', 'condition'),
            Material::card('custom/house'),
        ]);
    }

    public function testItKeepsItsCardsInOrder(): void
    {
        $deck = $this->deck();

        self::assertSame('conditions', $deck->key);
        self::assertSame('Conditions', $deck->name());
        self::assertSame('États', $deck->name('fr'));
        self::assertCount(4, $deck);
        self::assertSame(['custom/prone', 'custom/stealth', 'custom/blinded', 'custom/house'], array_map(static fn (Flashcard $card): string => $card->id, $deck->cards));
        self::assertSame($deck->cards, iterator_to_array($deck));
        self::assertSame($deck->cards, $deck->cards());
    }

    public function testItFindsACardByItsIdentifier(): void
    {
        $deck = $this->deck();

        self::assertTrue($deck->has('custom/blinded'));
        self::assertFalse($deck->has('custom/deaf'));
        self::assertSame($deck->cards[2], $deck->get('custom/blinded'));
        self::assertSame($deck->cards[0], $deck->get('custom/prone'));
    }

    public function testAnUnknownCardIsRefused(): void
    {
        $this->expectException(UnknownFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The deck "conditions" holds no card "custom/deaf".');

        $this->deck()->get('custom/deaf');
    }

    public function testItGivesTheCardsOfACategory(): void
    {
        $deck = $this->deck();

        self::assertSame([$deck->cards[0], $deck->cards[2]], $deck->cards('condition'));
        self::assertSame([$deck->cards[1]], $deck->cards('skill'));
        self::assertSame([], $deck->cards('trait'));
        self::assertSame(['condition', 'skill'], $deck->categories());
    }

    public function testTheCategoriesAreSorted(): void
    {
        $deck = new Deck('d', Material::text('D'), [Material::card('custom/a', category: 'zeta'), Material::card('custom/b', category: 'alpha'), Material::card('custom/c', category: 'zeta')]);

        self::assertSame(['alpha', 'zeta'], $deck->categories());
    }

    public function testItCreditsEachSourceOnce(): void
    {
        $provenances = $this->deck()->provenances();

        self::assertCount(2, $provenances);
        self::assertSame('Lanterns', $provenances[0]->title);
        self::assertSame('Other', $provenances[1]->title);
    }

    public function testItKeepsTheFirstSourceItMeets(): void
    {
        $first = Material::source('Lanterns');
        $deck = new Deck('conditions', Material::text('Conditions'), [
            Material::card('custom/a', source: $first),
            Material::card('custom/b', source: Material::source('Lanterns')),
        ]);

        self::assertCount(1, $deck->provenances());
        self::assertSame($first, $deck->provenances()[0]);
    }

    public function testABadKeyIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The key "Conditions" of a deck must be 1 to 96');

        new Deck('Conditions', Material::text('Conditions'));
    }

    public function testADeckWithoutANameIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The deck "conditions" has no name.');

        new Deck('conditions', new Translations());
    }

    public function testACardHeldTwiceIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The deck "d" holds the card "custom/a" twice.');

        new Deck('d', Material::text('D'), [Material::card('custom/a'), Material::card('custom/b'), Material::card('custom/a')]);
    }

    public function testItHoldsUpToTheMostCards(): void
    {
        $cards = [];

        for ($i = 0; $i < Deck::MAX_CARDS; ++$i) {
            $cards[] = Material::card('custom/c'.$i);
        }

        $deck = new Deck('big', Material::text('Big'), $cards);

        self::assertCount(10_000, $deck);
        self::assertSame($cards[9_999], $deck->get('custom/c9999'));

        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The deck "big" holds more than 10000 cards.');

        $deck->with(Material::card('custom/one-more'));
    }

    public function testItGrowsAndShrinks(): void
    {
        $deck = $this->deck();
        $more = $deck->with(Material::card('custom/deaf'), Material::card('custom/mute'));

        self::assertCount(4, $deck);
        self::assertCount(6, $more);
        self::assertSame('custom/mute', $more->cards[5]->id);
        self::assertSame('conditions', $more->key);
        self::assertSame($deck->names, $more->names);

        $less = $more->without('custom/stealth', 'custom/mute', 'custom/unknown');

        self::assertSame(['custom/prone', 'custom/blinded', 'custom/house', 'custom/deaf'], array_map(static fn (Flashcard $card): string => $card->id, $less->cards));
        self::assertTrue($less->has('custom/deaf'));
        self::assertFalse($less->has('custom/stealth'));
        self::assertSame($deck->names, $less->names);
    }

    public function testAddingACardHeldIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);

        $this->deck()->with(Material::card('custom/prone'));
    }

    public function testItGivesTheFingerprints(): void
    {
        $deck = $this->deck();

        self::assertSame([
            'custom/prone' => $deck->cards[0]->fingerprint(),
            'custom/stealth' => $deck->cards[1]->fingerprint(),
            'custom/blinded' => $deck->cards[2]->fingerprint(),
            'custom/house' => $deck->cards[3]->fingerprint(),
        ], $deck->fingerprints());
    }

    public function testNothingChangedInTheSameDeck(): void
    {
        $deck = $this->deck();
        $changes = DeckChanges::between($deck->fingerprints(), $deck);

        self::assertTrue($changes->isEmpty());
        self::assertSame([], $changes->added);
        self::assertSame([], $changes->changed);
        self::assertSame([], $changes->removed);
    }

    public function testItNamesTheCardsAddedChangedAndRemoved(): void
    {
        $deck = $this->deck();
        $known = $deck->fingerprints();
        $next = new Deck('conditions', Material::text('Conditions'), [
            Material::card('custom/new-one'),
            Material::card('custom/prone', back: 'Lying flat.'),
            Material::card('custom/blinded', 'Blinded', 'Cannot see.', 'condition'),
            Material::card('custom/new-two'),
            Material::card('custom/house', back: 'Changed too.'),
        ]);

        $changes = DeckChanges::between($known, $next);

        self::assertFalse($changes->isEmpty());
        self::assertSame(['custom/new-one', 'custom/new-two'], $changes->added);
        self::assertSame(['custom/prone', 'custom/house'], $changes->changed);
        self::assertSame(['custom/stealth'], $changes->removed);
    }

    public function testEachKindOfChangeAloneIsAChange(): void
    {
        $deck = new Deck('d', Material::text('D'), [Material::card('custom/a')]);

        self::assertFalse(DeckChanges::between([], $deck)->isEmpty());
        self::assertFalse(DeckChanges::between(['custom/a' => 'other'], $deck)->isEmpty());
        self::assertFalse(DeckChanges::between(['custom/a' => $deck->cards[0]->fingerprint(), 'custom/b' => 'x'], $deck)->isEmpty());
    }
}
