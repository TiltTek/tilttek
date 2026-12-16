<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Quests\Contract\TeamMembership;
use Tilttek\Quests\Exception\QuestRefused;
use Tilttek\Quests\Gathering\Gathering;
use Tilttek\Quests\Gathering\Invitation;
use Tilttek\Quests\Quests;
use Tilttek\Quests\Tests\Unit\Fixture\Kit;

/**
 * The lead of a gathering, handed over by its leader or passed on when the leader is erased (Q117 of the round 118).
 */
#[CoversClass(Quests::class)]
#[CoversClass(Gathering::class)]
#[CoversClass(Invitation::class)]
final class LeadTest extends TestCase
{
    private const array RAID = ['raid' => ['kind' => 'team', 'together' => true, 'steps' => [['verbs' => ['game.played'], 'count' => 2]]]];

    public function testTheLeaderHandsTheLeadToAnInviteeWhoAccepted(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3')]);
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);

        $gathering = $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:2'));

        self::assertEquals(Kit::ref('member:2'), $gathering->leader());
        self::assertSame(['member:2'], $this->leaders($gathering));
        self::assertFalse($gathering->isStarted());
        self::assertTrue($kit->evaluator->invitations->find('raid', Kit::ref('member:1'))?->isAccepted());
        self::assertEquals(new DateTimeImmutable('2026-11-01 09:00 UTC'), $kit->evaluator->invitations->find('raid', Kit::ref('member:2'))?->answeredAt);

