<?php

declare(strict_types=1);

namespace Tilttek\DeckBuilder\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\DeckBuilder\Card;
use Tilttek\DeckBuilder\Catalog\InMemoryCardCatalog;
use Tilttek\DeckBuilder\Catalog\InMemoryFormatCatalog;
use Tilttek\DeckBuilder\Catalog\OwnedCardList;
use Tilttek\DeckBuilder\Contract\OwnedCards;
use Tilttek\DeckBuilder\CopiesPer;
use Tilttek\DeckBuilder\Deck;
use Tilttek\DeckBuilder\DeckValidator;
use Tilttek\DeckBuilder\Exception\UnknownFormat;
use Tilttek\DeckBuilder\Format;
use Tilttek\DeckBuilder\TabooList;
use Tilttek\DeckBuilder\Validation;
use Tilttek\DeckBuilder\Violation;
use Tilttek\DeckBuilder\ViolationType;

/**
 * The cards and formats are invented for the tests.
 */
#[CoversClass(DeckValidator::class)]
#[CoversClass(Validation::class)]
#[CoversClass(Violation::class)]
#[CoversClass(ViolationType::class)]
#[CoversClass(UnknownFormat::class)]
final class DeckValidatorTest extends TestCase
{
    private DeckValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new DeckValidator(
            new InMemoryCardCatalog(
                new Card('fox', 'Ember Fox'),
                new Card('owl', 'Night Owl'),
                new Card('den', 'Fox Den', 1),
                new Card('path', 'Forest Path', 20),
                new Card('storm', 'Storm Call'),
                new Card('relic', 'Old Relic'),
            ),
            new InMemoryFormatCatalog(
                new Format('league', 'League', 10, 12, 3, ['relic'], ['storm' => 1], [
                    new TabooList('autumn', new DateTimeImmutable('2026-10-01'), ['owl'], ['fox' => 2]),
                ]),
                new Format('free', 'Free play', 0),
            ),
        );
    }

    public function testADeckWithinTheRulesIsValid(): void
    {
        $deck = new Deck('d', 'D', 'league', ['fox' => 3, 'owl' => 3, 'den' => 1, 'path' => 3]);
        $validation = $this->validator->validate($deck, new DateTimeImmutable('2026-09-30'));

        self::assertTrue($validation->isValid());
        self::assertSame([], $validation->messages());
        self::assertSame($deck, $validation->deck);
        self::assertNull($validation->ruling->tabooList);
        self::assertSame('2026-09-30', $validation->on->format('Y-m-d'));
    }

    public function testEveryViolationIsReturnedInTheDecksOrder(): void
    {
        $deck = new Deck('d', 'D', 'league', ['fox' => 3, 'owl' => 1, 'ghost' => 2, 'den' => 2, 'relic' => 1, 'storm' => 2, 'path' => 21]);
        $validation = $this->validator->validate($deck, new DateTimeImmutable('2026-10-01'));

        self::assertFalse($validation->isValid());
        self::assertSame('autumn', $validation->ruling->tabooList?->code);
        self::assertSame([
            'The deck has 32 cards; the format "league" allows at most 12.',
            'The deck has 3 copies of "Ember Fox" (fox); the taboo list "autumn" from 2026-10-01 restricts it to 2.',
            '"Night Owl" (owl) is banned by the taboo list "autumn" from 2026-10-01.',
            'The card "ghost" is not in the card catalog.',
            'The deck has 2 copies of "Fox Den" (den); at most 1 are allowed.',
            '"Old Relic" (relic) is banned by the format "league".',
            'The deck has 2 copies of "Storm Call" (storm); the format "league" restricts it to 1.',
            'The deck has 21 copies of "Forest Path" (path); at most 20 are allowed.',
        ], $validation->messages());
        self::assertSame([
            ViolationType::TooManyCards,
            ViolationType::Restricted,
            ViolationType::Banned,
            ViolationType::UnknownCard,
            ViolationType::TooManyCopies,
            ViolationType::Banned,
            ViolationType::Restricted,
            ViolationType::TooManyCopies,
        ], array_map(static fn (Violation $violation): ViolationType => $violation->type, $validation->violations));
        self::assertSame(['owl', 'relic'], array_map(static fn (Violation $violation): ?string => $violation->card, $validation->ofType(ViolationType::Banned)));
        self::assertSame([], $validation->ofType(ViolationType::NotOwned));
    }

    public function testTheViolationsCarryTheirValues(): void
    {
        $deck = new Deck('d', 'D', 'league', ['fox' => 3, 'owl' => 1, 'ghost' => 2, 'den' => 2]);
        $violations = $this->validator->validate($deck, new DateTimeImmutable('2026-10-01'))->violations;

        self::assertSame(['type' => 'too-few-cards', 'message' => 'The deck has 8 cards; the format "league" needs at least 10.', 'card' => null, 'values' => ['size' => 8, 'limit' => 10]], $violations[0]->toArray());
        self::assertSame(['card' => 'fox', 'quantity' => 3, 'limit' => 2, 'by' => 'the taboo list "autumn" from 2026-10-01'], $violations[1]->values);
        self::assertSame(['card' => 'owl', 'quantity' => 1, 'by' => 'the taboo list "autumn" from 2026-10-01'], $violations[2]->values);
        self::assertSame(['card' => 'ghost', 'quantity' => 2], $violations[3]->values);
        self::assertSame('ghost', $violations[3]->card);
        self::assertSame(['card' => 'den', 'quantity' => 2, 'limit' => 1], $violations[4]->values);
        self::assertSame('den', $violations[4]->card);
    }

    public function testADeckOfTooManyCardsCarriesItsSizeAndItsLimit(): void
    {
        $violations = $this->validator->validate(new Deck('d', 'D', 'league', ['path' => 13]), new DateTimeImmutable('2026-01-01'))->violations;

        self::assertSame(['type' => 'too-many-cards', 'message' => 'The deck has 13 cards; the format "league" allows at most 12.', 'card' => null, 'values' => ['size' => 13, 'limit' => 12]], $violations[0]->toArray());
    }

    public function testACardOfDigitsIsLookedUpAsAString(): void
    {
        $validator = new DeckValidator(new InMemoryCardCatalog(new Card('7', 'Seven')), new InMemoryFormatCatalog(new Format('free', 'Free play', 0)));

        self::assertTrue($validator->validate(new Deck('d', 'D', 'free', ['7' => 2]), new DateTimeImmutable('2026-01-01'))->isValid());
    }

    public function testTheSizesAreBounds(): void
    {
        $at = new DateTimeImmutable('2026-01-01');

        self::assertSame(['The deck has 9 cards; the format "league" needs at least 10.'], $this->validator->validate(new Deck('d', 'D', 'league', ['path' => 9]), $at)->messages());
        self::assertTrue($this->validator->validate(new Deck('d', 'D', 'league', ['path' => 10]), $at)->isValid());
        self::assertTrue($this->validator->validate(new Deck('d', 'D', 'league', ['path' => 12]), $at)->isValid());
        self::assertSame(['The deck has 13 cards; the format "league" allows at most 12.'], $this->validator->validate(new Deck('d', 'D', 'league', ['path' => 13]), $at)->messages());
        self::assertSame(['The deck has 1 card; the format "league" needs at least 10.'], $this->validator->validate(new Deck('d', 'D', 'league', ['path' => 1]), $at)->messages());
        self::assertSame(['The deck has 0 cards; the format "league" needs at least 10.'], $this->validator->validate(new Deck('d', 'D', 'league'), $at)->messages());
        self::assertTrue($this->validator->validate(new Deck('d', 'D', 'free'), $at)->isValid());
        self::assertTrue($this->validator->validate(new Deck('d', 'D', 'free', ['fox' => 999]), $at)->isValid());
    }

    public function testADeckIsCheckedAgainstACollection(): void
    {
        $deck = new Deck('d', 'D', 'league', ['fox' => 3, 'owl' => 1, 'den' => 1, 'path' => 5, 'ghost' => 1]);
        $validation = $this->validator->validate($deck, new DateTimeImmutable('2026-01-01'), new OwnedCardList(['fox' => 2, 'den' => 1, 'path' => 9]));

        self::assertSame([
            'The deck has 3 copies of "Ember Fox" (fox); the collection owns 2.',
            'The deck has 1 copy of "Night Owl" (owl); the collection owns 0.',
            'The card "ghost" is not in the card catalog.',
        ], $validation->messages());
        self::assertSame(['card' => 'fox', 'quantity' => 3, 'owned' => 2], $validation->ofType(ViolationType::NotOwned)[0]->values);
        self::assertSame('fox', $validation->ofType(ViolationType::NotOwned)[0]->card);
    }

    public function testANegativeCountFromACollectionCountsAsNone(): void
    {
        $owned = new class implements OwnedCards {
            public function copiesOf(string $card): int
            {
                return -3;
            }
        };

        $validation = $this->validator->validate(new Deck('d', 'D', 'free', ['fox' => 1]), new DateTimeImmutable(), $owned);

        self::assertSame(['The deck has 1 copy of "Ember Fox" (fox); the collection owns 0.'], $validation->messages());
    }

    public function testAnUnknownFormatIsAnError(): void
    {
        $this->expectException(UnknownFormat::class);
        $this->expectExceptionMessageIsOrContains('The format "nope" is not in the format catalog.');

        $this->validator->validate(new Deck('d', 'D', 'nope'), new DateTimeImmutable());
    }

    public function testCopiesCountedByNameAddEveryPrinting(): void
    {
        $violations = $this->printings(CopiesPer::Name, ['fox-1' => 3, 'owl' => 5, 'fox-2' => 2])->violations;

        self::assertSame([
            ['too-many-copies', 'The deck has 5 copies of "Ember Fox" over 2 printings; at most 4 are allowed.', 'fox-1', ['card' => 'fox-1', 'quantity' => 5, 'limit' => 4, 'printings' => 2]],
            ['too-many-copies', 'The deck has 5 copies of "Night Owl" (owl); at most 4 are allowed.', 'owl', ['card' => 'owl', 'quantity' => 5, 'limit' => 4]],
        ], array_map(static fn (Violation $violation): array => array_values($violation->toArray()), $violations));
        self::assertTrue($this->printings(CopiesPer::Name, ['fox-1' => 2, 'fox-2' => 2])->isValid());
    }

    public function testCopiesCountedByCardKeepEachPrintingApart(): void
    {
        self::assertTrue($this->printings(CopiesPer::Card, ['fox-1' => 4, 'fox-2' => 4])->isValid());
    }

    public function testTheLowestLimitAmongThePrintingsHoldsForTheName(): void
    {
        $violations = $this->printings(CopiesPer::Name, ['fox-1' => 1, 'fox-2' => 1, '1984' => 1])->violations;

        self::assertSame(['The deck has 3 copies of "Ember Fox" over 3 printings; the format "league" restricts it to 2.'], array_column($violations, 'message'));
        self::assertSame('1984', $violations[0]->card);
        self::assertSame(['card' => '1984', 'quantity' => 3, 'limit' => 2, 'printings' => 3, 'by' => 'the format "league"'], $violations[0]->values);
    }

    public function testABannedPrintingIsReportedAloneAndLeftOutOfTheCount(): void
    {
        self::assertSame(
            ['"Ember Fox" (fox-0) is banned by the format "league".'],
            $this->printings(CopiesPer::Name, ['fox-0' => 3, 'fox-1' => 2, 'fox-2' => 2])->messages(),
        );
        self::assertSame(
            ['The deck has 5 copies of "Ember Fox" over 2 printings; at most 4 are allowed.', '"Ember Fox" (fox-0) is banned by the format "league".'],
            $this->printings(CopiesPer::Name, ['fox-1' => 3, 'fox-2' => 2, 'fox-0' => 1])->messages(),
        );
    }

    public function testEachNameIsCountedAndAnUnknownCardHasNone(): void
    {
        self::assertSame(
            ['The deck has 5 copies of "Ember Fox" over 2 printings; at most 4 are allowed.', 'The card "ghost" is not in the card catalog.', 'The deck has 6 copies of "Night Owl" over 2 printings; at most 4 are allowed.'],
            $this->printings(CopiesPer::Name, ['fox-1' => 3, 'ghost' => 1, 'owl' => 3, 'fox-2' => 2, 'owl-2' => 3])->messages(),
        );
    }

    public function testANumericIdentifierMayComeFirst(): void
    {
        self::assertCount(1, $this->printings(CopiesPer::Name, ['1984' => 1, 'fox-1' => 4])->violations);
    }

    /**
     * @param array<array-key, int> $cards
     */
    private function printings(CopiesPer $copiesPer, array $cards): Validation
    {
        $validator = new DeckValidator(
            new InMemoryCardCatalog(
                new Card('fox-0', 'Ember Fox'),
                new Card('fox-1', 'Ember Fox'),
                new Card('fox-2', 'Ember Fox'),
                new Card('1984', 'Ember Fox'),
                new Card('owl', 'Night Owl'),
                new Card('owl-2', 'Night Owl'),
            ),
            new InMemoryFormatCatalog(new Format('league', 'League', copies: 4, banned: ['fox-0'], restricted: ['1984' => 2], copiesPer: $copiesPer)),
        );

        return $validator->validate(new Deck('d', 'D', 'league', $cards), new DateTimeImmutable('2026-12-30'));
    }
}
