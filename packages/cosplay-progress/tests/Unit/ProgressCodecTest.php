<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\ProgressCodec;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\StepStatus;
use Tilttek\CosplayProgress\Stored;
use Tilttek\CosplayProgress\Tests\Unit\Fixture\Workshop;
use Tilttek\CosplayProgress\Visibility;

/**
 * @phpstan-import-type ProjectForm from ProgressCodec
 */
#[CoversClass(ProgressCodec::class)]
#[CoversClass(Stored::class)]
final class ProgressCodecTest extends TestCase
{
    public function testAProjectIsWrittenInPlainValues(): void
    {
        self::assertSame(self::form(), new ProgressCodec()->toArray($this->project()));
    }

    public function testAProjectReadsBackToTheSameForm(): void
    {
        $codec = new ProgressCodec();
        $project = $codec->fromArray(self::form());

        self::assertSame(self::form(), $codec->toArray($project));
        self::assertSame(StepStatus::Done, $project->step('bow')->status);
        self::assertSame(Visibility::Friends, $project->visibility);
        self::assertSame('UTC', $project->target?->deadline->getTimezone()->getName());

        $bare = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn');

        self::assertSame($codec->toArray($bare), $codec->toArray($codec->fromArray($codec->toArray($bare))));

        $finished = Workshop::done()->finish(Workshop::at('2027-07-01 12:00'));
        $form = $codec->toArray($finished);

        self::assertSame('2027-07-01T16:00:00+00:00', $form['finishedAt']);
        self::assertSame($form, $codec->toArray($codec->fromArray($form)));
    }

    public function testAnInstantWrittenWithAnOffsetReadsBackInUtc(): void
    {
        $form = self::form();
        $form['target'] = ['convention' => 'otakuthon-2027', 'name' => 'Otakuthon 2027', 'deadline' => '2027-08-06T10:00:00-04:00'];

        self::assertSame('2027-08-06T14:00:00+00:00', new ProgressCodec()->fromArray($form)->target?->deadline->format(\DATE_ATOM));
    }

    public function testAStashReadsBackToTheSameForm(): void
    {
        $codec = new ProgressCodec();
        $form = $codec->stashToArray(Workshop::stash());

        self::assertSame([
            'version' => 1,
            'owner' => 'u-201',
            'materials' => [
                ['id' => 'eva-10mm', 'name' => 'EVA foam 10 mm', 'unit' => 'sheet', 'quantity' => 3],
                ['id' => 'worbla', 'name' => 'Worbla', 'unit' => 'sheet', 'quantity' => 1],
            ],
        ], $form);
        self::assertSame($form, $codec->stashToArray($codec->stashFromArray($form)));
    }

