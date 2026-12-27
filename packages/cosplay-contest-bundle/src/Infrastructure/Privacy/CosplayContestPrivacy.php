<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Model\ContestantRecord;
use Tilttek\CosplayContestBundle\Domain\Model\EntryRecord;
use Tilttek\CosplayContestBundle\Domain\Model\JudgeRecord;
use Tilttek\CosplayContestBundle\Domain\Model\RecusalRecord;
use Tilttek\CosplayContestBundle\Domain\Model\ScoreRecord;

/**
 * What the contests keep of a member, for `phil/privacy-bundle`: their entries, and what they did as a judge. The votes of
 * the public name nobody, and are not in it.
 */
final readonly class CosplayContestPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_cosplay_contest';

    public function __construct(
        private ShowStore $shows,
        private Registry $registry,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $contests = [];

        foreach ($this->shows->of($subject->value) as $contest) {
            try {
                $contests[] = self::contest($this->shows->get($contest), $subject->value);
            } catch (ContestNotFound) {
                // Deleted meanwhile: nothing is left to give.
            }
        }

        return [] === $contests ? [] : ['contests' => $contests];
    }

    /**
     * A group goes on without the member; an entry they were alone in is withdrawn. The awards already announced name
     * entries, never members.
     */
    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        foreach ($this->shows->of($subject->value) as $contest) {
            try {
                $this->registry->forget($contest, $subject->value);
            } catch (ContestNotFound) {
                // Deleted meanwhile, with what it kept of the member.
            }
        }

        return ErasureReport::of(self::MODULE, [
            EntryRecord::TABLE => ErasureEffect::Deleted,
            ContestantRecord::TABLE => ErasureEffect::Deleted,
            JudgeRecord::TABLE => ErasureEffect::Deleted,
            ScoreRecord::TABLE => ErasureEffect::Deleted,
            RecusalRecord::TABLE => ErasureEffect::Deleted,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function contest(Show $show, string $member): array
    {
        $entries = [];
        $scores = [];
        $recusals = [];

        foreach ($show->registrations->all() as $entry) {
            $sheet = $show->scores[$entry->id][$member] ?? null;

            if (null !== $sheet) {
                $scores[] = ['entry' => $entry->id, 'scores' => $sheet->scores, 'given_at' => $sheet->givenAt->format(DateTimeInterface::ATOM)];
            }

            if (\in_array($member, $show->recusals[$entry->id] ?? [], true)) {
                $recusals[] = $entry->id;
            }

            if ($show->isOf($entry, $member)) {
                // In a group, the minor may be somebody else: only who gave the agreements reads them.
                $gave = $show->isRegistrant($entry->id, $member) || [$member] === $entry->contestants;
                $entries[] = [
                    'id' => $entry->id,
                    'division' => $show->contest->division($entry->division)->label,
                    'status' => $show->registrations->statusOf($entry->id)->value,
                    'character' => $entry->character,
                    'work' => $entry->source,
                    'contestants' => \count($entry->contestants),
                    'stage_seconds' => $entry->stageSeconds,
                    'music' => $entry->music,
                    ...$gave ? ['photos' => $entry->photos->value, 'minor' => $entry->minor, 'guardian_consent' => $entry->guardianConsent, 'guardian_consent_to_confirm' => $show->isUnconfirmed($entry->id)] : [],
                    'registered_by_them' => $show->isRegistrant($entry->id, $member),
                ];
            }
        }

        $judged = [];

        foreach ($show->contest->divisions as $division) {
            if ($show->isJudge($division->id, $member)) {
                $judged[] = $division->label;
            }
        }

        return ['id' => $show->contest->id, 'name' => $show->contest->name, 'entries' => $entries, 'judge_of' => $judged, 'scores_given' => $scores, 'recusals' => $recusals];
    }
}
