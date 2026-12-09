<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Exception\UnknownItem;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\ProgressCodec;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\Stash;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\StepStatus;
use Tilttek\CosplayProgress\Tests\Unit\Fixture\Workshop;
use Tilttek\CosplayProgress\Visibility;

#[CoversClass(Project::class)]
final class ProjectTest extends TestCase
{
    public function testAProjectStartsPrivateWithoutBudgetConventionOrSteps(): void
    {
        $project = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn');

        self::assertSame('aloy', $project->id);
        self::assertSame('u-201', $project->owner);
        self::assertSame('Aloy', $project->character);
        self::assertSame('Horizon Zero Dawn', $project->source);
        self::assertNull($project->reference);
        self::assertSame(Visibility::Private, $project->visibility);
        self::assertNull($project->budget);
        self::assertNull($project->target);
        self::assertSame([], $project->steps);
        self::assertSame([], $project->expenses);
        self::assertSame([], $project->uses);
        self::assertNull($project->contestEntry);
        self::assertNull($project->finishedAt);
        self::assertFalse($project->isFinished());
        self::assertSame(0, $project->spent());
        self::assertNull($project->remaining());
        self::assertFalse($project->isOverBudget());
        self::assertNull($project->daysLeft(Workshop::at('2027-03-01')));
        self::assertFalse($project->isLate(Workshop::at('2099-03-01')));
    }

    public function testEachChangeGivesANewProjectAndKeepsTheRest(): void
    {
        $codec = new ProgressCodec();
        $project = Workshop::project()->aimingAt(Workshop::target())->withReference('https://example.com/aloy.png')
            ->withVisibility(Visibility::Friends)->withContestEntry('e-17')
            ->spend(new Expense('x1', 'Foam', 3_999, Workshop::at('2027-03-01'), 'bow'));
        [$project] = $project->useFrom(Workshop::stash(), new MaterialUse('eva-10mm', 'bow', 2));
        $project = $project->addPhoto('bow', new Photo('upload-1', Workshop::at('2027-03-02')));
        $before = $codec->toArray($project);

        $changes = [
            'reference' => [$project->withReference('upload-9'), 'upload-9'],
            'visibility' => [$project->withVisibility(Visibility::Public), 'public'],
            'contestEntry' => [$project->withContestEntry('e-18'), 'e-18'],
            'budget' => [$project->withBudget(new Budget('CAD', 50_000)), ['currency' => 'CAD', 'planned' => 50_000]],
            'target' => [$project->aimingAt(null), null],
        ];

        foreach ($changes as $key => [$changed, $value]) {
            self::assertSame(array_replace($before, [$key => $value]), $codec->toArray($changed), $key);
        }

        $added = $codec->toArray($project->addStep(Step::of('boots', 'The boots')));
        self::assertSame('boots', $added['steps'][3]['id']);
        self::assertCount(4, $added['steps']);
        self::assertSame($before['steps'], \array_slice($added['steps'], 0, 3));
        self::assertSame($before, array_replace($added, ['steps' => $before['steps']]));

        $spent = $codec->toArray($project->spend(new Expense('x2', 'Paint', 1_500, Workshop::at('2027-03-03'))));
        self::assertSame('x2', $spent['expenses'][1]['id']);
        self::assertCount(2, $spent['expenses']);
        self::assertSame($before['expenses'], \array_slice($spent['expenses'], 0, 1));
        self::assertSame($before, array_replace($spent, ['expenses' => $before['expenses']]));

        $finished = $codec->toArray($project->completeStep('bow', Workshop::at('2027-03-10'))->completeStep('armour', Workshop::at('2027-03-10'))->completeStep('wig', Workshop::at('2027-03-10'))->finish(Workshop::at('2027-03-11 10:00')));
        self::assertSame('2027-03-11T15:00:00+00:00', $finished['finishedAt']);
        self::assertSame($before['expenses'], $finished['expenses']);
        self::assertSame($before['uses'], $finished['uses']);
        self::assertSame($before['budget'], $finished['budget']);
        self::assertSame($before['target'], $finished['target']);
        self::assertSame($before['reference'], $finished['reference']);
        self::assertSame($before['visibility'], $finished['visibility']);
        self::assertSame($before['contestEntry'], $finished['contestEntry']);
        self::assertSame($before['steps'][0]['photos'], $finished['steps'][0]['photos']);
        self::assertSame($before, $codec->toArray($project));
    }

