<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\LarpRulesQuiz\Drawer;
use Tilttek\LarpRulesQuiz\Memory;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;

#[CoversClass(Drawer::class)]
final class DrawerTest extends TestCase
{
    public function testItAlwaysDrawsTheMandatoryQuestions(): void
    {
        $drawer = new Drawer(new Randomizer(new Mt19937(1)));

        for ($i = 0; $i < 30; ++$i) {
            $drawn = $drawer->draw(Quizzes::safety(), Memory::empty());

            self::assertCount(3, $drawn);
            self::assertContains('stop-word', $drawn);
            self::assertSame($drawn, array_values(array_unique($drawn)));
        }
    }

    public function testItDrawsOneQuestionPerTopicWhileTheBankAllowsIt(): void
    {
        $drawer = new Drawer(new Randomizer(new Mt19937(2)));

        for ($i = 0; $i < 30; ++$i) {
            $drawn = $drawer->draw(Quizzes::safety(), Memory::empty());
            sort($drawn);

            // The mandatory "stop-word" covers the topic "calls": "pause" waits for a draw larger than the topics.
            self::assertSame(['night', 'pyro', 'stop-word'], $drawn);
        }
    }

    public function testItRepeatsATopicOnlyWhenTheBankHasNoOtherTopicLeft(): void
    {
        $drawn = new Drawer(new Randomizer(new Mt19937(3)))->draw(Quizzes::safety(draw: 4, passMark: 1), Memory::empty());
        sort($drawn);

        self::assertSame(['night', 'pause', 'pyro', 'stop-word'], $drawn);
    }

    public function testItDrawsMissedTopicsFirstThenUnmetThenKnown(): void
    {
        $quiz = new RulesQuiz('q', '1', [
            Quizzes::question('known-1', 'known'),
            Quizzes::question('unmet-1', 'unmet'),
            Quizzes::question('missed-1', 'missed'),
        ], 1, 1);
        $drawer = new Drawer(new Randomizer(new Mt19937(4)));
        $memory = Memory::empty()->with('known', true)->with('missed', false);

        self::assertSame(['missed-1'], $drawer->draw($quiz, $memory));
        self::assertSame(['unmet-1'], $drawer->draw($quiz, Memory::empty()->with('known', true)->with('missed', true)));
        self::assertSame(['known-1'], $drawer->draw($quiz, Memory::empty()->with('known', true)->with('missed', true)->with('unmet', true)->with('known', false)));
    }

    public function testAnUnmetTopicComesBeforeASecondQuestionOnAMissedOne(): void
    {
        $quiz = new RulesQuiz('q', '1', [
            Quizzes::question('missed-1', 'missed'),
            Quizzes::question('missed-2', 'missed'),
            Quizzes::question('unmet-1', 'unmet'),
        ], 2, 1);
        $drawer = new Drawer(new Randomizer(new Mt19937(5)));

        for ($i = 0; $i < 20; ++$i) {
            $drawn = $drawer->draw($quiz, Memory::empty()->with('missed', false));

            self::assertContains('unmet-1', $drawn);
            self::assertCount(1, array_intersect(['missed-1', 'missed-2'], $drawn));
        }
    }

    public function testRepeatedTopicsFollowTheOrderOfTheGroups(): void
    {
        $quiz = new RulesQuiz('q', '1', [
            Quizzes::question('known-1', 'known'),
            Quizzes::question('known-2', 'known'),
            Quizzes::question('missed-1', 'missed'),
            Quizzes::question('missed-2', 'missed'),
        ], 3, 1);
        $drawer = new Drawer(new Randomizer(new Mt19937(6)));
        $memory = Memory::empty()->with('known', true)->with('missed', false);

        for ($i = 0; $i < 20; ++$i) {
            $drawn = $drawer->draw($quiz, $memory);
            sort($drawn);

            self::assertContains('missed-1', $drawn);
            self::assertContains('missed-2', $drawn);
            self::assertCount(1, array_intersect(['known-1', 'known-2'], $drawn));
        }
    }

    public function testItDrawsEveryQuestionOfAQuizThatDrawsThemAll(): void
    {
        $quiz = new RulesQuiz('q', '1', [Quizzes::question('1', 'a', true), Quizzes::question('2', 'a'), Quizzes::question('3', 'b')], 3, 1);
        $drawn = new Drawer(new Randomizer(new Mt19937(7)))->draw($quiz, Memory::empty());

        self::assertContainsOnlyString($drawn);
        sort($drawn);
        self::assertSame(['1', '2', '3'], $drawn);
    }

    public function testItAsksTheQuestionsInARandomOrder(): void
    {
        $quiz = new RulesQuiz('q', '1', array_map(static fn (int $i): RuleQuestion => Quizzes::question('q'.$i, 't'.$i, true), range(1, 10)), 10, 1);
        $drawer = new Drawer(new Randomizer(new Mt19937(8)));
        $orders = [];

        for ($i = 0; $i < 5; ++$i) {
            $orders[implode(',', $drawer->draw($quiz, Memory::empty()))] = true;
        }

        self::assertGreaterThan(1, \count($orders));
    }

    public function testItDrawsAtRandomWithinAGroup(): void
    {
        $quiz = new RulesQuiz('q', '1', array_map(static fn (int $i): RuleQuestion => Quizzes::question('q'.$i, 't'.$i), range(1, 20)), 1, 1);
        $drawer = new Drawer(new Randomizer(new Mt19937(9)));
        $seen = [];

        for ($i = 0; $i < 20; ++$i) {
            $seen[$drawer->draw($quiz, Memory::empty())[0]] = true;
        }

        self::assertGreaterThan(3, \count($seen));
    }

    public function testItDrawsWithASecureRandomizerByDefault(): void
    {
        $drawn = new Drawer()->draw(Quizzes::safety(), Memory::empty());

        self::assertContains('stop-word', $drawn);
        self::assertCount(3, $drawn);
    }
}
