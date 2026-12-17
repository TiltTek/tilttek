<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Tracks;
use Tilttek\ProgressionBundle\Infrastructure\Privacy\ProgressionPrivacy;
use Tilttek\ProgressionBundle\Tests\Unit\Fixture\Kit;

#[CoversClass(ProgressionPrivacy::class)]
final class ProgressionPrivacyTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        if (!interface_exists(PersonalDataEraser::class)) {
            self::markTestSkipped('phil/privacy-bundle is not installed: the export and erasure of a member are an optional integration.');
        }
    }

    public function testAMemberIsExportedAndErased(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:7', 'game.played', '2026-11-06 10:00', quantity: 3);
        $kit->record('k2', 'member:8', 'game.played', '2026-11-06 10:00');

        $privacy = new ProgressionPrivacy($kit->progression, 'member');

        self::assertSame('tilttek_progression', $privacy->module()->value);
        self::assertSame([], $privacy->export(DataSubject::fromString('9')));
        self::assertSame([
            'gains' => [['track' => 'player', 'rule' => 'games', 'subject' => 'member:7', 'member' => 'member:7', 'activity' => 'k1', 'amount' => 150, 'occurred_at' => '2026-11-06T10:00:00+00:00', 'season' => '']],
            'milestones' => [['track' => 'player', 'milestone' => 'first', 'subject' => 'member:7', 'member' => 'member:7', 'season' => '', 'reached_at' => '2026-11-06T10:00:00+00:00', 'activity' => 'k1']],
            'streaks' => [['streak' => 'daily', 'current' => 1, 'best' => 1]],
            'pauses' => [],
            'reminders' => [],
            'excuses' => [],
            'shared' => [],
        ], $privacy->export(DataSubject::fromString('7')));

        $report = $privacy->erase(DataSubject::fromString('7'));

        self::assertSame([
            'tilttek_progression_gain' => ErasureEffect::Deleted,
            'tilttek_progression_milestone' => ErasureEffect::Deleted,
            'tilttek_progression_streak_gesture' => ErasureEffect::Deleted,
            'tilttek_progression_streak_freeze' => ErasureEffect::Deleted,
            'tilttek_progression_streak_state' => ErasureEffect::Deleted,
            'tilttek_progression_streak_pause' => ErasureEffect::Deleted,
            'tilttek_progression_streak_excuse' => ErasureEffect::Deleted,
            'tilttek_progression_shared_streak' => ErasureEffect::Deleted,
            'tilttek_progression_streak_reminder' => ErasureEffect::Deleted,
        ], $report->effects);
        self::assertSame([], $privacy->export(DataSubject::fromString('7')));
        self::assertSame(50, $kit->progression->standing(ResourceReference::fromString('member:8'), 'player')->lifetime);
        self::assertSame([], new ProgressionPrivacy($kit->progression, 'user')->export(DataSubject::fromString('8')));
    }

    public function testAnExportListsWhatTheMembersGesturesBroughtACharacter(): void
    {
        $kit = new Kit(Tracks::fromArray([
            'character' => [
                'subject' => 'object',
                'curve' => ['type' => 'linear', 'step' => 100],
                'rules' => ['sessions' => ['verbs' => ['session.played'], 'experience' => 50]],
                'milestones' => ['first' => ['experience' => 100]],
            ],
        ]), StreakRules::fromArray([]));
        $kit->record('k1', 'member:7', 'session.played', '2026-11-06 10:00', 'character:9', 3);
        $privacy = new ProgressionPrivacy($kit->progression, 'member');

        $export = $privacy->export(DataSubject::fromString('7'));

        self::assertSame(['character:9'], array_map(static fn (array $gain): string => $gain['subject'], $export['gains'] ?? []));
        self::assertSame(['character:9'], array_map(static fn (array $reached): string => $reached['subject'], $export['milestones'] ?? []));
        $privacy->erase(DataSubject::fromString('7'));
        self::assertSame([], $privacy->export(DataSubject::fromString('7')));
        self::assertSame([], $kit->progression->gains(ResourceReference::fromString('character:9')));
    }

    public function testAnExportOfStreaksOnly(): void
    {
        $kit = new Kit(Tracks::fromArray([]), StreakRules::fromArray(['daily' => ['verbs' => ['forum.posted']], 'visits' => ['verbs' => ['site.visited'], 'unit' => 'week']]));
        $kit->record('k1', 'member:7', 'site.visited', '2026-11-07 10:00');

        self::assertSame(['gains' => [], 'milestones' => [], 'streaks' => [['streak' => 'visits', 'current' => 1, 'best' => 1]], 'pauses' => [], 'reminders' => [], 'excuses' => [], 'shared' => []], new ProgressionPrivacy($kit->progression, 'member')->export(DataSubject::fromString('7')));
    }

    public function testAnExportOfPausesRemindersAndSharedStreaks(): void
    {
        $kit = new Kit(Tracks::fromArray([]), StreakRules::fromArray(['daily' => ['verbs' => ['game.played'], 'pause_per_year' => 5], 'weekly' => ['verbs' => ['game.played'], 'unit' => 'week']]));
        $member = ResourceReference::fromString('member:7');
        $privacy = new ProgressionPrivacy($kit->progression, 'member');

        $kit->progression->remindAt($member, 'weekly', '19:00');
        self::assertSame(['weekly' => '19:00'], $this->part($privacy, '7', 'reminders'));
        $kit->progression->stopReminding($member, 'weekly');

        $kit->progression->pause($member, 'daily', new DateTimeImmutable('2026-11-08 UTC'), new DateTimeImmutable('2026-11-10 UTC'));
        self::assertSame(['daily' => ['2026-11-08', '2026-11-09']], $this->part($privacy, '7', 'pauses'));
        $kit->progression->resume($member, 'daily');

        // The other member's reference is theirs: the export says only which side the member was on.
        $kit->progression->invite('s1', 'daily', ResourceReference::fromString('member:8'), $member);
        self::assertSame([['key' => 's1', 'streak' => 'daily', 'role' => 'invitee', 'with' => '[masked]', 'invited_at' => '2026-11-07T12:00:00+00:00', 'accepted_at' => null, 'current' => 0, 'best' => 0]], $this->part($privacy, '7', 'shared'));
        $kit->progression->accept('s1', $member);
        self::assertSame([['key' => 's1', 'streak' => 'daily', 'role' => 'inviter', 'with' => '[masked]', 'invited_at' => '2026-11-07T12:00:00+00:00', 'accepted_at' => '2026-11-07T12:00:00+00:00', 'current' => 0, 'best' => 0]], $this->part($privacy, '8', 'shared'));
        self::assertStringNotContainsString('member:8', json_encode($privacy->export(DataSubject::fromString('7')), \JSON_THROW_ON_ERROR));
        self::assertSame(ProgressionPrivacy::MASKED, ($privacy->export(DataSubject::fromString('7'))['shared'] ?? [])[0]['with'] ?? null);

        $privacy->erase(DataSubject::fromString('7'));
        self::assertSame([], $privacy->export(DataSubject::fromString('8')));
    }

    public function testAnExportOfTheExcusesThatNameTheMember(): void
    {
        $kit = new Kit(Tracks::fromArray([]), StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]]));
        [$seven, $eight] = [ResourceReference::fromString('member:7'), ResourceReference::fromString('member:8')];
        $privacy = new ProgressionPrivacy($kit->progression, 'member');
        $kit->progression->excuse(new Excuse('site', new DateTimeImmutable('2026-11-08 UTC'), new DateTimeImmutable('2026-11-09 UTC')));
        $kit->progression->excuse(new Excuse('tournament', new DateTimeImmutable('2026-11-08 UTC'), new DateTimeImmutable('2026-11-10 UTC'), ['daily'], [$seven, $eight]));

        // The excuses of every member are the site's; the list of those named shows no one else.
        self::assertSame([['key' => 'tournament', 'from' => '2026-11-08T00:00:00+00:00', 'until' => '2026-11-10T00:00:00+00:00', 'streaks' => ['daily']]], $this->part($privacy, '7', 'excuses'));

        $privacy->erase(DataSubject::fromString('7'));
        self::assertSame([], $privacy->export(DataSubject::fromString('7')));
        self::assertCount(1, $privacy->export(DataSubject::fromString('8'))['excuses'] ?? []);
    }

    public function testAnExportOfMilestonesOnly(): void
    {
        $kit = $this->kit();
        $kit->milestones->reach(new ReachedMilestone('player', 'first', ResourceReference::fromString('member:7'), ResourceReference::fromString('member:7'), '', new DateTimeImmutable('2026-11-07 UTC'), 'k1'));

        self::assertCount(1, new ProgressionPrivacy($kit->progression, 'member')->export(DataSubject::fromString('7'))['milestones'] ?? []);
    }

    private function part(ProgressionPrivacy $privacy, string $subject, string $part): mixed
    {
        return $privacy->export(DataSubject::fromString($subject))[$part] ?? null;
    }

    private function kit(): Kit
    {
        return new Kit(Tracks::fromArray([
            'player' => [
                'curve' => ['type' => 'linear', 'step' => 100],
                'rules' => ['games' => ['verbs' => ['game.played'], 'experience' => 50]],
                'milestones' => ['first' => ['experience' => 100]],
            ],
        ]), StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]]));
    }
}
