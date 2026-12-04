<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Benchmark;

use DateTimeImmutable;
use Phil\SpacedRepetition\Card;
use Phil\SpacedRepetition\CardState;
use Tilttek\Flashcards\AnswerCheck;
use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\DeckChanges;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Study;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

/**
 * What a study page of the largest deck does: 10 000 cards, half of them reviewed, one in ten of those due; build the
 * session, compare the deck with the fingerprints kept, and check a typed answer of the longest length compared letter
 * by letter.
 */
final readonly class StudyBench
{
    private Deck $deck;

    /** @var list<Card> */
    private array $schedules;

    /** @var array<string, string> */
    private array $fingerprints;

    private DateTimeImmutable $now;

    private string $expected;

    private string $typed;

    public function __construct()
    {
        $this->now = new DateTimeImmutable('2026-12-01 10:00:00 UTC');
        $source = new Provenance('Bench', Licence::Owned);
        $cards = [];
        $schedules = [];

        for ($i = 0; $i < Deck::MAX_CARDS; ++$i) {
            $id = 'rule/bench:term.t'.$i;
            $cards[] = new Flashcard($id, CardKind::Rule, Translations::of(['en' => 'Term '.$i, 'fr' => 'Terme '.$i]), Translations::of(['en' => 'What term '.$i.' means.', 'fr' => 'Ce que veut dire le terme '.$i.'.']), $source, 'term');

            if (0 === $i % 2) {
                $due = $this->now->modify(0 === $i % 20 ? '-1 day' : '+3 days');
                $schedules[] = new Card($id, CardState::Review, $due, 5.0 + $i % 30, 5.0, $due->modify('-5 days'), reps: 4);
            }
        }

        $this->deck = new Deck('bench', Translations::of(['en' => 'Bench']), $cards);
        $this->schedules = $schedules;
        $this->fingerprints = $this->deck->fingerprints();
        $this->expected = str_repeat('Lying on the ground ', 10);
        $this->typed = str_repeat('Lyinf on the ground ', 10);
    }

    public function benchSession(): void
    {
        new Study()->session($this->deck, $this->schedules, $this->now);
    }

    public function benchChanges(): void
    {
        DeckChanges::between($this->fingerprints, $this->deck);
    }

    public function benchAnswerCheck(): void
    {
        new AnswerCheck()->check($this->typed, $this->expected);
    }
}
