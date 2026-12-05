<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Random\Randomizer;

/**
 * Draws the questions of an attempt: every mandatory question, then questions on the topics the participant missed,
 * then on topics never met, then on topics already known, at random within each group, one question per topic while
 * the bank allows it. The questions drawn are then asked in a random order.
 *
 * It keeps no state between draws; the randomizer given decides, a secure one by default.
 */
final readonly class Drawer
{
    public function __construct(
        private Randomizer $randomizer = new Randomizer(),
    ) {
    }

    /**
     * @return list<string> the identifiers of the questions drawn, in the order they are asked
     */
    public function draw(RulesQuiz $quiz, Memory $memory): array
    {
        $picked = [];
        $topics = [];

        foreach ($quiz->mandatory as $id) {
            $picked[$id] = true;
            $topics[$quiz->questions[$id]->topic] = true;
        }

        $groups = [TopicState::Missed->value => [], 'unmet' => [], TopicState::Known->value => []];

        foreach ($quiz->questions as $id => $question) {
            if (!isset($picked[$id])) {
                $groups[$memory->stateOf($question->topic)->value ?? 'unmet'][] = $id;
            }
        }

        $again = [];

        foreach ($groups as $group) {
            foreach ($this->randomizer->shuffleArray($group) as $id) {
                $topic = $quiz->questions[$id]->topic;

                if (isset($topics[$topic])) {
                    $again[] = $id;

                    continue;
                }

                $picked[$id] = true;
                $topics[$topic] = true;
            }
        }

        $picked = \array_slice(array_keys($picked), 0, $quiz->draw);
        $picked = [...$picked, ...\array_slice($again, 0, $quiz->draw - \count($picked))];

        /** @var list<string> $drawn */
        $drawn = array_map(strval(...), $picked);

        return $this->randomizer->shuffleArray($drawn);
    }
}
