<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit\Store;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Attempt;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizConflict;
use Tilttek\LarpRulesQuiz\Progress;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;

#[CoversClass(InMemoryProgressStore::class)]
#[CoversClass(RulesQuizConflict::class)]
final class InMemoryProgressStoreTest extends TestCase
{
    public function testItSavesEachVersionOverThePreviousOne(): void
    {
        $store = new InMemoryProgressStore();
        $begun = $this->begun('member:7');

        self::assertNull($store->find('safety', 'member:7'));

        $store->save($begun);

        self::assertSame($begun, $store->find('safety', 'member:7'));
        self::assertNull($store->find('other', 'member:7'));
        self::assertNull($store->find('safety', 'member:8'));

        $answered = $begun->answer('combat', true, new DateTimeImmutable());
        $store->save($answered);

        self::assertSame($answered, $store->find('safety', 'member:7'));
    }

    public function testItRefusesAVersionThatSkipsOne(): void
    {
        $store = new InMemoryProgressStore();
        $answered = $this->begun('member:7')->answer('combat', true, new DateTimeImmutable());

        $this->expectException(RulesQuizConflict::class);
        $this->expectExceptionMessageIsOrContains('The progress of "member:7" in the rules quiz "safety" is at version 0, not 1.');

        $store->save($answered);
    }

    public function testItRefusesTheSameVersionTwice(): void
    {
        $store = new InMemoryProgressStore();
        $store->save($this->begun('member:7'));

        $this->expectException(RulesQuizConflict::class);
        $this->expectExceptionMessageIsOrContains('is at version 1, not 0.');

        $store->save($this->begun('member:7'));
    }

    public function testItErasesAParticipantInEveryQuiz(): void
    {
        $store = new InMemoryProgressStore();
        $store->save($this->begun('member:7'));
        $store->save($this->begun('member:7', 'other'));
        $store->save($this->begun('member:8'));

        self::assertSame(2, $store->eraseParticipant('member:7'));
        self::assertNull($store->find('safety', 'member:7'));
        self::assertNull($store->find('other', 'member:7'));
        self::assertNotNull($store->find('safety', 'member:8'));
        self::assertSame(0, $store->eraseParticipant('member:7'));
    }

    private function begun(string $participant, string $quiz = 'safety'): Progress
    {
        return Progress::none($quiz, $participant)->begin(Attempt::begin(1, Quizzes::safety(), ['night', 'stop-word', 'pyro'], new DateTimeImmutable()));
    }
}
