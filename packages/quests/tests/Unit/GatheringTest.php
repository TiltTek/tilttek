<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Enrolment;
use Tilttek\Quests\Erasure;
use Tilttek\Quests\Evaluator;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Exception\QuestRefused;
use Tilttek\Quests\Gathering\Answer;
use Tilttek\Quests\Gathering\Gathering;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestReader;
use Tilttek\Quests\Quests;
use Tilttek\Quests\QuestState;
use Tilttek\Quests\Store\InMemoryInvitationStore;
use Tilttek\Quests\Tests\Unit\Fixture\Kit;
use Tilttek\Quests\Tests\Unit\Fixture\Roster;
use Tilttek\Quests\Tests\Unit\Fixture\Teams;

#[CoversClass(Quests::class)]
#[CoversClass(Quest::class)]
#[CoversClass(QuestReader::class)]
#[CoversClass(Evaluator::class)]
#[CoversClass(Gathering::class)]
#[CoversClass(Invitation::class)]
#[CoversClass(Answer::class)]
#[CoversClass(InMemoryInvitationStore::class)]
#[CoversClass(Erasure::class)]
final class GatheringTest extends TestCase
{
    private const array RAID = ['raid' => ['kind' => 'team', 'together' => true, 'steps' => [['verbs' => ['game.played'], 'count' => 2]]]];

    public function testATeamQuestStartsOnceEveryInviteeHasAnswered(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $gathering = $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3')]);

        self::assertFalse($gathering->isStarted());
        self::assertEquals(Kit::ref('member:1'), $gathering->leader());
        self::assertSame(['member:2', 'member:3'], array_map(static fn (Invitation $invitation): string => $invitation->member->toString(), $gathering->pending()));
        self::assertSame(QuestState::Gathering, $kit->quests->status(Kit::ref('member:2'), 'raid')->state);
        self::assertEquals($red, $kit->quests->status(Kit::ref('member:2'), 'raid')->team);
        self::assertSame(QuestState::Available, $kit->quests->status(Kit::ref('member:4'), 'raid')->state);

        // Before the start, nobody's activity counts.
        $kit->record('g1', 'member:1', 'game.played', '2026-11-01 10:00');
        $kit->at('2026-11-01 11:00');
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);
        self::assertSame(QuestState::Gathering, $kit->quests->status(Kit::ref('member:2'), 'raid')->state);

        $kit->at('2026-11-01 12:00');
        $started = $kit->quests->respond(Kit::ref('member:3'), 'raid', false);

        self::assertEquals(new DateTimeImmutable('2026-11-01 12:00 UTC'), $started->startedAt);
        self::assertSame([], $started->pending());
        self::assertEquals(new Enrolment('raid', Kit::ref('member:2'), new DateTimeImmutable('2026-11-01 12:00 UTC'), $red), $kit->enrolments->find('raid', Kit::ref('member:2')));
        self::assertEquals(new DateTimeImmutable('2026-11-01 12:00 UTC'), $kit->enrolments->find('raid', Kit::ref('member:1'))?->acceptedAt);
        self::assertNull($kit->enrolments->find('raid', Kit::ref('member:3')));
        self::assertSame(QuestState::UnderWay, $kit->quests->status(Kit::ref('member:1'), 'raid')->state);
        self::assertSame(QuestState::Available, $kit->quests->status(Kit::ref('member:3'), 'raid')->state);

        $kit->record('g2', 'member:2', 'game.played', '2026-11-01 13:00');
        self::assertSame(1, $kit->quests->status(Kit::ref('member:1'), 'raid')->progress->steps[0]->value);

