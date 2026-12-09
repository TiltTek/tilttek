<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * The stored forms of a project and of a stash, in plain values a JSON column or a file keeps. Instants are written in
 * UTC as `DATE_ATOM`, amounts in the minor unit of the currency. Reading checks every key and every value, and says
 * where a refused value lies.
 *
 * ```
 * ['version' => 1, 'id' => 'aloy', 'owner' => 'u-201', 'character' => 'Aloy', 'source' => 'Horizon Zero Dawn',
 *  'reference' => null, 'visibility' => 'private',
 *  'budget' => ['currency' => 'CAD', 'planned' => 45000],
 *  'target' => ['convention' => 'otakuthon-2027', 'name' => 'Otakuthon 2027', 'deadline' => '2027-08-06T14:00:00+00:00'],
 *  'steps' => [[
 *      'id' => 'bow', 'title' => 'The bow', 'status' => 'done',
 *      'startedAt' => '2027-03-02T18:00:00+00:00', 'doneAt' => '2027-03-20T22:00:00+00:00', 'notes' => null,
 *      'photos' => [['upload' => 'upload-12', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => 'Painted']],
 *  ]],
 *  'expenses' => [['id' => 'x1', 'label' => 'EVA foam', 'amount' => 3999, 'spentAt' => '2027-03-01T15:00:00+00:00', 'step' => 'bow']],
 *  'uses' => [['material' => 'eva-10mm', 'step' => 'bow', 'quantity' => 2]],
 *  'contestEntry' => null, 'finishedAt' => null]
 *
 * ['version' => 1, 'owner' => 'u-201', 'materials' => [['id' => 'eva-10mm', 'name' => 'EVA foam 10 mm', 'unit' => 'sheet', 'quantity' => 3]]]
 * ```
 *
 * @phpstan-type PhotoForm array{upload: string, takenAt: string, caption: string|null}
 * @phpstan-type StepForm array{id: string, title: string, status: string, startedAt: string|null, doneAt: string|null, notes: string|null, photos: list<PhotoForm>}
 * @phpstan-type ExpenseForm array{id: string, label: string, amount: int, spentAt: string, step: string|null}
 * @phpstan-type UseForm array{material: string, step: string, quantity: int}
 * @phpstan-type ProjectForm array{version: int, id: string, owner: string, character: string, source: string, reference: string|null, visibility: string, budget: array{currency: string, planned: int|null}|null, target: array{convention: string, name: string, deadline: string}|null, steps: list<StepForm>, expenses: list<ExpenseForm>, uses: list<UseForm>, contestEntry: string|null, finishedAt: string|null}
 * @phpstan-type StashForm array{version: int, owner: string, materials: list<array{id: string, name: string, unit: string, quantity: int}>}
 */
