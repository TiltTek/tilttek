<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Attempt;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Pass;
use Tilttek\LarpRulesQuiz\Progress;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;
use Tilttek\LarpRulesQuiz\TopicState;

#[CoversClass(Progress::class)]
#[CoversClass(Pass::class)]
final class ProgressTest extends TestCase
{
    private DateTimeImmutable $at;

    #[Override]
    protected function setUp(): void
    {
        $this->at = new DateTimeImmutable('2027-05-01T10:00:00.000+00:00');
    }

    public function testNoProgressHasNothingAtVersionZero(): void
    {
        $progress = Progress::none('safety', 'member:7');

        self::assertSame('safety', $progress->quiz);
        self::assertSame('member:7', $progress->participant);
        self::assertSame(0, $progress->memory->count());
        self::assertNull($progress->attempt);
        self::assertNull($progress->open());
        self::assertSame(0, $progress->attempts);
        self::assertNull($progress->pass);
        self::assertSame(0, $progress->version);
    }

    public function testItRefusesBadIdentifiers(): void
    {
        try {
            Progress::none('a quiz', 'member:7');
            self::fail('A quiz identifier with a space passed.');
        } catch (InvalidRulesQuiz $invalidRulesQuiz) {
            self::assertStringContainsString('rules quiz', $invalidRulesQuiz->getMessage());
        }

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a participant is');

        Progress::none('safety', 'member 7');
    }

    public function testEachChangeIsOneVersionLater(): void
    {
        $none = Progress::none('safety', 'member:7');
        $begun = $none->begin($this->attemptNumber(1));

        self::assertSame(1, $begun->version);
        self::assertSame(1, $begun->attempts);
        self::assertSame(1, $begun->open()?->number);
        self::assertSame(0, $none->version);

        $answered = $begun->answer('combat', false, $this->at);

        self::assertSame(2, $answered->version);
        self::assertSame(['night' => false], $answered->open()?->answers);
        self::assertSame(TopicState::Missed, $answered->memory->stateOf('combat'));
        self::assertSame(1, $answered->attempts);
        self::assertSame('safety', $answered->quiz);
        self::assertSame('member:7', $answered->participant);
    }

