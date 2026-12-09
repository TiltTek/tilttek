<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Benchmark;

use DateTimeImmutable;
use Phil\Checkin\Attendance;
use Phil\Checkin\CheckIn;
use Phil\Checkin\CheckpointId;
use Phil\Checkin\Credential;
use Phil\Checkin\DeviceId;
use Phil\Checkin\Direction;
use Phil\Checkin\InMemoryCheckInLedger;
use Phil\Checkin\ScanId;
use Phil\Checkin\ScanOutcome;
use Phil\CheckinBundle\Infrastructure\Rules\CheckpointRules;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpCheckin\AttendanceAwards;
use Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes;
use Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules;
use Tilttek\LarpCheckin\EntryDesk;
use Tilttek\LarpCheckin\EntryRulebook;
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\LarpAttributes;
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\SiteRegister;
use Tilttek\LarpCheckin\Store\InMemoryRoster;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

/**
 * What the hot paths cost on a large game: 5 000 participants, half of them inside; a rulebook of 100 checkpoints of
 * 20 factions read back, a credential judged at the gate by the bundle and explained by the desk, the safety list,
 * and the award of the game.
 */
final readonly class LarpCheckinBench
{
    /** @var array<mixed> */
    private array $stored;

    private SiteRegister $register;

    private AttendanceAwards $awards;

    private CheckpointRules $rules;

    private EntryDesk $desk;

    public function __construct()
    {
        $factions = array_map(static fn (int $f): string => 'Faction '.$f, range(1, 20));
        $participants = [];
        $ledger = new InMemoryCheckInLedger();
        $at = new DateTimeImmutable('2027-05-01 10:00:00 UTC');

        for ($i = 0; $i < 5_000; ++$i) {
            $participants[] = Participant::of('t'.$i, 'p'.$i, Role::cases()[$i % 3], $factions[$i % 20], true, true);

            if (0 === $i % 2) {
                $ledger->append(CheckIn::decided(ScanId::generate(), Credential::of('t'.$i), CheckpointId::of('gate'), Direction::In, ScanOutcome::Admitted, DeviceId::of('gate-1'), $at, $at, Attendance::none()));
            }
        }

        $rulebook = EntryRulebook::empty();

        for ($c = 0; $c < 100; ++$c) {
            $rulebook = $rulebook->with('c'.$c, EntryRules::open()->withRulesQuiz()->withWaiver()->withRoles(Role::Player, Role::Staff)->withFactions(...$factions));
        }

        $this->stored = $rulebook->toArray();
        $roster = new InMemoryRoster(...$participants);
        $clock = new MockClock($at);
        $quizzes = new RulesQuizzes(new InMemoryRulesQuizCatalog(new RulesQuiz('safety', '2027', [
            new RuleQuestion(SingleChoiceQuestion::trueOrFalse('stop', 'Does "stop" stop the game?', true), 'calls', 'It does.', null, true),
        ], 1, 1)), new InMemoryProgressStore(), new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        }, $clock);
        $attributes = new LarpAttributes($roster, $quizzes, 'safety');
        $this->register = new SiteRegister($ledger, $roster);
        $this->awards = new AttendanceAwards($this->register, $clock);
        $this->rules = new CheckpointRules(new RulebookAdmissionRules($rulebook), $clock, new LarpCredentialAttributes($attributes));
        $this->desk = new EntryDesk($rulebook, $attributes);
    }

    public function benchReadBackARulebook(): void
    {
        EntryRulebook::fromArray($this->stored);
    }

    public function benchJudgeAndExplainAtTheGate(): void
    {
        $this->rules->admits(CheckpointId::of('c99'), Credential::of('t4999'));
        $this->desk->refusals('t4999', CheckpointId::of('c99'));
    }

    public function benchSafetyList(): void
    {
        $this->register->onSite();
    }

    public function benchAwardTheGame(): void
    {
        $this->awards->award('game:1', 3, 'p0', 'Spring game.');
    }
}