final readonly class ProgressCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'id', 'owner', 'character', 'source', 'reference', 'visibility', 'budget', 'target', 'steps', 'expenses', 'uses', 'contestEntry', 'finishedAt'];

    private const array BUDGET_KEYS = ['currency', 'planned'];

    private const array TARGET_KEYS = ['convention', 'name', 'deadline'];

    private const array STEP_KEYS = ['id', 'title', 'status', 'startedAt', 'doneAt', 'notes', 'photos'];

    private const array PHOTO_KEYS = ['upload', 'takenAt', 'caption'];

    private const array EXPENSE_KEYS = ['id', 'label', 'amount', 'spentAt', 'step'];

    private const array USE_KEYS = ['material', 'step', 'quantity'];

    private const array STASH_KEYS = ['version', 'owner', 'materials'];

    private const array MATERIAL_KEYS = ['id', 'name', 'unit', 'quantity'];

    /**
     * @return ProjectForm
     */
    public function toArray(Project $project): array
    {
        return [
            'version' => self::VERSION,
            'id' => $project->id,
            'owner' => $project->owner,
            'character' => $project->character,
            'source' => $project->source,
            'reference' => $project->reference,
            'visibility' => $project->visibility->value,
            'budget' => $project->budget instanceof Budget ? ['currency' => $project->budget->currency, 'planned' => $project->budget->planned] : null,
            'target' => $project->target instanceof Target ? [
                'convention' => $project->target->convention,
                'name' => $project->target->name,
                'deadline' => $project->target->deadline->format(\DATE_ATOM),
            ] : null,
            'steps' => array_map(static fn (Step $step): array => [
                'id' => $step->id,
                'title' => $step->title,
                'status' => $step->status->value,
                'startedAt' => $step->startedAt?->format(\DATE_ATOM),
                'doneAt' => $step->doneAt?->format(\DATE_ATOM),
                'notes' => $step->notes,
                'photos' => array_map(static fn (Photo $photo): array => [
                    'upload' => $photo->upload,
                    'takenAt' => $photo->takenAt->format(\DATE_ATOM),
                    'caption' => $photo->caption,
                ], $step->photos),
            ], $project->steps),
            'expenses' => array_map(static fn (Expense $expense): array => [
                'id' => $expense->id,
                'label' => $expense->label,
                'amount' => $expense->amount,
                'spentAt' => $expense->spentAt->format(\DATE_ATOM),
                'step' => $expense->step,
            ], $project->expenses),
            'uses' => array_map(static fn (MaterialUse $use): array => [
                'material' => $use->material,
                'step' => $use->step,
                'quantity' => $use->quantity,
            ], $project->uses),
            'contestEntry' => $project->contestEntry,
            'finishedAt' => $project->finishedAt?->format(\DATE_ATOM),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidCosplayProgress when the form is not one this version writes, or holds a value the library refuses
     */
    public function fromArray(array $data): Project
    {
        $data = Stored::map($data, self::KEYS, 'project');
        $this->version($data['version']);
        $visibility = Visibility::tryFrom(Stored::string($data['visibility'], 'visibility')) ?? throw InvalidCosplayProgress::at('visibility', 'one of private, friends, public.');
        $steps = [];

        foreach (Stored::list($data['steps'], 'steps') as $index => $value) {
            $place = \sprintf('steps[%d]', $index);
            $steps[] = Stored::wrapped($place, fn (): Step => $this->step($value, $place));
        }

        $expenses = [];

        foreach (Stored::list($data['expenses'], 'expenses') as $index => $value) {
            $place = \sprintf('expenses[%d]', $index);
            $expense = Stored::map($value, self::EXPENSE_KEYS, $place);
            $id = Stored::string($expense['id'], $place.'.id');
            $label = Stored::string($expense['label'], $place.'.label');
            $amount = Stored::int($expense['amount'], $place.'.amount');
            $spentAt = $this->instant($expense['spentAt'], $place.'.spentAt');
            $step = Stored::nullableString($expense['step'], $place.'.step');
            $expenses[] = Stored::wrapped($place, static fn (): Expense => new Expense($id, $label, $amount, $spentAt, $step));
        }

        $uses = [];

        foreach (Stored::list($data['uses'], 'uses') as $index => $value) {
            $place = \sprintf('uses[%d]', $index);
            $use = Stored::map($value, self::USE_KEYS, $place);
            $material = Stored::string($use['material'], $place.'.material');
            $step = Stored::string($use['step'], $place.'.step');
            $quantity = Stored::int($use['quantity'], $place.'.quantity');
            $uses[] = Stored::wrapped($place, static fn (): MaterialUse => new MaterialUse($material, $step, $quantity));
        }

        $id = Stored::string($data['id'], 'id');
        $owner = Stored::string($data['owner'], 'owner');
        $character = Stored::string($data['character'], 'character');
        $source = Stored::string($data['source'], 'source');
        $reference = Stored::nullableString($data['reference'], 'reference');
        $budget = $this->budget($data['budget']);
        $target = $this->target($data['target']);
        $contestEntry = Stored::nullableString($data['contestEntry'], 'contestEntry');
        $finishedAt = null === $data['finishedAt'] ? null : $this->instant($data['finishedAt'], 'finishedAt');

        return Stored::wrapped('project', static fn (): Project => Project::restore($id, $owner, $character, $source, $reference, $visibility, $budget, $target, $steps, $expenses, $uses, $contestEntry, $finishedAt));
    }

    /**
     * @return StashForm
     */
    public function stashToArray(Stash $stash): array
    {
        return [
            'version' => self::VERSION,
            'owner' => $stash->owner,
            'materials' => array_map(static fn (Material $material): array => [
                'id' => $material->id,
                'name' => $material->name,
                'unit' => $material->unit,
                'quantity' => $material->quantity,
            ], $stash->materials),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidCosplayProgress when the form is not one this version writes, or holds a value the library refuses
     */
    public function stashFromArray(array $data): Stash
    {
        $data = Stored::map($data, self::STASH_KEYS, 'stash');
        $this->version($data['version']);
        $materials = [];

        foreach (Stored::list($data['materials'], 'materials') as $index => $value) {
            $place = \sprintf('materials[%d]', $index);
            $material = Stored::map($value, self::MATERIAL_KEYS, $place);
            $id = Stored::string($material['id'], $place.'.id');
            $name = Stored::string($material['name'], $place.'.name');
            $unit = Stored::string($material['unit'], $place.'.unit');
            $quantity = Stored::int($material['quantity'], $place.'.quantity');
            $materials[] = Stored::wrapped($place, static fn (): Material => new Material($id, $name, $unit, $quantity));
        }

        $owner = Stored::string($data['owner'], 'owner');

        return Stored::wrapped('stash', static fn (): Stash => new Stash($owner, $materials));
    }

    /**
     * @throws InvalidCosplayProgress
     */
    private function version(mixed $version): void
    {
        if (self::VERSION !== $version) {
            throw InvalidCosplayProgress::at('version', \sprintf('%d, the version this library writes.', self::VERSION));
        }
    }

    /**
     * @throws InvalidCosplayProgress
     */
    private function budget(mixed $value): ?Budget
    {
        if (null === $value) {
            return null;
        }

        $data = Stored::map($value, self::BUDGET_KEYS, 'budget');
        $currency = Stored::string($data['currency'], 'budget.currency');
        $planned = Stored::nullableInt($data['planned'], 'budget.planned');

        return Stored::wrapped('budget', static fn (): Budget => new Budget($currency, $planned));
    }

    /**
     * @throws InvalidCosplayProgress
     */
    private function target(mixed $value): ?Target
    {
        if (null === $value) {
            return null;
        }

        $data = Stored::map($value, self::TARGET_KEYS, 'target');
        $convention = Stored::string($data['convention'], 'target.convention');
        $name = Stored::string($data['name'], 'target.name');
        $deadline = $this->instant($data['deadline'], 'target.deadline');

        return Stored::wrapped('target', static fn (): Target => new Target($convention, $name, $deadline));
    }

    /**
     * @throws InvalidCosplayProgress
     */
    private function step(mixed $value, string $place): Step
    {
        $data = Stored::map($value, self::STEP_KEYS, $place);
        $status = StepStatus::tryFrom(Stored::string($data['status'], $place.'.status')) ?? throw InvalidCosplayProgress::at($place.'.status', 'one of planned, in-progress, done.');
        $photos = [];

        foreach (Stored::list($data['photos'], $place.'.photos') as $index => $item) {
            $at = \sprintf('%s.photos[%d]', $place, $index);
            $photo = Stored::map($item, self::PHOTO_KEYS, $at);
            $upload = Stored::string($photo['upload'], $at.'.upload');
            $takenAt = $this->instant($photo['takenAt'], $at.'.takenAt');
            $caption = Stored::nullableString($photo['caption'], $at.'.caption');
            $photos[] = Stored::wrapped($at, static fn (): Photo => new Photo($upload, $takenAt, $caption));
        }

        return Step::restore(
            Stored::string($data['id'], $place.'.id'),
            Stored::string($data['title'], $place.'.title'),
            $status,
            null === $data['startedAt'] ? null : $this->instant($data['startedAt'], $place.'.startedAt'),
            null === $data['doneAt'] ? null : $this->instant($data['doneAt'], $place.'.doneAt'),
            Stored::nullableString($data['notes'], $place.'.notes'),
            $photos,
        );
    }

    /**
     * @throws InvalidCosplayProgress
     */
    private function instant(mixed $value, string $place): DateTimeImmutable
    {
        $text = Stored::string($value, $place);
        $instant = DateTimeImmutable::createFromFormat(\DATE_ATOM, $text, new DateTimeZone('UTC'));

        if (false === $instant || $instant->format(\DATE_ATOM) !== $text) {
            throw InvalidCosplayProgress::at($place, 'an instant written as 2027-05-01T09:00:00+00:00.');
        }

        return $instant;
    }
}
