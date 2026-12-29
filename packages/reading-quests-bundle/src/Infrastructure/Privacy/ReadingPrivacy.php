<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;

/**
 * The readings' and goals' part of an access or erasure request of `phil/privacy-bundle`. The data subject is a
 * reader under the kind the configuration names (`member` by default): `member:` followed by the subject's
 * identifier.
 *
 * The export lists every reading — the book, the reading number, the place, the furthest percent, when the reader was
 * last there or finished, and what the whole book counted — and every goal. The erasure deletes them; the activities
 * they gave are the journal's, which `tilttek/activity-bundle` exports and erases. The report is the same for an
 * erasure sent again.
 */
final readonly class ReadingPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_reading_quests';

    public function __construct(
        private DbalReadingRepository $readings,
        private DbalGoalRepository $goals,
        private string $memberKind,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array{readings?: non-empty-list<array{book: string, reading: int, block: ?string, offset: ?int, furthest_percent: int, updated_at: ?string, completed_at: ?string, unit: ?string, total: ?int}>, goals?: non-empty-list<array{year: int, target: int, unit: ?string}>}
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = $this->member($subject);
        $readings = [];

        foreach ($this->readings->readingsOf($member) as $reading) {
            $progress = $reading['progress'];
            $readings[] = [
                'book' => $reading['book'],
                'reading' => $reading['reading'],
                'block' => $progress->position?->blockId,
                'offset' => $progress->position?->offset,
                'furthest_percent' => $progress->furthestPercent,
                'updated_at' => $progress->updatedAt?->format(DateTimeInterface::RFC3339_EXTENDED),
                'completed_at' => $progress->completedAt?->format(DateTimeInterface::RFC3339_EXTENDED),
                'unit' => $reading['total']?->unit->value,
                'total' => $reading['total']?->amount,
            ];
        }

        $goals = array_map(static fn (ReadingGoal $goal): array => ['year' => $goal->year, 'target' => $goal->target, 'unit' => $goal->unit?->value], $this->goals->goalsOf($member));
        $export = [];

        if ([] !== $readings) {
            $export['readings'] = $readings;
        }

        if ([] !== $goals) {
            $export['goals'] = $goals;
        }

        return $export;
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $member = $this->member($subject);
        $this->readings->eraseReader($member);
        $this->goals->eraseMember($member);

        return ErasureReport::of(self::MODULE, [
            ReadingTables::READINGS => ErasureEffect::Deleted,
            ReadingTables::GOALS => ErasureEffect::Deleted,
        ]);
    }

    private function member(DataSubject $subject): string
    {
        return $this->memberKind.':'.$subject->value;
    }
}