        // Once started, a member who declined joins it by accepting it.
        $kit->at('2026-11-01 14:00');
        $kit->quests->accept(Kit::ref('member:3'), 'raid', $red);
        $kit->record('g3', 'member:3', 'game.played', '2026-11-01 15:00');
        self::assertSame(QuestState::Completed, $kit->quests->status(Kit::ref('member:2'), 'raid')->state);
    }

    public function testTheLeaderStartsTheQuestWithoutWaiting(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3')]);
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);

        $kit->at('2026-11-01 10:00');

        $started = $kit->quests->start(Kit::ref('member:1'), 'raid');

        self::assertEquals(new DateTimeImmutable('2026-11-01 10:00 UTC'), $started->startedAt);
        self::assertCount(1, $started->pending());
        self::assertCount(2, $kit->enrolments->ofQuest('raid'));

        // A late yes joins from the answer on.
        $kit->at('2026-11-01 11:00');
        $kit->quests->respond(Kit::ref('member:3'), 'raid', true);
        self::assertEquals(new DateTimeImmutable('2026-11-01 11:00 UTC'), $kit->enrolments->find('raid', Kit::ref('member:3'))?->acceptedAt);
        self::assertEquals(new DateTimeImmutable('2026-11-01 10:00 UTC'), $kit->quests->gathering('raid', $red)->startedAt);
    }

    public function testAnInviteeWhoLeftTheTeamNoLongerAcceptsButStillDeclines(): void
    {
        $roster = new Roster();
        $kit = Kit::of(self::RAID, teams: $roster);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:4')]);
        $kit->quests->start(Kit::ref('member:1'), 'raid');

        $roster->leave('member:2', 'team:red');
        $roster->leave('member:3', 'team:red');

        $this->assertRefusedWith('The member does not belong to the team "team:red"', static fn (): Gathering => $kit->quests->respond(Kit::ref('member:2'), 'raid', true));
        self::assertNull($kit->enrolments->find('raid', Kit::ref('member:2')));
        self::assertFalse($kit->evaluator->invitations->find('raid', Kit::ref('member:2'))?->isAnswered());

        $kit->quests->respond(Kit::ref('member:3'), 'raid', false);
        self::assertSame(Answer::Declined, $kit->evaluator->invitations->find('raid', Kit::ref('member:3'))?->answer);

        $kit->quests->respond(Kit::ref('member:4'), 'raid', true);
        self::assertInstanceOf(Enrolment::class, $kit->enrolments->find('raid', Kit::ref('member:4')));
    }

    public function testALeaderWhoLeftTheTeamNoLongerStartsItsQuestNorHandsItsLeadOver(): void
    {
        $roster = new Roster();
        $kit = Kit::of(self::RAID, teams: $roster);
        $kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), [Kit::ref('member:2'), Kit::ref('member:3')]);

        $roster->leave('member:1', 'team:red');

        $this->assertRefusedWith('The member does not belong to the team "team:red"', static fn (): Gathering => $kit->quests->start(Kit::ref('member:1'), 'raid'));
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);
        $this->assertRefusedWith('The member does not belong to the team "team:red"', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:2')));
        self::assertEquals(Kit::ref('member:1'), $kit->quests->gathering('raid', Kit::ref('team:red'))->leader());
        self::assertFalse($kit->quests->gathering('raid', Kit::ref('team:red'))->isStarted());
        self::assertSame([], $kit->enrolments->ofQuest('raid'));
    }

    public function testTheStartEnrolsOnlyTheAcceptedWhoStillBelongAndKeepsTheEnrolmentsMade(): void
    {
        $roster = new Roster();
        $kit = Kit::of(self::RAID, teams: $roster);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:4')]);
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);
        $kit->quests->respond(Kit::ref('member:3'), 'raid', true);

        $roster->leave('member:1', 'team:red');
        $roster->leave('member:2', 'team:red');

        $started = $kit->quests->respond(Kit::ref('member:4'), 'raid', true);

        self::assertTrue($started->isStarted());
        self::assertSame(['member:3', 'member:4'], array_map(static fn (Enrolment $enrolment): string => $enrolment->member->toString(), $kit->enrolments->ofQuest('raid')));
        self::assertSame(Answer::Accepted, $kit->evaluator->invitations->find('raid', Kit::ref('member:2'))?->answer);

        $roster->leave('member:3', 'team:red');
        self::assertInstanceOf(Enrolment::class, $kit->enrolments->find('raid', Kit::ref('member:3')));
    }

    public function testALeaderAloneStartsAtOnceAndInvitingAgainKeepsTheAnswers(): void
    {
        $kit = Kit::of(self::RAID);
        $kit->at('2026-11-01 09:00');

        self::assertTrue($kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), [])->isStarted());

        $kit->quests->invite(Kit::ref('member:5'), 'raid', Kit::ref('team:blue'), [Kit::ref('member:6')]);
        $kit->quests->respond(Kit::ref('member:6'), 'raid', true);
        self::assertTrue($kit->quests->gathering('raid', Kit::ref('team:blue'))->isStarted());

        $kit->quests->invite(Kit::ref('member:7'), 'raid', Kit::ref('team:green'), [Kit::ref('member:8')]);
        $kit->at('2026-11-01 10:00');

        $again = $kit->quests->invite(Kit::ref('member:7'), 'raid', Kit::ref('team:green'), [Kit::ref('member:8'), Kit::ref('member:9')]);

        self::assertEquals(new DateTimeImmutable('2026-11-01 09:00 UTC'), $kit->evaluator->invitations->find('raid', Kit::ref('member:7'))?->invitedAt);
        self::assertEquals(new DateTimeImmutable('2026-11-01 09:00 UTC'), $kit->evaluator->invitations->find('raid', Kit::ref('member:8'))?->invitedAt);
        self::assertCount(2, $again->pending());
    }

    public function testALeaderInvitesAHundredMembersAtOnce(): void
    {
        $kit = Kit::of(self::RAID);
        $members = array_map(static fn (int $id): ResourceReference => Kit::ref('member:'.$id), range(2, 101));

        self::assertCount(100, $kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), $members)->pending());
    }

    public function testAMemberInvitedFirstLeadsOnceTheLeaderIsErased(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3')]);
        $kit->quests->erase(Kit::ref('member:1'));

        self::assertNull($kit->quests->gathering('raid', $red)->leader());

        $gathering = $kit->quests->invite(Kit::ref('member:2'), 'raid', $red, []);
        self::assertEquals(Kit::ref('member:2'), $gathering->leader());
        self::assertSame(Answer::Accepted, $kit->evaluator->invitations->find('raid', Kit::ref('member:2'))?->answer);
        self::assertFalse($gathering->isStarted());
    }

    public function testWhatTheGatheringCannotDoIsRefused(): void
    {
        $kit = Kit::of([
            ...self::RAID,
            'solo' => ['kind' => 'team', 'steps' => [['verbs' => ['game.played']]]],
            'later' => ['kind' => 'team', 'together' => true, 'opens' => '2027-01-01', 'steps' => [['verbs' => ['game.played']]]],
            'next' => ['kind' => 'team', 'together' => true, 'after' => 'solo', 'steps' => [['verbs' => ['game.played']]]],
        ], teams: new Teams(['team:red' => ['member:1', 'member:2', 'member:3', 'member:4'], 'team:blue' => ['member:4', 'member:5']]));
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2')]);
        $kit->quests->invite(Kit::ref('member:5'), 'raid', Kit::ref('team:blue'), [Kit::ref('member:4')]);

        $refusals = [
            '"solo" does not start together: its members accept it each on their own.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'solo', $red, []),
            '"later" is closed.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'later', $red, []),
            '"later" is closed. ' => static fn (): Gathering => $kit->quests->respond(Kit::ref('member:1'), 'later', true),
            '"later" is closed.  ' => static fn (): Gathering => $kit->quests->start(Kit::ref('member:1'), 'later'),
            '"next" opens once "solo" is accomplished.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'next', $red, []),
            'The member does not belong to the team "team:red"; a team quest is joined under a team of the member\'s.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:5'), 'raid', $red, []),
            'The member does not belong to the team "team:red"; a team quest is joined under a team of the member\'s. ' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:5')]),
            'Another member leads the team "team:red" to "raid".' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:3'), 'raid', $red, []),
            'The member "member:4" is invited to "raid" under another team.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:4')]),
            'A leader invites at most 100 members at once; 101 is too many.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, array_fill(0, 101, Kit::ref('member:2'))),
            'The member has no invitation to "raid" waiting for an answer.' => static fn (): Gathering => $kit->quests->respond(Kit::ref('member:3'), 'raid', true),
            'The member has no invitation to "raid" waiting for an answer. ' => static fn (): Gathering => $kit->quests->respond(Kit::ref('member:1'), 'raid', true),
            'The member leads no team to "raid".' => static fn (): Gathering => $kit->quests->start(Kit::ref('member:2'), 'raid'),
            'The member leads no team to "raid". ' => static fn (): Gathering => $kit->quests->start(Kit::ref('member:3'), 'raid'),
            '"raid" starts together: its leader invites the team, and it starts once every invitee has answered.' => static fn (): Enrolment => $kit->quests->accept(Kit::ref('member:2'), 'raid', $red),
        ];

        foreach ($refusals as $message => $ask) {
            try {
                $ask();
                self::fail('Expected a refusal: '.$message);
            } catch (QuestRefused $questRefused) {
                self::assertSame(trim($message), $questRefused->getMessage());
            }
        }

        $kit->quests->start(Kit::ref('member:1'), 'raid');
        $afterStart = [
            '"raid" started for the team "team:red": its members join it by accepting it.' => static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:3')]),
            '"raid" started for the team "team:red" already.' => static fn (): Gathering => $kit->quests->start(Kit::ref('member:1'), 'raid'),
        ];

        foreach ($afterStart as $message => $ask) {
            try {
                $ask();
                self::fail('Expected a refusal: '.$message);
            } catch (QuestRefused $questRefused) {
                self::assertSame($message, $questRefused->getMessage());
            }
        }
    }

    public function testAMemberWhoFollowsTheQuestIsNotInvited(): void
    {
        $kit = Kit::of(self::RAID);
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), []);
        $kit->quests->accept(Kit::ref('member:3'), 'raid', Kit::ref('team:red'));

        try {
            $kit->quests->invite(Kit::ref('member:5'), 'raid', Kit::ref('team:blue'), [Kit::ref('member:6'), Kit::ref('member:3')]);
            self::fail('Expected a refusal.');
        } catch (QuestRefused $questRefused) {
            self::assertSame('The member "member:3" follows "raid" already.', $questRefused->getMessage());
        }

        self::assertSame([], $kit->quests->gathering('raid', Kit::ref('team:blue'))->invitations);
    }

    public function testACompletedQuestTakesNoGathering(): void
    {
        $kit = Kit::of(['raid' => ['kind' => 'team', 'together' => true, 'steps' => [['verbs' => ['game.played']]]]]);
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), []);
        $kit->record('g1', 'member:1', 'game.played', '2026-11-01 10:00');

        $this->expectExceptionMessageIsOrContains('"raid" is accomplished already.');
        $kit->quests->invite(Kit::ref('member:2'), 'raid', Kit::ref('team:red'), []);
    }

    public function testOnlyATeamQuestStartsTogether(): void
    {
        $this->expectException(InvalidQuest::class);
        $this->expectExceptionMessageIsOrContains('Only a team quest starts together; "raid" is a personal quest.');

        new QuestReader()->read('raid', ['together' => true, 'steps' => [['verbs' => ['game.played']]]]);
    }

    public function testTheInvitationsAreExportedAndErased(): void
    {
        $kit = Kit::of(self::RAID);
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', Kit::ref('team:red'), [Kit::ref('member:2')]);

        $leader = $kit->quests->export(Kit::ref('member:1'))['invitations'];

        self::assertSame([[
            'quest' => 'raid',
            'team' => 'team:red',
            'member' => 'member:1',
            'invited_at' => '2026-11-01T09:00:00+00:00',
            'leads' => true,
            'answer' => 'accepted',
            'answered_at' => '2026-11-01T09:00:00+00:00',
        ]], array_map(static fn (Invitation $invitation): array => $invitation->toArray(), $leader));
        self::assertNull($kit->quests->export(Kit::ref('member:2'))['invitations'][0]->toArray()['answered_at']);
        self::assertEquals(new Erasure(0, 0, 0, 0, 1), $kit->quests->erase(Kit::ref('member:2')));
        self::assertSame([], $kit->quests->export(Kit::ref('member:2'))['invitations']);
    }

    private function assertRefusedWith(string $message, callable $call): void
    {
        try {
            $call();
            self::fail('The call was not refused.');
        } catch (QuestRefused $questRefused) {
            self::assertStringContainsString($message, $questRefused->getMessage());
        }
    }
}
