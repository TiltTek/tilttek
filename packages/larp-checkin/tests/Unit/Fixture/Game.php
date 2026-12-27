<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit\Fixture;

use DateTimeImmutable;
use Phil\Checkin\CheckIn;
use Phil\Checkin\CheckpointId;
use Phil\Checkin\Credential;
use Phil\Checkin\DeviceId;
use Phil\Checkin\Direction;
use Phil\Checkin\InMemoryCheckInLedger;
use Phil\Checkin\ScanId;
use Phil\Checkin\ScanOutcome;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpCheckin\LarpAttributes;
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\Store\InMemoryRoster;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\Quiz\Answer\ChoiceAnswer;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

/**
 * A small game for the tests: four participants, a rules quiz of two true-or-false questions, and a ledger the gates
 * write to.
 */
final readonly class Game
{
    public MockClock $clock;

    public InMemoryRoster $roster;

    public RulesQuizzes $quizzes;

    public InMemoryCheckInLedger $ledger;

    public function __construct(Participant ...$participants)
    {
        $this->clock = new MockClock('2027-05-01 10:00:00 UTC');
        $this->roster = new InMemoryRoster(...([] === $participants ? self::participants() : $participants));
        $quiz = new RulesQuiz('safety', '2027', [
            new RuleQuestion(SingleChoiceQuestion::trueOrFalse('stop', 'Does "stop" stop the game?', true), 'calls', 'It does.', null, true),
            new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Is there combat at night?', true), 'combat', 'There is.'),
        ], 2, 2);
        $this->quizzes = new RulesQuizzes(new InMemoryRulesQuizCatalog($quiz), new InMemoryProgressStore(), new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        }, $this->clock);
        $this->ledger = new InMemoryCheckInLedger();
    }

    /**
     * Ana, a player of the wolves who did everything; Ben, a player of the ravens without the quiz; Cid, a minor
     * non-player without a faction nor a waiver; Dee, of the team.
     *
     * @return list<Participant>
     */
    public static function participants(): array
    {
        return [
            Participant::of('ticket-ana', 'member:ana', Role::Player, 'Wolves', true, true),
            Participant::of('ticket-ben', 'member:ben', Role::Player, 'Ravens', true, true),
            Participant::of('ticket-cid', 'member:cid', Role::NonPlayer),
            Participant::of('ticket-dee', 'member:dee', Role::Staff, null, true, true),
        ];
    }

    public function attributes(): LarpAttributes
    {
        return new LarpAttributes($this->roster, $this->quizzes, 'safety');
    }

    public function pass(string $participant): void
    {
        $this->quizzes->begin('safety', $participant);
        $this->quizzes->answer('safety', $participant, ChoiceAnswer::of('true'));
        $this->quizzes->answer('safety', $participant, ChoiceAnswer::of('true'));
    }

    /**
     * Records a scan of a credential at the main gate, decided on its attendance in the ledger.
     */
    public function scan(string $credentialId, ScanOutcome $outcome = ScanOutcome::Admitted, string $at = '2027-05-01 10:00:00 UTC', bool $offline = false, ?Direction $direction = null): void
    {
        $credential = Credential::of($credentialId, null, [CheckpointId::of('gate')], null, null, null);
        $direction ??= ScanOutcome::CheckedOut === $outcome || ScanOutcome::NotInside === $outcome ? Direction::Out : Direction::In;
        $seen = $this->ledger->attendance($credentialId);
        $when = new DateTimeImmutable($at);

        $this->ledger->append(CheckIn::decided(ScanId::generate(), $credential, CheckpointId::of('gate'), $direction, $outcome, DeviceId::of('gate-1'), $when, $when, $seen, $offline));
    }
}
