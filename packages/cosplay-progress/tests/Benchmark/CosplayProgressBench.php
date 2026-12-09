<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Benchmark;

use DateTimeImmutable;
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\ProgressCodec;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\StepStatus;
use Tilttek\CosplayProgress\Visibility;

/**
 * What the hot paths cost on a full project: 200 steps of 50 photos each, 1 999 expenses and 1 999 uses of material;
 * read back from the stored form, one more expense, one step done, and the timeline of its 10 000 photos.
 */
final readonly class CosplayProgressBench
{
    private Project $project;

    /** @var array<string, mixed> */
    private array $stored;

    public function __construct()
    {
        $start = new DateTimeImmutable('2027-01-01T00:00:00+00:00');
        $steps = [];

        for ($s = 0; $s < 200; ++$s) {
            $photos = array_map(static fn (int $p): Photo => new Photo('upload-'.$s.'-'.$p, $start->modify('+'.(($p * 7 + $s) % 997).' minutes')), range(0, 49));
            $status = 0 === $s % 2 ? StepStatus::InProgress : StepStatus::Planned;
            $steps[] = Step::restore('s'.$s, 'Step '.$s, $status, StepStatus::Planned === $status ? null : $start, null, null, $photos);
        }

        $expenses = array_map(static fn (int $i): Expense => new Expense('x'.$i, 'Expense '.$i, 100 + $i, $start, 's'.($i % 200)), range(1, 1_999));
        $uses = array_map(static fn (int $i): MaterialUse => new MaterialUse('m'.($i % 50), 's'.($i % 200), 1), range(1, 1_999));
        $this->project = Project::restore('bench', 'u-1', 'Character', 'Work', null, Visibility::Private, new Budget('CAD', 1_000_000), null, $steps, $expenses, $uses, null, null);
        $this->stored = new ProgressCodec()->toArray($this->project);
    }

    public function benchReadBack(): void
    {
        new ProgressCodec()->fromArray($this->stored);
    }

    public function benchSpendInAFullProject(): void
    {
        $this->project->spend(new Expense('last', 'Last', 1, new DateTimeImmutable('2027-06-01T00:00:00+00:00')));
    }

    public function benchCompleteAStep(): void
    {
        $this->project->completeStep('s100', new DateTimeImmutable('2027-06-01T00:00:00+00:00'));
    }

    public function benchTimeline(): int
    {
        return \count($this->project->timeline());
    }
}