    public function testAFinishedPassingAttemptRecordsThePass(): void
    {
        $later = $this->at->modify('+3 minutes');
        $progress = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))
            ->answer('combat', true, $this->at)
            ->answer('calls', true, $this->at)
            ->answer('props', false, $later);

        self::assertNull($progress->open());
        self::assertTrue($progress->attempt?->isFinished());
        self::assertEquals(new Pass('2027', 1, $later), $progress->pass);
        self::assertSame(TopicState::Missed, $progress->memory->stateOf('props'));
    }

    public function testAFailedAttemptKeepsTheEarlierPass(): void
    {
        $passed = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))
            ->answer('combat', true, $this->at)->answer('calls', true, $this->at)->answer('props', true, $this->at);
        $failed = $passed->begin($this->attemptNumber(2))
            ->answer('combat', false, $this->at)->answer('calls', false, $this->at)->answer('props', false, $this->at);

        self::assertSame(1, $failed->pass?->attempt);
        self::assertSame(2, $failed->attempts);
    }

    public function testAnOpenAttemptHasNoPassYet(): void
    {
        $progress = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))
            ->answer('combat', true, $this->at)->answer('calls', true, $this->at);

        self::assertNull($progress->pass);
    }

    public function testANewAttemptTakesThePlaceOfAnUnfinishedOne(): void
    {
        $progress = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))->answer('combat', true, $this->at)->begin($this->attemptNumber(2));

        self::assertSame(2, $progress->open()?->number);
        self::assertSame([], $progress->open()->answers);
        self::assertSame(2, $progress->attempts);
        self::assertSame(TopicState::Known, $progress->memory->stateOf('combat'));
    }

    public function testItRefusesAnAttemptOutOfTurn(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The next attempt of "member:7" is number 1, not 2.');

        Progress::none('safety', 'member:7')->begin($this->attemptNumber(2));
    }

    public function testItRefusesAnAnswerWithoutAnAttempt(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('"member:7" has no attempt under way.');

        Progress::none('safety', 'member:7')->answer('combat', true, $this->at);
    }

    public function testItReadsWhatItWrites(): void
    {
        $none = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1));
        $passed = $none->answer('combat', true, $this->at)->answer('calls', true, $this->at)->answer('props', false, $this->at->modify('+1 second'));

        self::assertSame([
            'quiz' => 'safety',
            'participant' => 'member:7',
            'memory' => ['combat' => 'known', 'calls' => 'known', 'props' => 'missed'],
            'attempt' => $passed->attempt?->toArray(),
            'attempts' => 1,
            'pass' => ['rules_version' => '2027', 'attempt' => 1, 'at' => '2027-05-01T10:00:01.000+00:00'],
            'version' => 4,
        ], $passed->toArray());
        self::assertNull($none->toArray()['pass']);
        self::assertEquals($none, Progress::fromArray($none->toArray()));
        self::assertEquals($passed, Progress::fromArray($passed->toArray()));
    }

    public function testItReadsAProgressThatBeganNothing(): void
    {
        $none = Progress::none('safety', 'member:7');

        self::assertNull($none->toArray()['attempt']);
        self::assertSame(0, $none->toArray()['attempts']);

        $stored = [...$none->toArray(), 'version' => 1];
        $read = Progress::fromArray($stored);

        self::assertNull($read->attempt);
        self::assertSame(0, $read->attempts);
        self::assertSame($stored, $read->toArray());
    }

    public function testItReadsAProgressWithoutMemory(): void
    {
        $stored = Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))->toArray();
        unset($stored['memory']);

        self::assertSame(0, Progress::fromArray($stored)->memory->count());
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function badStoredProgresses(): iterable
    {
        $at = new DateTimeImmutable('2027-05-01T10:00:00.000+00:00');
        $attempt = Attempt::begin(1, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $at);
        $valid = Progress::none('safety', 'member:7')->begin($attempt)->toArray();
        $pass = ['rules_version' => '2027', 'attempt' => 1, 'at' => '2027-05-01T10:00:00.000+00:00'];

        yield 'no quiz' => [[...$valid, 'quiz' => null]];
        yield 'quiz not an identifier' => [[...$valid, 'quiz' => 'a quiz']];
        yield 'no participant' => [[...$valid, 'participant' => 7]];
        yield 'participant not an identifier' => [[...$valid, 'participant' => 'member 7']];
        yield 'memory not a list' => [[...$valid, 'memory' => 'none']];
        yield 'bad memory' => [[...$valid, 'memory' => ['combat' => 'unsure']]];
        yield 'attempt not a list' => [[...$valid, 'attempt' => 'one']];
        yield 'bad attempt' => [[...$valid, 'attempt' => ['number' => 1]]];
        yield 'attempts not an integer' => [[...$valid, 'attempts' => '1']];
        yield 'attempts other than the number of the attempt' => [[...$valid, 'attempts' => 2]];
        yield 'fewer attempts than the number of the attempt' => [[...$valid, 'attempts' => 0]];
        yield 'a negative count of attempts without an attempt' => [[...$valid, 'attempt' => null, 'attempts' => -1]];
        yield 'attempts without an attempt' => [[...$valid, 'attempt' => null]];
        yield 'version 0' => [[...$valid, 'version' => 0]];
        yield 'version not an integer' => [[...$valid, 'version' => '1']];
        yield 'pass not a list' => [[...$valid, 'pass' => 'yes']];
        yield 'pass without a version' => [[...$valid, 'pass' => [...$pass, 'rules_version' => null]]];
        yield 'pass version not an identifier' => [[...$valid, 'pass' => [...$pass, 'rules_version' => '20 27']]];
        yield 'pass attempt 0' => [[...$valid, 'pass' => [...$pass, 'attempt' => 0]]];
        yield 'pass attempt not an integer' => [[...$valid, 'pass' => [...$pass, 'attempt' => '1']]];
        yield 'pass attempt not begun' => [[...$valid, 'pass' => [...$pass, 'attempt' => 2]]];
        yield 'pass time not text' => [[...$valid, 'pass' => [...$pass, 'at' => 12]]];
        yield 'pass time not a time' => [[...$valid, 'pass' => [...$pass, 'at' => 'now']]];
    }

    /**
     * @param array<mixed> $stored
     */
    #[DataProvider('badStoredProgresses')]
    public function testItRefusesABadStoredProgress(array $stored): void
    {
        $this->expectException(InvalidRulesQuiz::class);

        Progress::fromArray($stored);
    }

    public function testItReadsAPassOfTheLastAttempt(): void
    {
        $stored = [...Progress::none('safety', 'member:7')->begin($this->attemptNumber(1))->toArray(), 'pass' => ['rules_version' => '2026', 'attempt' => 1, 'at' => '2027-05-01T10:00:00.000+00:00']];

        self::assertSame('2026', Progress::fromArray($stored)->pass?->rulesVersion);
    }

    private function attemptNumber(int $number): Attempt
    {
        return Attempt::begin($number, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $this->at);
    }
}