    public function testAReferenceAndAContestEntryAreRemoved(): void
    {
        $project = Workshop::project()->withReference('upload-9')->withContestEntry('e-17');

        self::assertNull($project->withReference(null)->reference);
        self::assertNull($project->withContestEntry(null)->contestEntry);
        self::assertSame(str_repeat('r', 500), $project->withReference(str_repeat('r', 500))->reference);
    }

    public function testStepsChangeOneAtATime(): void
    {
        $project = Workshop::project()
            ->startStep('bow', Workshop::at('2027-03-02 13:00'))
            ->completeStep('armour', Workshop::at('2027-03-05 13:00'))
            ->withStepNotes('wig', 'Heat-styled')
            ->addPhoto('wig', new Photo('upload-1', Workshop::at('2027-03-06')));

        self::assertSame(StepStatus::InProgress, $project->step('bow')->status);
        self::assertSame(StepStatus::Done, $project->step('armour')->status);
        self::assertSame(StepStatus::Planned, $project->step('wig')->status);
        self::assertSame('Heat-styled', $project->step('wig')->notes);
        self::assertCount(1, $project->step('wig')->photos);
        self::assertSame([], $project->step('bow')->photos);
        self::assertSame(['bow', 'armour', 'wig'], array_map(static fn (Step $step): string => $step->id, $project->steps));

        $reopened = $project->reopenStep('armour');

        self::assertSame(StepStatus::InProgress, $reopened->step('armour')->status);
        self::assertSame(StepStatus::InProgress, $reopened->step('bow')->status);
        self::assertSame(['bow', 'armour', 'wig'], array_map(static fn (Step $step): string => $step->id, $reopened->steps));

        $progress = $project->progress();

        self::assertSame(1, $progress->done);
        self::assertSame(1, $progress->inProgress);
        self::assertSame(3, $progress->total);
        self::assertSame(33, $progress->percent());
    }