    /**
     * @return iterable<string, array{Closure(ProjectForm): array<mixed>, string}>
     */
    public static function badProjects(): iterable
    {
        yield 'a missing key' => [static function (array $form): array {
            unset($form['uses']);

            return $form;
        }, 'project: the keys are version, id, owner, character, source, reference, visibility, budget, target, steps, expenses, uses, contestEntry, finishedAt; missing uses.'];
        yield 'an unknown key' => [static fn (array $form): array => [...$form, 'extra' => 1], 'project: the keys are version, id, owner, character, source, reference, visibility, budget, target, steps, expenses, uses, contestEntry, finishedAt; unknown extra.'];
        yield 'another version' => [static fn (array $form): array => [...$form, 'version' => 2], 'version: 1, the version this library writes.'];
        yield 'a bad visibility' => [static fn (array $form): array => [...$form, 'visibility' => 'all'], 'visibility: one of private, friends, public.'];
        yield 'a visibility not a text' => [static fn (array $form): array => [...$form, 'visibility' => 1], 'visibility: a text.'];
        yield 'an identifier not a text' => [static fn (array $form): array => [...$form, 'id' => 1], 'id: a text.'];
        yield 'an owner not a text' => [static fn (array $form): array => [...$form, 'owner' => 1], 'owner: a text.'];
        yield 'a character not a text' => [static fn (array $form): array => [...$form, 'character' => 1], 'character: a text.'];
        yield 'a work not a text' => [static fn (array $form): array => [...$form, 'source' => 1], 'source: a text.'];
        yield 'a reference not a text' => [static fn (array $form): array => [...$form, 'reference' => 1], 'reference: a text.'];
        yield 'a contest entry not a text' => [static fn (array $form): array => [...$form, 'contestEntry' => 1], 'contestEntry: a text.'];
        yield 'a finish not an instant' => [static fn (array $form): array => [...$form, 'finishedAt' => '2027-07-01'], 'finishedAt: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'a finish not a text' => [static fn (array $form): array => [...$form, 'finishedAt' => 1], 'finishedAt: a text.'];
        yield 'a finished project with a step not done' => [static fn (array $form): array => [...$form, 'finishedAt' => '2027-07-01T16:00:00+00:00'], 'project: Project "aloy" is finished once it has steps and every one is done.'];
        yield 'a bad identifier' => [static fn (array $form): array => [...$form, 'id' => '-aloy'], 'project: A project identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-aloy" is not.'];
        yield 'a budget not a map' => [static fn (array $form): array => [...$form, 'budget' => 'CAD'], 'budget: a map.'];
        yield 'a budget of a missing key' => [static fn (array $form): array => [...$form, 'budget' => ['currency' => 'CAD']], 'budget: the keys are currency, planned; missing planned.'];
        yield 'a currency not a text' => [static fn (array $form): array => [...$form, 'budget' => ['currency' => 1, 'planned' => null]], 'budget.currency: a text.'];
        yield 'an amount planned not a number' => [static fn (array $form): array => [...$form, 'budget' => ['currency' => 'CAD', 'planned' => '1']], 'budget.planned: a whole number.'];
        yield 'a bad currency' => [static fn (array $form): array => [...$form, 'budget' => ['currency' => 'cad', 'planned' => null]], 'budget: A currency is three capital letters, as CAD; "cad" is not.'];
        yield 'a target not a map' => [static fn (array $form): array => [...$form, 'target' => 'otakuthon'], 'target: a map.'];
        yield 'a target of an unknown key' => [static fn (array $form): array => [...$form, 'target' => ['convention' => 'c', 'name' => 'C', 'deadline' => '2027-08-06T14:00:00+00:00', 'x' => 1]], 'target: the keys are convention, name, deadline; unknown x.'];
        yield 'a convention not a text' => [static fn (array $form): array => [...$form, 'target' => ['convention' => 1, 'name' => 'C', 'deadline' => '2027-08-06T14:00:00+00:00']], 'target.convention: a text.'];
        yield 'a convention name not a text' => [static fn (array $form): array => [...$form, 'target' => ['convention' => 'c', 'name' => 1, 'deadline' => '2027-08-06T14:00:00+00:00']], 'target.name: a text.'];
        yield 'a deadline not an instant' => [static fn (array $form): array => [...$form, 'target' => ['convention' => 'c', 'name' => 'C', 'deadline' => 'soon']], 'target.deadline: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'a bad convention' => [static fn (array $form): array => [...$form, 'target' => ['convention' => '-c', 'name' => 'C', 'deadline' => '2027-08-06T14:00:00+00:00']], 'target: A convention identifier is 1 to 64 ASCII letters'];
        yield 'steps not a list' => [static fn (array $form): array => [...$form, 'steps' => ['a' => 1]], 'steps: a list.'];
        yield 'a step not a map' => [static fn (array $form): array => [...$form, 'steps' => [self::form()['steps'][0], 1]], 'steps[1]: a map.'];
        yield 'a step of a bad status' => [static fn (): array => self::step(['status' => 'started']), 'steps[1].status: one of planned, in-progress, done.'];
        yield 'a step of a status not a text' => [static fn (): array => self::step(['status' => 1]), 'steps[1].status: a text.'];
        yield 'a step of an identifier not a text' => [static fn (): array => self::step(['id' => 1]), 'steps[1].id: a text.'];
        yield 'a step of a title not a text' => [static fn (): array => self::step(['title' => 1]), 'steps[1].title: a text.'];
        yield 'a step of a start not an instant' => [static fn (): array => self::step(['startedAt' => 'x']), 'steps[1].startedAt: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'a step of an end not an instant' => [static fn (): array => self::step(['doneAt' => 'x']), 'steps[1].doneAt: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'a step of notes not a text' => [static fn (): array => self::step(['notes' => 1]), 'steps[1].notes: a text.'];
        yield 'a step of photos not a list' => [static fn (): array => self::step(['photos' => 1]), 'steps[1].photos: a list.'];
        yield 'a step of instants not matching its status' => [static fn (): array => self::step(['doneAt' => '2027-03-20T22:00:00+00:00']), 'steps[1]: Step "armour" is planned: a planned step was neither started nor done'];
        yield 'a photo not a map' => [static fn (): array => self::step(['photos' => [1]]), 'steps[1].photos[0]: a map.'];
        yield 'a photo of an upload not a text' => [static fn (): array => self::step(['photos' => [['upload' => 1, 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => null]]]), 'steps[1].photos[0].upload: a text.'];
        yield 'a photo of an instant not a text' => [static fn (): array => self::step(['photos' => [['upload' => 'u', 'takenAt' => 1, 'caption' => null]]]), 'steps[1].photos[0].takenAt: a text.'];
        yield 'a photo of a caption not a text' => [static fn (): array => self::step(['photos' => [['upload' => 'u', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => 1]]]), 'steps[1].photos[0].caption: a text.'];
        yield 'a photo of a blank upload' => [static fn (): array => self::step(['photos' => [['upload' => ' ', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => null]]]), 'steps[1].photos[0]: The upload of a photo is one line'];
        yield 'expenses not a list' => [static fn (array $form): array => [...$form, 'expenses' => 1], 'expenses: a list.'];
        yield 'an expense of a missing key' => [static fn (array $form): array => [...$form, 'expenses' => [self::form()['expenses'][0], ['id' => 'x2']]], 'expenses[1]: the keys are id, label, amount, spentAt, step; missing label, amount, spentAt, step.'];
        yield 'an expense of an identifier not a text' => [static fn (): array => self::expense(['id' => 1]), 'expenses[1].id: a text.'];
        yield 'an expense of a label not a text' => [static fn (): array => self::expense(['label' => 1]), 'expenses[1].label: a text.'];
        yield 'an expense of an amount not a number' => [static fn (): array => self::expense(['amount' => 1.5]), 'expenses[1].amount: a whole number.'];
        yield 'an expense of an instant not an instant' => [static fn (): array => self::expense(['spentAt' => 'x']), 'expenses[1].spentAt: an instant written as 2027-05-01T09:00:00+00:00.'];
        yield 'an expense of a step not a text' => [static fn (): array => self::expense(['step' => 1]), 'expenses[1].step: a text.'];
        yield 'an expense of nothing' => [static fn (): array => self::expense(['amount' => 0]), 'expenses[1]: Expense "x2" is 1 to 10000000000 in the minor unit of the currency.'];
        yield 'an expense to an unknown step' => [static fn (): array => self::expense(['step' => 'boots']), 'project: Expense "x2" goes to the step "boots", which project "aloy" does not hold.'];
        yield 'uses not a list' => [static fn (array $form): array => [...$form, 'uses' => 'x'], 'uses: a list.'];
        yield 'a use not a map' => [static fn (array $form): array => [...$form, 'uses' => [self::form()['uses'][0], 1]], 'uses[1]: a map.'];
        yield 'a use of a material not a text' => [static fn (array $form): array => [...$form, 'uses' => [self::form()['uses'][0], ['material' => 1, 'step' => 'bow', 'quantity' => 1]]], 'uses[1].material: a text.'];
        yield 'a use of a step not a text' => [static fn (array $form): array => [...$form, 'uses' => [self::form()['uses'][0], ['material' => 'm', 'step' => 1, 'quantity' => 1]]], 'uses[1].step: a text.'];
        yield 'a use of a quantity not a number' => [static fn (array $form): array => [...$form, 'uses' => [self::form()['uses'][0], ['material' => 'm', 'step' => 'bow', 'quantity' => '1']]], 'uses[1].quantity: a whole number.'];
        yield 'a use of nothing' => [static fn (array $form): array => [...$form, 'uses' => [self::form()['uses'][0], ['material' => 'm', 'step' => 'bow', 'quantity' => 0]]], 'uses[1]: A use of material "m" takes 1 to 1000000000 units.'];
    }

    /**
     * @param Closure(ProjectForm): array<mixed> $change
     */
    #[DataProvider('badProjects')]
    public function testAProjectFormOutOfItsShapeIsRefused(Closure $change, string $message): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains($message);

        new ProgressCodec()->fromArray($change(self::form()));
    }

    public function testARefusalNamesItsPlaceOnce(): void
    {
        try {
            new ProgressCodec()->fromArray(self::step(['photos' => [['upload' => ' ', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => null]]]));
            self::fail('The form is refused.');
        } catch (InvalidCosplayProgress $invalidCosplayProgress) {
            self::assertSame('steps[1].photos[0]: The upload of a photo is one line of 1 to 255 characters, not blank.', $invalidCosplayProgress->getMessage());
        }
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badStashes(): iterable
    {
        $material = ['id' => 'm', 'name' => 'M', 'unit' => 'g', 'quantity' => 1];

        yield 'a missing key' => [['version' => 1, 'owner' => 'u'], 'stash: the keys are version, owner, materials; missing materials.'];
        yield 'a too long unknown key' => [['version' => 1, 'owner' => 'u', 'materials' => [], str_repeat('k', 100) => 1], 'stash: the keys are version, owner, materials; unknown '.str_repeat('k', 79).'….'];
        yield 'another version' => [['version' => 0, 'owner' => 'u', 'materials' => []], 'version: 1, the version this library writes.'];
        yield 'an owner not a text' => [['version' => 1, 'owner' => 1, 'materials' => []], 'owner: a text.'];
        yield 'a bad owner' => [['version' => 1, 'owner' => '-u', 'materials' => []], 'stash: A member identifier is 1 to 64 ASCII letters'];
        yield 'materials not a list' => [['version' => 1, 'owner' => 'u', 'materials' => 1], 'materials: a list.'];
        yield 'a material twice' => [['version' => 1, 'owner' => 'u', 'materials' => [$material, $material]], 'stash: The stash of "u" holds the material "m" twice.'];
        yield 'a material not a map' => [['version' => 1, 'owner' => 'u', 'materials' => [$material, 1]], 'materials[1]: a map.'];
        yield 'a material of an identifier not a text' => [['version' => 1, 'owner' => 'u', 'materials' => [[...$material, 'id' => 1]]], 'materials[0].id: a text.'];
        yield 'a material of a name not a text' => [['version' => 1, 'owner' => 'u', 'materials' => [[...$material, 'name' => 1]]], 'materials[0].name: a text.'];
        yield 'a material of a unit not a text' => [['version' => 1, 'owner' => 'u', 'materials' => [[...$material, 'unit' => 1]]], 'materials[0].unit: a text.'];
        yield 'a material of a quantity not a number' => [['version' => 1, 'owner' => 'u', 'materials' => [[...$material, 'quantity' => null]]], 'materials[0].quantity: a whole number.'];
        yield 'a material of a negative quantity' => [['version' => 1, 'owner' => 'u', 'materials' => [[...$material, 'quantity' => -1]]], 'materials[0]: Material "m" holds 0 to 1000000000 g.'];
    }

    /**
     * @param array<mixed> $form
     */
    #[DataProvider('badStashes')]
    public function testAStashFormOutOfItsShapeIsRefused(array $form, string $message): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains($message);

        new ProgressCodec()->stashFromArray($form);
    }

    private function project(): Project
    {
        $project = Workshop::project()
            ->aimingAt(Workshop::target())
            ->withVisibility(Visibility::Friends)
            ->withContestEntry('e-17')
            ->withReference('upload-9')
            ->startStep('bow', Workshop::at('2027-03-02 13:00'))
            ->addPhoto('bow', new Photo('upload-12', Workshop::at('2027-03-20 17:55'), 'Painted'))
            ->addPhoto('bow', new Photo('upload-13', Workshop::at('2027-03-20 17:56')))
            ->completeStep('bow', Workshop::at('2027-03-20 18:00'))
            ->withStepNotes('armour', 'Foam, then worbla')
            ->spend(new Expense('x1', 'EVA foam', 3_999, Workshop::at('2027-03-01 10:00'), 'bow'))
            ->spend(new Expense('x2', 'Wig', 4_500, Workshop::at('2027-03-02 10:00')));
        [$project] = $project->useFrom(Workshop::stash(), new MaterialUse('eva-10mm', 'bow', 2));

        return $project;
    }

    /**
     * @return ProjectForm
     */
    private static function form(): array
    {
        return [
            'version' => 1,
            'id' => 'aloy',
            'owner' => 'u-201',
            'character' => 'Aloy',
            'source' => 'Horizon Zero Dawn',
            'reference' => 'upload-9',
            'visibility' => 'friends',
            'budget' => ['currency' => 'CAD', 'planned' => 45_000],
            'target' => ['convention' => 'otakuthon-2027', 'name' => 'Otakuthon 2027', 'deadline' => '2027-08-06T14:00:00+00:00'],
            'steps' => [
                [
                    'id' => 'bow',
                    'title' => 'The bow',
                    'status' => 'done',
                    'startedAt' => '2027-03-02T18:00:00+00:00',
                    'doneAt' => '2027-03-20T22:00:00+00:00',
                    'notes' => null,
                    'photos' => [
                        ['upload' => 'upload-12', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => 'Painted'],
                        ['upload' => 'upload-13', 'takenAt' => '2027-03-20T21:56:00+00:00', 'caption' => null],
                    ],
                ],
                ['id' => 'armour', 'title' => 'The armour', 'status' => 'planned', 'startedAt' => null, 'doneAt' => null, 'notes' => 'Foam, then worbla', 'photos' => []],
                ['id' => 'wig', 'title' => 'The wig', 'status' => 'planned', 'startedAt' => null, 'doneAt' => null, 'notes' => null, 'photos' => []],
            ],
            'expenses' => [
                ['id' => 'x1', 'label' => 'EVA foam', 'amount' => 3_999, 'spentAt' => '2027-03-01T15:00:00+00:00', 'step' => 'bow'],
                ['id' => 'x2', 'label' => 'Wig', 'amount' => 4_500, 'spentAt' => '2027-03-02T15:00:00+00:00', 'step' => null],
            ],
            'uses' => [['material' => 'eva-10mm', 'step' => 'bow', 'quantity' => 2]],
            'contestEntry' => 'e-17',
            'finishedAt' => null,
        ];
    }

    /**
     * The form with its second step changed.
     *
     * @param array<string, mixed> $values
     *
     * @return array<mixed>
     */
    private static function step(array $values): array
    {
        $form = self::form();
        $form['steps'][1] = [...$form['steps'][1], ...$values];

        return $form;
    }

    /**
     * The form with its second expense changed.
     *
     * @param array<string, mixed> $values
     *
     * @return array<mixed>
     */
    private static function expense(array $values): array
    {
        $form = self::form();
        $form['expenses'][1] = [...$form['expenses'][1], ...$values];

        return $form;
    }
}
