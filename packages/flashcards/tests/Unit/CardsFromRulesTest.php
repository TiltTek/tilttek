<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\CardsFromRules;
use Tilttek\Flashcards\Direction;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;
use Tilttek\RulesLookup\Rule;
use Tilttek\RulesLookup\RuleId;

#[CoversClass(CardsFromRules::class)]
final class CardsFromRulesTest extends TestCase
{
    /**
     * @param list<Flashcard> $cards
     *
     * @return list<string>
     */
    private function ids(array $cards): array
    {
        return array_map(static fn (Flashcard $card): string => $card->id, $cards);
    }

    public function testARuleGivesACardWithItsTitleAndText(): void
    {
        $rule = new Rule(new RuleId('lanterns', 'condition.prone', '1.0'), Material::text('Prone', 'À terre'), Material::source('Book'), Material::text('Lying down.', 'Au sol.'), 'condition');
        [$card] = new CardsFromRules()->cards([$rule]);

        self::assertSame('rule/lanterns@1.0:condition.prone', $card->id);
        self::assertSame(CardKind::Rule, $card->kind);
        self::assertSame('À terre', $card->front('fr'));
        self::assertSame('Au sol.', $card->back('fr'));
        self::assertSame('Book', $card->provenance->title);
        self::assertSame('condition', $card->category);
        self::assertSame('lanterns', $card->system);
        self::assertNull($card->page);
    }

    public function testARuleWithoutTextGivesNoCard(): void
    {
        $rules = [
            new Rule(new RuleId('lanterns', 'bare'), Material::text('Bare'), Material::source()),
            new Rule(new RuleId('lanterns', 'full'), Material::text('Full'), Material::source(), Material::text('Text')),
        ];

        self::assertSame(['rule/lanterns:full'], $this->ids(new CardsFromRules()->cards($rules)));
    }

    public function testTheDirectionGivesForwardReverseOrBoth(): void
    {
        $rules = [
            new Rule(new RuleId('lanterns', 'a'), Material::text('A'), Material::source(), Material::text('Text A')),
            new Rule(new RuleId('lanterns', 'b'), Material::text('B'), Material::source(), Material::text('Text B')),
        ];
        $cards = new CardsFromRules();

        self::assertSame(['rule/lanterns:a', 'rule/lanterns:b'], $this->ids($cards->cards($rules)));
        self::assertSame(['rule/lanterns:a~reverse', 'rule/lanterns:b~reverse'], $this->ids($cards->cards($rules, Direction::Reverse)));
        self::assertSame(['rule/lanterns:a', 'rule/lanterns:a~reverse', 'rule/lanterns:b', 'rule/lanterns:b~reverse'], $this->ids($cards->cards($rules, Direction::Both)));
        self::assertSame('Text A', $cards->cards($rules, Direction::Reverse)[0]->front());
    }

    public function testTheCardsOfASystemComeFromItsTermsAttributesAndRolls(): void
    {
        $cards = new CardsFromRules()->fromSystem(Material::system());

        self::assertSame([
            'rule/lanterns@1.0:condition.prone',
            'rule/lanterns@1.0:condition.blinded',
            'rule/lanterns@1.0:skill.stealth',
            'rule/lanterns@1.0:attribute.strength',
            'rule/lanterns@1.0:dice.check',
        ], $this->ids($cards));
        self::assertSame('Puissance brute.', $cards[3]->back('fr'));
        self::assertSame('attribute', $cards[3]->category);
        self::assertSame('1d20', $cards[4]->back());
        self::assertSame('Test', $cards[4]->front('fr'));
    }

    public function testTheCardsOfASystemMayBeOfOneCategoryAndDirection(): void
    {
        $cards = new CardsFromRules()->fromSystem(Material::system(), Direction::Both, 'condition');

        self::assertSame([
            'rule/lanterns@1.0:condition.prone',
            'rule/lanterns@1.0:condition.prone~reverse',
            'rule/lanterns@1.0:condition.blinded',
            'rule/lanterns@1.0:condition.blinded~reverse',
        ], $this->ids($cards));
    }

    public function testRulesGivingMoreCardsThanADeckHoldsAreRefused(): void
    {
        $rules = (static function (): iterable {
            for ($i = 0; $i < 5_001; ++$i) {
                yield new Rule(new RuleId('lanterns', 'r'.$i), Material::text('R'), Material::source(), Material::text('T'));
            }
        })();

        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The rules give more than 10000 cards.');

        new CardsFromRules()->cards($rules, Direction::Both);
    }

    public function testRulesGivingAsManyCardsAsADeckHoldsAreAccepted(): void
    {
        $rules = (static function (): iterable {
            for ($i = 0; $i < 5_000; ++$i) {
                yield new Rule(new RuleId('lanterns', 'r'.$i), Material::text('R'), Material::source(), Material::text('T'));
            }
        })();

        self::assertCount(10_000, new CardsFromRules()->cards($rules, Direction::Both));
    }
}
