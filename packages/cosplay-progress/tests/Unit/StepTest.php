<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\StepStatus;
use Tilttek\CosplayProgress\Tests\Unit\Fixture\Workshop;

#[CoversClass(Step::class)]
final class StepTest extends TestCase
{
    public function testAStepStartsPlannedWithoutNotesOrPhotos(): void
    {
        $step = Step::of('bow', 'The bow');

        self::assertSame('bow', $step->id);
        self::assertSame('The bow', $step->title);
        self::assertSame(StepStatus::Planned, $step->status);
        self::assertNull($step->startedAt);
        self::assertNull($step->doneAt);
        self::assertNull($step->notes);
        self::assertSame([], $step->photos);
        self::assertFalse($step->isDone());
        self::assertSame(str_repeat('t', 200), Step::of('s', str_repeat('t', 200))->title);
    }

    public function testAStepStartsThenIsDone(): void
    {
        $photo = new Photo('upload-1', Workshop::at('2027-03-02 12:00'));
        $step = Step::of('bow', 'The bow')->withNotes('Foam core')->withPhoto($photo);
        $started = $step->start(Workshop::at('2027-03-02 13:00'));

        self::assertSame(StepStatus::InProgress, $started->status);
        self::assertSame('2027-03-02T18:00:00+00:00', $started->startedAt?->format(\DATE_ATOM));
        self::assertSame('UTC', $started->startedAt->getTimezone()->getName());
        self::assertNull($started->doneAt);
        self::assertSame('Foam core', $started->notes);
        self::assertSame([$photo], $started->photos);
        self::assertSame('The bow', $started->title);
        self::assertSame('bow', $started->id);
        self::assertFalse($started->isDone());

        $done = $started->complete(Workshop::at('2027-03-20 18:00'));

        self::assertSame(StepStatus::Done, $done->status);
        self::assertSame('2027-03-02T18:00:00+00:00', $done->startedAt?->format(\DATE_ATOM));
        self::assertSame('2027-03-20T22:00:00+00:00', $done->doneAt?->format(\DATE_ATOM));
        self::assertSame('UTC', $done->doneAt->getTimezone()->getName());
        self::assertSame('Foam core', $done->notes);
        self::assertSame([$photo], $done->photos);
        self::assertSame('The bow', $done->title);
        self::assertSame('bow', $done->id);
        self::assertTrue($done->isDone());
    }

    public function testAPlannedStepDoneStartsAtTheSameInstant(): void
    {
        $done = Step::of('bow', 'The bow')->complete(Workshop::at('2027-03-20 18:00'));

        self::assertSame('2027-03-20T22:00:00+00:00', $done->startedAt?->format(\DATE_ATOM));
        self::assertSame('2027-03-20T22:00:00+00:00', $done->doneAt?->format(\DATE_ATOM));
    }

    public function testAStepMayBeDoneTheInstantItStarted(): void
    {
        $at = Workshop::at('2027-03-20 18:00');

        self::assertTrue(Step::of('bow', 'The bow')->start($at)->complete($at)->isDone());
    }

    public function testAStepDoneBeforeItStartedIsRefused(): void
    {
        $started = Step::of('bow', 'The bow')->start(Workshop::at('2027-03-20 18:00'));

        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Step "bow" is done after it started.');

        $started->complete(Workshop::at('2027-03-20 17:59:59'));
    }

    public function testOnlyAPlannedStepStarts(): void
    {
        $started = Step::of('bow', 'The bow')->start(Workshop::at('2027-03-20 18:00'));

        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Step "bow" is in-progress; only a planned step starts.');

        $started->start(Workshop::at('2027-03-21 18:00'));
    }

    public function testAStepDoneIsNotDoneTwice(): void
    {
        $done = Step::of('bow', 'The bow')->complete(Workshop::at('2027-03-20 18:00'));

        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Step "bow" is already done.');

        $done->complete(Workshop::at('2027-03-21 18:00'));
    }

    public function testAStepDoneReopensInProgress(): void
    {
        $photo = new Photo('upload-1', Workshop::at('2027-03-02 12:00'));
        $done = Step::of('bow', 'The bow')->withNotes('n')->withPhoto($photo)->start(Workshop::at('2027-03-02 13:00'))->complete(Workshop::at('2027-03-20 18:00'));
        $reopened = $done->reopen();

        self::assertSame(StepStatus::InProgress, $reopened->status);
        self::assertSame('2027-03-02T18:00:00+00:00', $reopened->startedAt?->format(\DATE_ATOM));
        self::assertNull($reopened->doneAt);
        self::assertSame('n', $reopened->notes);
        self::assertSame([$photo], $reopened->photos);
        self::assertSame('The bow', $reopened->title);
        self::assertSame('bow', $reopened->id);
    }

