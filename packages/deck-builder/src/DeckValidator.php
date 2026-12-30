<?php

declare(strict_types=1);

namespace Tilttek\DeckBuilder;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\DeckBuilder\Contract\CardCatalog;
use Tilttek\DeckBuilder\Contract\FormatCatalog;
use Tilttek\DeckBuilder\Contract\OwnedCards;
use Tilttek\DeckBuilder\Exception\UnknownFormat;

/**
 * Checks a deck against the rules of its format on a day — sizes, copies, cards banned or restricted, the taboo list
 * that applies — and, when a collection is given, against the copies it owns. Every violation is returned, none
 * stops the others. The validator keeps nothing between two calls.
 */
final readonly class DeckValidator
{
    public function __construct(
        private CardCatalog $cards,
        private FormatCatalog $formats,
    ) {
    }

    /**
     * @param DateTimeInterface $on    the day whose rules apply, in its own time zone: a tournament's day, or today
     * @param OwnedCards|null   $owned the collection the deck is limited to; null for no limit
     *
     * @throws UnknownFormat when the format catalog does not hold the deck's format
     */
    public function validate(Deck $deck, DateTimeInterface $on, ?OwnedCards $owned = null): Validation
    {
        $format = $this->formats->find($deck->format) ?? throw UnknownFormat::named($deck->format);
        $ruling = $format->rulingOn($on);
        $violations = $this->sizes($deck, $format);
        $cards = [];

        foreach ($deck->cards as $id => $quantity) {
            $cards[$id] = $this->cards->find((string) $id);
        }

        $printings = CopiesPer::Name === $format->copiesPer ? $this->printings($cards, $ruling) : [];

        foreach ($deck->cards as $id => $quantity) {
            $card = $cards[$id];
            $id = (string) $id;

            if (!$card instanceof Card) {
                $violations[] = new Violation(ViolationType::UnknownCard, \sprintf('The card "%s" is not in the card catalog.', $id), $id, ['card' => $id, 'quantity' => $quantity]);

                continue;
            }

            $violation = isset($printings[$card->name][$id])
                ? $this->copiesOfName($id, $printings[$card->name], $deck, $ruling)
                : $this->copies($card, $quantity, $ruling);

            if ($violation instanceof Violation) {
                $violations[] = $violation;
            }

            $copies = $owned instanceof OwnedCards ? max(0, $owned->copiesOf($id)) : $quantity;

            if ($quantity > $copies) {
                $violations[] = new Violation(ViolationType::NotOwned, \sprintf('The deck has %s of %s; the collection owns %d.', $this->count($quantity, 'copy', 'copies'), $card->label(), $copies), $id, ['card' => $id, 'quantity' => $quantity, 'owned' => $copies]);
            }
        }

        return new Validation($deck, $ruling, DateTimeImmutable::createFromInterface($on), $violations);
    }

    /**
     * @return list<Violation>
     */
    private function sizes(Deck $deck, Format $format): array
    {
        $size = $deck->size();

        if ($size < $format->minSize) {
            return [new Violation(ViolationType::TooFewCards, \sprintf('The deck has %s; the format "%s" needs at least %d.', $this->count($size, 'card', 'cards'), $format->code, $format->minSize), null, ['size' => $size, 'limit' => $format->minSize])];
        }

        if (null !== $format->maxSize && $size > $format->maxSize) {
            return [new Violation(ViolationType::TooManyCards, \sprintf('The deck has %d cards; the format "%s" allows at most %d.', $size, $format->code, $format->maxSize), null, ['size' => $size, 'limit' => $format->maxSize])];
        }

        return [];
    }

    /**
     * The cards of the deck that are not banned, by name, then by their identifier in the deck.
     *
     * @param array<array-key, ?Card> $cards
     *
     * @return array<array-key, non-empty-array<array-key, Card>>
     */
    private function printings(array $cards, Ruling $ruling): array
    {
        $printings = [];

        foreach ($cards as $id => $card) {
            if ($card instanceof Card && null === $ruling->bannedBy($card->id)) {
                $printings[$card->name][$id] = $card;
            }
        }

        return $printings;
    }

    /**
     * The violation of a name, reported once, in the place of its first printing: the lowest limit among the printings
     * holds for all of them.
     *
     * @param non-empty-array<array-key, Card> $printings
     */
    private function copiesOfName(string $id, array $printings, Deck $deck, Ruling $ruling): ?Violation
    {
        if ($id !== (string) array_key_first($printings)) {
            return null;
        }

        $strictest = $printings[$id];
        $quantity = 0;

        foreach ($printings as $printed => $printing) {
            $quantity += $deck->cards[$printed];

            if ($ruling->copyLimit($printing) < $ruling->copyLimit($strictest)) {
                $strictest = $printing;
            }
        }

        return $this->copies($strictest, $quantity, $ruling, $printings);
    }

    /**
     * @param array<array-key, Card> $printings the cards counted together, when the format counts by name
     */
    private function copies(Card $card, int $quantity, Ruling $ruling, array $printings = []): ?Violation
    {
        $bannedBy = $ruling->bannedBy($card->id);

        if (null !== $bannedBy) {
            return new Violation(ViolationType::Banned, \sprintf('%s is banned by %s.', $card->label(), $bannedBy), $card->id, ['card' => $card->id, 'quantity' => $quantity, 'by' => $bannedBy]);
        }

        $limit = $ruling->copyLimit($card);

        if ($quantity <= $limit) {
            return null;
        }

        $restrictedBy = $ruling->restrictedBy($card);
        $values = ['card' => $card->id, 'quantity' => $quantity, 'limit' => $limit];
        $label = $card->label();

        if (\count($printings) > 1) {
            $label = \sprintf('"%s" over %d printings', $card->name, \count($printings));
            $values['printings'] = \count($printings);
        }

        if (null !== $restrictedBy) {
            return new Violation(ViolationType::Restricted, \sprintf('The deck has %d copies of %s; %s restricts it to %d.', $quantity, $label, $restrictedBy, $limit), $card->id, $values + ['by' => $restrictedBy]);
        }

        return new Violation(ViolationType::TooManyCopies, \sprintf('The deck has %d copies of %s; at most %d are allowed.', $quantity, $label, $limit), $card->id, $values);
    }

    /**
     * A number with its noun: "1 card", "0 cards", "2 cards".
     */
    private function count(int $count, string $one, string $many): string
    {
        return \sprintf('%d %s', $count, 1 === $count ? $one : $many);
    }
}
