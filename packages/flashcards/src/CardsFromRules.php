<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RulesLookup\Exception\InvalidRule;
use Tilttek\RulesLookup\Rule;
use Tilttek\RulesLookup\RulesFromSystem;

/**
 * Cards drawn from rules: the title of a rule on the front — `Prone` —, its text on the back, the source of the rule
 * kept. A rule without text teaches nothing and gives no card. The rules of a system of `tilttek/rpg-systems` — its
 * terms, attributes and named rolls — are read through `tilttek/rules-lookup`. Keeps nothing between two calls.
 */
final readonly class CardsFromRules
{
    /** What begins the identifier of a card drawn from a rule. */
    public const string PREFIX = 'rule/';

    /**
     * @param iterable<Rule> $rules
     *
     * @return list<Flashcard> in the order of the rules, the reverse card right after its forward card
     *
     * @throws InvalidFlashcard beyond `Deck::MAX_CARDS` cards
     */
    public function cards(iterable $rules, Direction $direction = Direction::Forward): array
    {
        $cards = [];

        foreach ($rules as $rule) {
            if ($rule->texts->isEmpty()) {
                continue;
            }

            $card = new Flashcard(self::PREFIX.$rule->id->toString(), CardKind::Rule, $rule->titles, $rule->texts, $rule->provenance, $rule->category, $rule->id->system);

            if ($direction->includesForward()) {
                $cards[] = $card;
            }

            if ($direction->includesReverse()) {
                $cards[] = $card->reversed();
            }

            if (\count($cards) > Deck::MAX_CARDS) {
                throw InvalidFlashcard::because(\sprintf('The rules give more than %d cards.', Deck::MAX_CARDS));
            }
        }

        return $cards;
    }

    /**
     * The cards of a system's terms, attributes and named rolls, in that order; of the terms of one category only when
     * one is named.
     *
     * @return list<Flashcard>
     *
     * @throws InvalidFlashcard
     */
    public function fromSystem(GameSystem $system, Direction $direction = Direction::Forward, ?string $category = null): array
    {
        try {
            $rules = new RulesFromSystem()->rules($system);
        } catch (InvalidRule $invalidRule) {
            throw InvalidFlashcard::because(\sprintf('The system "%s" gives a rule that cannot be read: %s', $system->key, $invalidRule->getMessage()), $invalidRule);
        }

        if (null !== $category) {
            $rules = array_filter($rules, static fn (Rule $rule): bool => $rule->category === $category);
        }

        return $this->cards($rules, $direction);
    }
}
