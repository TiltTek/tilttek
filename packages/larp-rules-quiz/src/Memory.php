<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;

/**
 * The topics a participant met in a rules quiz, each with the outcome of its last answer, so that the next draw asks
 * the missed topics first, then those never met, then the known ones.
 *
 * It holds at most `MAX_TOPICS` topics; past that, the topic answered longest ago is forgotten.
 */
final readonly class Memory
{
    public const int MAX_TOPICS = RulesQuiz::MOST_QUESTIONS;

    /**
     * @param array<string, TopicState> $topics in the order of their last answer, the latest last
     */
    private function __construct(
        private array $topics,
    ) {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Reads a memory as a store keeps it, `['safety' => 'known', 'combat' => 'missed']`, the latest answer last.
     *
     * @param array<mixed> $topics
     *
     * @throws InvalidRulesQuiz
     */
    public static function fromArray(array $topics): self
    {
        if (\count($topics) > self::MAX_TOPICS) {
            throw InvalidRulesQuiz::because(\sprintf('A memory holds at most %d topics.', self::MAX_TOPICS));
        }

        $read = [];

        foreach ($topics as $topic => $state) {
            $topic = Identifier::check((string) $topic, 'topic');
            $state = \is_string($state) ? TopicState::tryFrom($state) : null;

            $read[$topic] = $state ?? throw InvalidRulesQuiz::because(\sprintf('The state of the topic "%s" is "missed" or "known".', $topic));
        }

        return new self($read);
    }

    /**
     * @return array<string, string> the topics and their state, the latest answer last
     */
    public function toArray(): array
    {
        return array_map(static fn (TopicState $state): string => $state->value, $this->topics);
    }

    public function stateOf(string $topic): ?TopicState
    {
        return $this->topics[$topic] ?? null;
    }

    public function count(): int
    {
        return \count($this->topics);
    }

    /**
     * The memory once the topic is answered, right or wrong.
     */
    public function with(string $topic, bool $right): self
    {
        $topics = $this->topics;
        unset($topics[$topic]);
        $topics[$topic] = $right ? TopicState::Known : TopicState::Missed;

        if (\count($topics) > self::MAX_TOPICS) {
            unset($topics[array_key_first($topics)]);
        }

        return new self($topics);
    }
}