    public function testAStepNotHeldIsUnknown(): void
    {
        $this->expectException(UnknownItem::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" holds no step "boots".');

        Workshop::project()->step('boots');
    }

    public function testAStepIsNotAddedTwice(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" already holds the step "bow".');

        Workshop::project()->addStep(Step::of('bow', 'Another bow'));
    }

    public function testAProjectSpendsInTheCurrencyOfItsBudget(): void
    {
        $project = Workshop::project()
            ->spend(new Expense('x1', 'Foam', 30_000, Workshop::at('2027-03-01'), 'armour'))
            ->spend(new Expense('x2', 'Wig', 15_000, Workshop::at('2027-03-02')));

        self::assertSame(45_000, $project->spent());
        self::assertSame(0, $project->remaining());
        self::assertFalse($project->isOverBudget());

        $over = $project->spend(new Expense('x3', 'Paint', 1, Workshop::at('2027-03-03')));

        self::assertSame(-1, $over->remaining());
        self::assertTrue($over->isOverBudget());

        $unplanned = $over->withBudget(new Budget('CAD'));

        self::assertNull($unplanned->remaining());
        self::assertFalse($unplanned->isOverBudget());
        self::assertSame(45_001, $unplanned->spent());
        self::assertSame(44_999, Workshop::project()->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01')))->remaining());
    }

    public function testAProjectWithoutBudgetDoesNotSpend(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" needs a budget, for its currency, before it spends.');

        Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01')));
    }

    public function testAnExpenseIsNotSpentTwice(): void
    {
        $project = Workshop::project()->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01')));

        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" already holds the expense "x1".');

        $project->spend(new Expense('x1', 'Paint', 2, Workshop::at('2027-03-01')));
    }

    public function testAnExpenseGoesToAStepTheProjectHolds(): void
    {
        $this->expectException(UnknownItem::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" holds no step "boots".');

        Workshop::project()->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01'), 'boots'));
    }

    public function testTheCurrencyChangesWhileTheProjectHoldsNoExpense(): void
    {
        $project = Workshop::project()->withBudget(new Budget('EUR', 100));

        self::assertSame('EUR', $project->budget?->currency);
        self::assertSame(199, $project->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01')))->withBudget(new Budget('EUR', 200))->remaining());
    }

    public function testTheCurrencyStaysOnceTheProjectHoldsExpenses(): void
    {
        $project = Workshop::project()->spend(new Expense('x1', 'Foam', 1, Workshop::at('2027-03-01')));

        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" holds expenses in CAD; its budget stays in that currency.');

        $project->withBudget(new Budget('EUR', 100));
    }

    public function testMaterialIsTakenFromTheStashOfTheOwner(): void
    {
        $stash = Workshop::stash();
        [$project, $left] = Workshop::project()->useFrom($stash, new MaterialUse('eva-10mm', 'armour', 2));

        self::assertCount(1, $project->uses);
        self::assertSame('eva-10mm', $project->uses[0]->material);
        self::assertSame(1, $left->material('eva-10mm')->quantity);
        self::assertSame(3, $stash->material('eva-10mm')->quantity);

        [$again] = $project->useFrom($left, new MaterialUse('worbla', 'bow', 1));

        self::assertSame(['eva-10mm', 'worbla'], array_map(static fn (MaterialUse $use): string => $use->material, $again->uses));
    }

    public function testMaterialIsNotTakenFromTheStashOfAnotherMember(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" takes material from the stash of its owner, "u-201", not of "u-7".');

        Workshop::project()->useFrom(new Stash('u-7'), new MaterialUse('eva-10mm', 'bow', 1));
    }

    public function testMaterialGoesToAStepTheProjectHolds(): void
    {
        $this->expectException(UnknownItem::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" holds no step "boots".');

        Workshop::project()->useFrom(Workshop::stash(), new MaterialUse('eva-10mm', 'boots', 1));
    }

    public function testMoreMaterialThanTheStashHoldsIsNotTaken(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" holds 1 sheet of "worbla", not 2.');

        Workshop::project()->useFrom(Workshop::stash(), new MaterialUse('worbla', 'bow', 2));
    }

    public function testAProjectIsFinishedOnceEveryStepIsDone(): void
    {
        $project = Workshop::done()->finish(Workshop::at('2027-07-01 12:00'));

        self::assertTrue($project->isFinished());
        self::assertSame('2027-07-01T16:00:00+00:00', $project->finishedAt?->format(\DATE_ATOM));
        self::assertSame('UTC', $project->finishedAt->getTimezone()->getName());
        self::assertTrue($project->progress()->isComplete());
    }

    public function testAProjectWithAStepNotDoneIsNotFinished(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" is finished once it has steps and every one is done.');

        Workshop::project()->completeStep('bow', Workshop::at('2027-03-01'))->finish(Workshop::at('2027-07-01'));
    }

    public function testAProjectWithoutStepsIsNotFinished(): void
    {
        $this->expectException(ProgressRefused::class);

        Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')->finish(Workshop::at('2027-07-01'));
    }

    /**
     * @return iterable<string, array{Closure(Project): mixed}>
     */
    public static function changesOfAFinishedProject(): iterable
    {
        $at = Workshop::at('2027-07-02');

        yield 'finish' => [static fn (Project $project): Project => $project->finish($at)];
        yield 'budget' => [static fn (Project $project): Project => $project->withBudget(new Budget('CAD'))];
        yield 'convention' => [static fn (Project $project): Project => $project->aimingAt(null)];
        yield 'step added' => [static fn (Project $project): Project => $project->addStep(Step::of('boots', 'The boots'))];
        yield 'step started' => [static fn (Project $project): Project => $project->startStep('bow', $at)];
        yield 'step done' => [static fn (Project $project): Project => $project->completeStep('bow', $at)];
        yield 'step reopened' => [static fn (Project $project): Project => $project->reopenStep('bow')];
        yield 'notes' => [static fn (Project $project): Project => $project->withStepNotes('bow', 'n')];
        yield 'photo' => [static fn (Project $project): Project => $project->addPhoto('bow', new Photo('u', $at))];
        yield 'expense' => [static fn (Project $project): Project => $project->spend(new Expense('x9', 'Foam', 1, $at))];
        yield 'material' => [static fn (Project $project): array => $project->useFrom(Workshop::stash(), new MaterialUse('worbla', 'bow', 1))];
    }

    /**
     * @param Closure(Project): mixed $change
     */
    #[DataProvider('changesOfAFinishedProject')]
    public function testAFinishedProjectDoesNotChange(Closure $change): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" is finished; only who sees it, its reference and its contest entry change.');

        $change(Workshop::done()->finish(Workshop::at('2027-07-01')));
    }

    public function testAFinishedProjectChangesWhoSeesItItsReferenceAndItsContestEntry(): void
    {
        $project = Workshop::done()->finish(Workshop::at('2027-07-01'))
            ->withVisibility(Visibility::Public)
            ->withReference('upload-9')
            ->withContestEntry('e-17');

        self::assertSame(Visibility::Public, $project->visibility);
        self::assertSame('upload-9', $project->reference);
        self::assertSame('e-17', $project->contestEntry);
        self::assertTrue($project->isFinished());
    }

    public function testTheDaysLeftAndLatenessComeFromTheConvention(): void
    {
        $project = Workshop::project()->aimingAt(Workshop::target());

        self::assertSame(36, $project->daysLeft(Workshop::at('2027-07-01 10:00')));
        self::assertFalse($project->isLate(Workshop::at('2027-08-06 09:59:59')));
        self::assertTrue($project->isLate(Workshop::at('2027-08-06 10:00')));
        self::assertTrue($project->isLate(Workshop::at('2027-08-07 10:00')));
        self::assertFalse(Workshop::done()->aimingAt(Workshop::target())->finish(Workshop::at('2027-08-01'))->isLate(Workshop::at('2027-08-07 10:00')));
    }

    public function testWhoSeesAProject(): void
    {
        $private = Workshop::project();
        $friends = $private->withVisibility(Visibility::Friends);
        $public = $private->withVisibility(Visibility::Public);

        self::assertTrue($private->isVisibleTo('u-201'));
        self::assertFalse($private->isVisibleTo('u-7'));
        self::assertFalse($private->isVisibleTo('u-7', true));
        self::assertFalse($private->isVisibleTo(null, true));
        self::assertTrue($friends->isVisibleTo('u-201'));
        self::assertTrue($friends->isVisibleTo('u-7', true));
        self::assertFalse($friends->isVisibleTo('u-7'));
        self::assertFalse($friends->isVisibleTo(null, true));
        self::assertTrue($public->isVisibleTo(null));
        self::assertTrue($public->isVisibleTo('u-7'));
    }

    public function testTheTimelineHoldsThePhotosInTheOrderTheyWereTaken(): void
    {
        $first = new Photo('upload-1', Workshop::at('2027-03-01 10:00'));
        $second = new Photo('upload-2', Workshop::at('2027-03-02 10:00'));
        $third = new Photo('upload-3', Workshop::at('2027-03-03 10:00'));
        $tie = new Photo('upload-4', Workshop::at('2027-03-02 10:00'));
        $project = Workshop::project()
            ->addPhoto('wig', $third)
            ->addPhoto('armour', $second)
            ->addPhoto('bow', $tie)
            ->addPhoto('armour', $first)
            ->completeStep('armour', Workshop::at('2027-03-04'));

        self::assertSame([
            ['step' => 'armour', 'photo' => $first],
            ['step' => 'bow', 'photo' => $tie],
            ['step' => 'armour', 'photo' => $second],
            ['step' => 'wig', 'photo' => $third],
        ], $project->timeline());
        self::assertSame([$first, $second], $project->buildPhotos());
        self::assertSame([], Workshop::project()->buildPhotos());
        self::assertSame([], Workshop::project()->timeline());
    }

    public function testARestoredProjectKeepsItsInstantInUtc(): void
    {
        $project = Project::restore('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn', null, Visibility::Private, null, null, Workshop::done()->steps, [], [], null, Workshop::at('2027-07-01 12:00'));

        self::assertSame('UTC', $project->finishedAt?->getTimezone()->getName());
        self::assertSame('2027-07-01T16:00:00+00:00', $project->finishedAt->format(\DATE_ATOM));
    }

    public function testAProjectHoldsAsManyStepsExpensesAndUsesAsItMay(): void
    {
        $steps = array_map(static fn (int $i): Step => Step::of('s'.$i, 'Step'), range(1, 200));
        $expenses = array_map(static fn (int $i): Expense => new Expense('x'.$i, 'Foam', 1, Workshop::at('2027-03-01')), range(1, 2_000));
        $uses = array_map(static fn (int $i): MaterialUse => new MaterialUse('m', 's1', 1), range(1, 2_000));
        $project = self::restored($steps, $expenses, $uses);

        self::assertCount(200, $project->steps);
        self::assertCount(2_000, $project->expenses);
        self::assertCount(2_000, $project->uses);
    }

    /**
     * @return iterable<string, array{Closure(): Project, string}>
     */
    public static function badProjects(): iterable
    {
        $step = Step::of('s1', 'Step');
        $at = Workshop::at('2027-03-01');

        yield 'too many steps' => [static fn (): Project => self::restored(array_map(static fn (int $i): Step => Step::of('s'.$i, 'Step'), range(1, 201))), 'Project "aloy" holds 200 steps at most.'];
        yield 'too many expenses' => [static fn (): Project => self::restored([$step], array_map(static fn (int $i): Expense => new Expense('x'.$i, 'Foam', 1, $at), range(1, 2_001))), 'Project "aloy" holds 2000 expenses at most.'];
        yield 'too many uses' => [static fn (): Project => self::restored([$step], [], array_map(static fn (int $i): MaterialUse => new MaterialUse('m', 's1', 1), range(1, 2_001))), 'Project "aloy" holds 2000 uses of material at most.'];
        yield 'a step twice' => [static fn (): Project => self::restored([$step, Step::of('s2', 'Step'), $step]), 'Project "aloy" holds the step "s1" twice.'];
        yield 'expenses without budget' => [static fn (): Project => Project::restore('aloy', 'u-201', 'Aloy', 'HZD', null, Visibility::Private, null, null, [], [new Expense('x1', 'Foam', 1, $at)], [], null, null), 'Project "aloy" has a budget before it holds expenses.'];
        yield 'an expense twice' => [static fn (): Project => self::restored([], [new Expense('x1', 'Foam', 1, $at), new Expense('x2', 'Foam', 1, $at), new Expense('x1', 'Foam', 1, $at)]), 'Project "aloy" holds the expense "x1" twice.'];
        yield 'an expense to an unknown step' => [static fn (): Project => self::restored([$step], [new Expense('x1', 'Foam', 1, $at, 's1'), new Expense('x2', 'Foam', 1, $at, 's9')]), 'Expense "x2" goes to the step "s9", which project "aloy" does not hold.'];
        yield 'a use in an unknown step' => [static fn (): Project => self::restored([$step], [], [new MaterialUse('m', 's1', 1), new MaterialUse('m', 's9', 1)]), 'Material "m" goes to the step "s9", which project "aloy" does not hold.'];
        yield 'finished with a step not done' => [static fn (): Project => Project::restore('aloy', 'u-201', 'Aloy', 'HZD', null, Visibility::Private, null, null, [$step], [], [], null, $at), 'Project "aloy" is finished once it has steps and every one is done.'];
        yield 'finished without steps' => [static fn (): Project => Project::restore('aloy', 'u-201', 'Aloy', 'HZD', null, Visibility::Private, null, null, [], [], [], null, $at), 'Project "aloy" is finished once it has steps and every one is done.'];
        yield 'a bad identifier' => [static fn (): Project => Project::start('-aloy', 'u-201', 'Aloy', 'HZD'), 'A project identifier is 1 to 64 ASCII letters'];
        yield 'a bad owner' => [static fn (): Project => Project::start('aloy', '-u', 'Aloy', 'HZD'), 'A member identifier is 1 to 64 ASCII letters'];
        yield 'a too long character' => [static fn (): Project => Project::start('aloy', 'u-201', str_repeat('c', 201), 'HZD'), 'The character of a project is one line of 1 to 200 characters, not blank.'];
        yield 'a too long work' => [static fn (): Project => Project::start('aloy', 'u-201', 'Aloy', str_repeat('w', 201)), 'The work of a project is one line of 1 to 200 characters, not blank.'];
        yield 'a too long reference' => [static fn (): Project => Project::start('aloy', 'u-201', 'Aloy', 'HZD')->withReference(str_repeat('r', 501)), 'The reference of a project is one line of 1 to 500 characters, not blank.'];
        yield 'a bad contest entry' => [static fn (): Project => Project::start('aloy', 'u-201', 'Aloy', 'HZD')->withContestEntry('-e'), 'A contest entry identifier is 1 to 64 ASCII letters'];
    }

    /**
     * @param Closure(): Project $build
     */
    #[DataProvider('badProjects')]
    public function testAProjectOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testAProjectFullOfStepsTakesNoMore(): void
    {
        $project = self::restored(array_map(static fn (int $i): Step => Step::of('s'.$i, 'Step'), range(1, 200)));

        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('Project "aloy" holds 200 steps at most.');

        $project->addStep(Step::of('s0', 'Step'));
    }

    /**
     * @param list<Step>        $steps
     * @param list<Expense>     $expenses
     * @param list<MaterialUse> $uses
     */
    private static function restored(array $steps, array $expenses = [], array $uses = [], ?DateTimeImmutable $finishedAt = null): Project
    {
        return Project::restore('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn', null, Visibility::Private, new Budget('CAD'), null, $steps, $expenses, $uses, null, $finishedAt);
    }
}