    public function testOnlyAStepDoneReopens(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('Step "bow" is planned; only a step done reopens.');

        Step::of('bow', 'The bow')->reopen();
    }

    public function testNotesAndPhotosKeepTheStatusAndTheInstants(): void
    {
        $done = Step::of('bow', 'The bow')->start(Workshop::at('2027-03-02 13:00'))->complete(Workshop::at('2027-03-20 18:00'));
        $photo = new Photo('upload-1', Workshop::at('2027-03-02 12:00'));
        $changed = $done->withNotes("Line one\nLine two")->withPhoto($photo);

        self::assertSame(StepStatus::Done, $changed->status);
        self::assertEquals($done->startedAt, $changed->startedAt);
        self::assertEquals($done->doneAt, $changed->doneAt);
        self::assertSame("Line one\nLine two", $changed->notes);
        self::assertSame([$photo], $changed->photos);
        self::assertNull($changed->withNotes(null)->notes);
        self::assertSame([$photo], $changed->withNotes(null)->photos);
        self::assertSame(str_repeat('n', 4_000), $done->withNotes(str_repeat('n', 4_000))->notes);
        self::assertNull($done->notes);
        self::assertSame([], $done->photos);
    }

    public function testNotesTooLongAreRefused(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('The notes of a step is a text of 1 to 4000 characters, not blank.');

        Step::of('bow', 'The bow')->withNotes(str_repeat('n', 4_001));
    }

    public function testAStepHoldsFiftyPhotosAtMost(): void
    {
        $step = Step::of('bow', 'The bow');

        for ($i = 0; $i < 50; ++$i) {
            $step = $step->withPhoto(new Photo('upload-'.$i, Workshop::at('2027-03-02 12:00')));
        }

        self::assertCount(50, $step->photos);
        self::assertSame('upload-49', $step->photos[49]->upload);

        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('Step "bow" holds 50 photos at most.');

        $step->withPhoto(new Photo('upload-50', Workshop::at('2027-03-02 12:00')));
    }

    public function testARestoredStepKeepsItsInstantsInUtc(): void
    {
        $step = Step::restore('bow', 'The bow', StepStatus::Done, Workshop::at('2027-03-02 13:00'), Workshop::at('2027-03-02 13:00'), 'n', []);

        self::assertSame('UTC', $step->startedAt?->getTimezone()->getName());
        self::assertSame('UTC', $step->doneAt?->getTimezone()->getName());
        self::assertSame('2027-03-02T18:00:00+00:00', $step->doneAt->format(\DATE_ATOM));
    }

    /**
     * @return iterable<string, array{StepStatus, ?DateTimeImmutable, ?DateTimeImmutable}>
     */
    public static function inconsistentSteps(): iterable
    {
        $start = Workshop::at('2027-03-02 13:00');
        $end = Workshop::at('2027-03-20 18:00');

        yield 'planned and started' => [StepStatus::Planned, $start, null];
        yield 'planned and done' => [StepStatus::Planned, null, $end];
        yield 'in progress and not started' => [StepStatus::InProgress, null, null];
        yield 'in progress and done' => [StepStatus::InProgress, $start, $end];
        yield 'in progress, done and not started' => [StepStatus::InProgress, null, $end];
        yield 'done and not started' => [StepStatus::Done, null, $end];
        yield 'done and not done' => [StepStatus::Done, $start, null];
        yield 'done before it started' => [StepStatus::Done, $end, $start];
    }

    #[DataProvider('inconsistentSteps')]
    public function testARestoredStepWhoseInstantsDoNotMatchItsStatusIsRefused(StepStatus $status, ?DateTimeImmutable $startedAt, ?DateTimeImmutable $doneAt): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('Step "bow" is %s: a planned step was neither started nor done, a step in progress was started and not done, a step done was done after it started.', $status->value));

        Step::restore('bow', 'The bow', $status, $startedAt, $doneAt, null, []);
    }

    public function testAStepOfABadIdentifierOrTitleIsRefused(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('The title of a step is one line of 1 to 200 characters, not blank.');

        Step::of('bow', str_repeat('t', 201));
    }

    public function testAStepOfABadIdentifierIsRefused(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A step identifier is 1 to 64 ASCII letters');

        Step::of('-bow', 'The bow');
    }
}
