<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Privacy;

use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Experience\Gain;
use Tilttek\Progression\Progression;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\SharedStreakStatus;
use Tilttek\Progression\Streak\StreakStatus;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

/**
 * The progression's part of an access or erasure request. The data subject is a member, referenced under the kind the
 * configuration names (`member` by default). The export lists the member's experience gains and those their gestures
 * brought to a character, the milestones they reached and those their gestures reached for a character, where they
 * stand with each streak, the days they paused, the reminders they turned on, the excuses that name them, and the
 * streaks they share — the other member masked, whose reference is theirs to ask for —: what the erasure deletes, with
 * their streaks — gestures, frozen days and states. A shared streak leaves with either member; an excuse that named
 * only them leaves with them.
 */
final readonly class ProgressionPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_progression';

    /**
     * What stands for the other member of a shared streak in the export.
     */
    public const string MASKED = '[masked]';

    public function __construct(
        private Progression $progression,
        private string $memberKind,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array{}|array{gains: list<array{track: string, rule: string, subject: string, member: string, activity: string, amount: int, occurred_at: string, season: string}>, milestones: list<array{track: string, milestone: string, subject: string, member: string, season: string, reached_at: string, activity: string}>, streaks: list<array{streak: string, current: int, best: int}>, pauses: array<string, list<string>>, reminders: array<string, string>, excuses: list<array{key: string, from: string, until: string, streaks: list<string>}>, shared: list<array{key: string, streak: string, role: string, with: string, invited_at: string, accepted_at: ?string, current: int, best: int}>}
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = $this->member($subject);
        $gains = $this->progression->gainsOfMember($member);
        $milestones = $this->progression->milestonesOfMember($member);
        $statuses = $this->progression->streaks($member);
        $streaks = array_values(array_filter($statuses, static fn (StreakStatus $status): bool => 0 < $status->best));
        $pauses = $this->progression->pauses($member);
        $reminders = [];

        foreach ($statuses as $status) {
            $time = $this->progression->reminder($member, $status->streak);

            if (null !== $time) {
                $reminders[$status->streak] = $time;
            }
        }

        $excuses = $this->progression->excusesOf($member);
        $shared = $this->progression->sharedStreaks($member);

        if ([] === $gains && [] === $milestones && [] === $streaks && [] === $pauses && [] === $reminders && [] === $excuses && [] === $shared) {
            return [];
        }

        return [
            'gains' => array_map(static fn (Gain $gain): array => $gain->toArray(), $gains),
            'milestones' => array_map(static fn (ReachedMilestone $reached): array => $reached->toArray(), $milestones),
            'streaks' => array_map(static fn (StreakStatus $status): array => ['streak' => $status->streak, 'current' => $status->current, 'best' => $status->best], $streaks),
            'pauses' => $pauses,
            'reminders' => $reminders,
            'excuses' => array_map(static fn (Excuse $excuse): array => [
                'key' => $excuse->key,
                'from' => $excuse->from->format(\DATE_ATOM),
                'until' => $excuse->until->format(\DATE_ATOM),
                'streaks' => $excuse->streaks,
            ], $excuses),
            'shared' => array_map(static fn (SharedStreakStatus $status): array => [
                'key' => $status->shared->key,
                'streak' => $status->shared->streak,
                'role' => $status->shared->inviter->equals($member) ? 'inviter' : 'invitee',
                'with' => self::MASKED,
                'invited_at' => $status->shared->invitedAt->format(\DATE_ATOM),
                'accepted_at' => $status->shared->acceptedAt?->format(\DATE_ATOM),
                'current' => $status->status->current,
                'best' => $status->status->best,
            ], $shared),
        ];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $this->progression->erase($this->member($subject));

        return ErasureReport::of(self::MODULE, [
            ProgressionTables::GAINS => ErasureEffect::Deleted,
            ProgressionTables::MILESTONES => ErasureEffect::Deleted,
            ProgressionTables::GESTURES => ErasureEffect::Deleted,
            ProgressionTables::FREEZES => ErasureEffect::Deleted,
            ProgressionTables::STATES => ErasureEffect::Deleted,
            ProgressionTables::PAUSES => ErasureEffect::Deleted,
            ProgressionTables::EXCUSES => ErasureEffect::Deleted,
            ProgressionTables::SHARED => ErasureEffect::Deleted,
            ProgressionTables::REMINDERS => ErasureEffect::Deleted,
        ]);
    }

    private function member(DataSubject $subject): ResourceReference
    {
        return ResourceReference::of($this->memberKind, $subject->value);
    }
}