        // The new leader invites and starts; the former one no longer does.
        $kit->quests->invite(Kit::ref('member:2'), 'raid', $red, [Kit::ref('member:4')]);
        $this->assertRefused('The member leads no team to "raid".', static fn (): Gathering => $kit->quests->start(Kit::ref('member:1'), 'raid'));
        $this->assertRefused('Another member leads the team "team:red" to "raid".', static fn (): Gathering => $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, []));

        $kit->at('2026-11-01 10:00');
        self::assertEquals(new DateTimeImmutable('2026-11-01 10:00 UTC'), $kit->quests->start(Kit::ref('member:2'), 'raid')->startedAt);
        self::assertCount(2, $kit->enrolments->ofQuest('raid'));
    }

    public function testWhatAHandOverCannotDoIsRefused(): void
    {
        $leaving = new class implements TeamMembership {
            /** @var list<string> */
            public array $gone = [];

            public function isMember(ResourceReference $member, ResourceReference $team): bool
            {
                return !\in_array($member->toString(), $this->gone, true);
            }
        };
        $kit = Kit::of([
            ...self::RAID,
            'solo' => ['kind' => 'team', 'steps' => [['verbs' => ['game.played']]]],
            'later' => ['kind' => 'team', 'together' => true, 'opens' => '2027-01-01', 'steps' => [['verbs' => ['game.played']]]],
        ], teams: $leaving);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:4'), Kit::ref('member:7')]);
        $kit->quests->respond(Kit::ref('member:3'), 'raid', false);
        $kit->quests->respond(Kit::ref('member:4'), 'raid', true);
        $kit->quests->respond(Kit::ref('member:7'), 'raid', true);
        $kit->quests->invite(Kit::ref('member:5'), 'raid', Kit::ref('team:blue'), [Kit::ref('member:6')]);
        $kit->quests->respond(Kit::ref('member:6'), 'raid', true);
        $leaving->gone[] = 'member:7';

        $goesTo = 'The lead of "raid" goes to another member of the team who accepted it.';
        $refusals = [
            [$goesTo, static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:2'))],
            [$goesTo, static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:3'))],
            [$goesTo, static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:6'))],
            [$goesTo, static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:8'))],
            [$goesTo, static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:1'))],
            ['The member does not belong to the team "team:red"; a team quest is joined under a team of the member\'s.', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:7'))],
            ['The member leads no team to "raid".', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:4'), 'raid', Kit::ref('member:1'))],
            ['The member leads no team to "raid".', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:9'), 'raid', Kit::ref('member:4'))],
            ['"solo" does not start together: its members accept it each on their own.', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'solo', Kit::ref('member:4'))],
            ['"later" is closed.', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'later', Kit::ref('member:4'))],
        ];

        foreach ($refusals as [$message, $ask]) {
            $this->assertRefused($message, $ask);
        }

        self::assertSame(['member:1'], $this->leaders($kit->quests->gathering('raid', $red)));

        $kit->quests->start(Kit::ref('member:1'), 'raid');
        $this->assertRefused('"raid" started for the team "team:red" already.', static fn (): Gathering => $kit->quests->handOver(Kit::ref('member:1'), 'raid', Kit::ref('member:4')));
    }

    public function testTheLeadPassesToTheInviteeWhoAcceptedFirstWhenTheLeaderIsErased(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:4'), Kit::ref('member:5')]);
        $kit->at('2026-11-01 10:00');
        $kit->quests->respond(Kit::ref('member:4'), 'raid', true);
        $kit->quests->respond(Kit::ref('member:3'), 'raid', true);
        $kit->at('2026-11-01 11:00');
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);

        $kit->quests->erase(Kit::ref('member:1'));

        $gathering = $kit->quests->gathering('raid', $red);

        // Members 3 and 4 accepted at the same moment: the reference breaks the tie.
        self::assertSame(['member:3'], $this->leaders($gathering));
        self::assertFalse($gathering->isStarted());

        $kit->at('2026-11-01 12:00');
        self::assertTrue($kit->quests->start(Kit::ref('member:3'), 'raid')->isStarted());

        // Erasing a former leader once the lead passed leaves the new one in place.
        $kit->quests->erase(Kit::ref('member:2'));
        self::assertSame(['member:3'], $this->leaders($kit->quests->gathering('raid', $red)));
    }

    public function testTheEarliestAnswerWinsOverTheReference(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:8'), Kit::ref('member:9')]);
        $kit->at('2026-11-01 09:30');
        $kit->quests->respond(Kit::ref('member:8'), 'raid', true);
        $kit->at('2026-11-01 10:00');
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);
        $kit->quests->respond(Kit::ref('member:3'), 'raid', true);

        $kit->quests->erase(Kit::ref('member:1'));

        self::assertSame(['member:8'], $this->leaders($kit->quests->gathering('raid', $red)));
    }

    public function testTheNextInviteeWhoAcceptsLeadsAGatheringLeftWithoutALeader(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3'), Kit::ref('member:4')]);
        $kit->quests->erase(Kit::ref('member:1'));
        $kit->quests->respond(Kit::ref('member:2'), 'raid', false);

        self::assertNull($kit->quests->gathering('raid', $red)->leader());

        $kit->quests->respond(Kit::ref('member:3'), 'raid', true);
        self::assertSame(['member:3'], $this->leaders($kit->quests->gathering('raid', $red)));

        $kit->quests->respond(Kit::ref('member:4'), 'raid', true);
        self::assertSame(['member:3'], $this->leaders($kit->quests->gathering('raid', $red)));
        self::assertTrue($kit->quests->gathering('raid', $red)->isStarted());
    }

    public function testErasingAnInviteeLeavesTheLeadAsItIs(): void
    {
        $kit = Kit::of(self::RAID);
        $red = Kit::ref('team:red');
        $kit->at('2026-11-01 09:00');
        $kit->quests->invite(Kit::ref('member:1'), 'raid', $red, [Kit::ref('member:2'), Kit::ref('member:3')]);
        $kit->quests->respond(Kit::ref('member:2'), 'raid', true);
        $kit->quests->erase(Kit::ref('member:2'));

        self::assertSame(['member:1'], $this->leaders($kit->quests->gathering('raid', $red)));
    }

    /**
     * @return list<string>
     */
    private function leaders(Gathering $gathering): array
    {
        return array_values(array_map(
            static fn (Invitation $invitation): string => $invitation->member->toString(),
            array_filter($gathering->invitations, static fn (Invitation $invitation): bool => $invitation->leads),
        ));
    }

    private function assertRefused(string $message, callable $ask): void
    {
        try {
            $ask();
            self::fail('Expected a refusal: '.$message);
        } catch (QuestRefused $questRefused) {
            self::assertSame($message, $questRefused->getMessage());
        }
    }
}
