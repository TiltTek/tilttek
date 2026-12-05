<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Memory;
use Tilttek\LarpRulesQuiz\TopicState;

#[CoversClass(Memory::class)]
final class MemoryTest extends TestCase
{
    public function testAnEmptyMemoryKnowsNoTopic(): void
    {
        $memory = Memory::empty();

        self::assertSame(0, $memory->count());
        self::assertNull($memory->stateOf('safety'));
        self::assertSame([], $memory->toArray());
    }

    public function testItKeepsTheLastAnswerOfEachTopicTheLatestLast(): void
    {
        $memory = Memory::empty()->with('safety', false)->with('combat', true)->with('safety', true);

        self::assertSame(TopicState::Known, $memory->stateOf('safety'));
        self::assertSame(TopicState::Known, $memory->stateOf('combat'));
        self::assertSame(['combat' => 'known', 'safety' => 'known'], $memory->toArray());
        self::assertSame(TopicState::Missed, $memory->with('combat', false)->stateOf('combat'));
        self::assertSame(2, $memory->count());
    }

    public function testItDoesNotChangeTheMemoryItCameFrom(): void
    {
        $memory = Memory::empty();
        $memory->with('safety', true);

        self::assertSame(0, $memory->count());
    }

    public function testPastItsBoundItForgetsTheTopicAnsweredLongestAgo(): void
    {
        $memory = Memory::empty()->with('100', false);

        for ($i = 1; $i < Memory::MAX_TOPICS; ++$i) {
            $memory = $memory->with('t'.$i, true);
        }

        self::assertSame(Memory::MAX_TOPICS, $memory->count());
        self::assertSame(TopicState::Missed, $memory->stateOf('100'));

        $memory = $memory->with('t1', false);

        self::assertSame(Memory::MAX_TOPICS, $memory->count());
        self::assertSame(TopicState::Missed, $memory->stateOf('100'));

        $memory = $memory->with('last', true);

        self::assertSame(Memory::MAX_TOPICS, $memory->count());
        self::assertNull($memory->stateOf('100'));
        self::assertSame(TopicState::Known, $memory->stateOf('t2'));
        self::assertSame(TopicState::Missed, $memory->stateOf('t1'));
        self::assertSame('last', array_key_last($memory->toArray()));
    }

    public function testItReadsWhatItWrites(): void
    {
        $memory = Memory::empty()->with('7', false)->with('safety', true);
        $read = Memory::fromArray($memory->toArray());

        self::assertEquals($memory, $read);
        self::assertSame(TopicState::Missed, $read->stateOf('7'));
        self::assertSame(['7' => 'missed', 'safety' => 'known'], $read->toArray());
    }

    public function testItReadsUpToItsBound(): void
    {
        $topics = [];

        for ($i = 0; $i < Memory::MAX_TOPICS; ++$i) {
            $topics['t'.$i] = 'known';
        }

        self::assertSame(Memory::MAX_TOPICS, Memory::fromArray($topics)->count());

        $topics['one-more'] = 'known';

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('A memory holds at most 500 topics.');

        Memory::fromArray($topics);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badMemories(): iterable
    {
        yield 'unknown state' => [['safety' => 'forgotten'], 'The state of the topic "safety" is "missed" or "known".'];
        yield 'state not text' => [['safety' => true], 'The state of the topic "safety" is "missed" or "known".'];
        yield 'topic not an identifier' => [['night combat' => 'known'], 'The identifier of a topic is'];
    }

    /**
     * @param array<mixed> $topics
     */
    #[DataProvider('badMemories')]
    public function testItRefusesABadMemory(array $topics, string $message): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains($message);

        Memory::fromArray($topics);
    }
}
