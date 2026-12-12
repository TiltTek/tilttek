<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Enrolment;
use Tilttek\Quests\Evaluator;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestReader;
use Tilttek\Quests\Quests;
use Tilttek\Quests\QuestState;
use Tilttek\Quests\Tests\Unit\Fixture\Kit;
use Tilttek\Quests\Window;

#[CoversClass(Quest::class)]
#[CoversClass(QuestReader::class)]
#[CoversClass(Enrolment::class)]
#[CoversClass(Quests::class)]
#[CoversClass(Evaluator::class)]
#[CoversClass(Window::class)]
final class TimeLimitTest extends TestCase
{
    public function testOnlyTheActivityWithinTheTimeLimitCounts(): void
    {
        $kit = Kit::of(['three' => ['admission' => 'accept', 'time_limit' => 'P7D', 'steps' => [['verbs' => ['game.played'], 'count' => 3]]]]);
        $member = Kit::ref('member:1');
        $kit->at('2026-11-01 10:00');
        $enrolment = $kit->quests->accept($member, 'three');
        $quest = $kit->catalog->get('three');

        self::assertEquals(new DateTimeImmutable('2026-11-08 10:00 UTC'), $enrolment->deadline($quest));
        self::assertEquals(new Window(new DateTimeImmutable('2026-11-01 10:00 UTC'), new DateTimeImmutable('2026-11-08 10:00 UTC')), $enrolment->window($quest));

        $kit->record('g1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('g2', 'member:1', 'game.played', '2026-11-08 09:59:59');
        $kit->record('g3', 'member:1', 'game.played', '2026-11-08 10:00');

        $status = $kit->quests->status($member, 'three');
        self::assertSame(QuestState::Expired, $status->state);
        self::assertSame(2, $status->progress->steps[0]->value);

        // Accepting again starts over, from now on.
        $kit->at('2026-11-09 10:00');
        $again = $kit->quests->accept($member, 'three');
        self::assertEquals(new DateTimeImmutable('2026-11-09 10:00 UTC'), $again->acceptedAt);
        self::assertSame(QuestState::UnderWay, $kit->quests->status($member, 'three')->state);
        self::assertSame(0, $kit->quests->status($member, 'three')->progress->steps[0]->value);

        foreach (['g4' => '2026-11-10 10:00', 'g5' => '2026-11-11 10:00', 'g6' => '2026-11-16 09:00'] as $key => $at) {
            $kit->record($key, 'member:1', 'game.played', $at);
        }

        self::assertSame(QuestState::Completed, $kit->quests->status($member, 'three')->state);
    }

    public function testTheEarlierOfTheAbandonmentAndTheDeadlineEndsTheWindow(): void
    {
        $quest = new QuestReader()->read('q', ['admission' => 'accept', 'time_limit' => 'P2D', 'steps' => [['verbs' => ['game.played']]]]);
        $enrolment = new Enrolment('q', Kit::ref('member:1'), new DateTimeImmutable('2026-11-01 10:00 UTC'));
        $early = $enrolment->abandon(new DateTimeImmutable('2026-11-02 10:00 UTC'));
        $late = $enrolment->abandon(new DateTimeImmutable('2026-11-05 10:00 UTC'));
        $atDeadline = $enrolment->abandon(new DateTimeImmutable('2026-11-03 10:00 UTC'));

        self::assertEquals(new DateTimeImmutable('2026-11-02 10:00 UTC'), $early->window($quest)->until);
        self::assertEquals(new DateTimeImmutable('2026-11-03 10:00 UTC'), $late->window($quest)->until);
        self::assertEquals(new DateTimeImmutable('2026-11-03 10:00 UTC'), $atDeadline->window($quest)->until);
        self::assertFalse($early->hasExpired($quest, new DateTimeImmutable('2026-11-04 10:00 UTC')));
        self::assertFalse($enrolment->hasExpired($quest, new DateTimeImmutable('2026-11-03 09:59:59 UTC')));
        self::assertTrue($enrolment->hasExpired($quest, new DateTimeImmutable('2026-11-03 10:00 UTC')));

        $unlimited = new QuestReader()->read('u', ['admission' => 'accept', 'steps' => [['verbs' => ['game.played']]]]);
        self::assertNull($enrolment->deadline($unlimited));
        self::assertFalse($enrolment->hasExpired($unlimited, new DateTimeImmutable('2030-01-01 UTC')));
        self::assertEquals(new Window(new DateTimeImmutable('2026-11-01 10:00 UTC')), $enrolment->window($unlimited));
        self::assertEquals(new DateTimeImmutable('2026-11-02 10:00 UTC'), $early->window($unlimited)->until);
    }

    public function testATeamMemberHasTheTimeLimitFromTheirOwnAcceptance(): void
    {
        $kit = Kit::of(['raid' => ['kind' => 'team', 'time_limit' => 'PT2H', 'steps' => [['verbs' => ['game.played'], 'count' => 2]]]]);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 10:00');
        $kit->quests->accept(Kit::ref('member:1'), 'raid', $red);
        $kit->at('2026-11-01 11:00');
        $kit->quests->accept(Kit::ref('member:2'), 'raid', $red);

        $kit->record('g1', 'member:1', 'game.played', '2026-11-01 12:30');
        $kit->record('g2', 'member:2', 'game.played', '2026-11-01 12:45');

        self::assertSame(1, $kit->quests->status(Kit::ref('member:2'), 'raid')->progress->steps[0]->value);
        self::assertSame(QuestState::Expired, $kit->quests->status(Kit::ref('member:1'), 'raid')->state);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): iterable
    {
        $steps = [['verbs' => ['game.played']]];

        yield 'automatic' => [['time_limit' => 'P7D', 'steps' => $steps], 'Only a quest accepted, and no duel, has a time limit; "q" is not one.'];
        yield 'duel' => [['kind' => 'duel', 'time_limit' => 'P7D', 'steps' => $steps], 'Only a quest accepted, and no duel, has a time limit; "q" is not one.'];
        yield 'not a duration' => [['admission' => 'accept', 'time_limit' => 'seven days', 'steps' => $steps], '"seven days" is not an ISO 8601 duration like "P7D".'];
        yield 'no time' => [['admission' => 'accept', 'time_limit' => 'P0D', 'steps' => $steps], 'A time limit lasts some time; "P0D" is no time.'];
        yield 'not a string' => [['admission' => 'accept', 'time_limit' => 7, 'steps' => $steps], 'The "time_limit" of "q" is a string.'];
        yield 'together not a boolean' => [['kind' => 'team', 'together' => 'yes', 'steps' => $steps], 'The "together" of "q" is true or false.'];
    }

    /**
     * @param array<string, mixed> $definition
     */
    #[DataProvider('refusals')]
    public function testAnInvalidTimeLimitIsRefused(array $definition, string $message): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains($message);

        new QuestReader()->read('q', $definition);
    }
}
