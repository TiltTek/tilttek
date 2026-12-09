<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;

/**
 * One step of a costume — patterning the cape, sealing the foam, wig styling —: its title, where it stands, when it
 * was started and done, the notes of the maker, and its dated photos. Instants are kept in UTC.
 */
final readonly class Step
{
    public const int MAX_TITLE = 200;

    public const int MAX_NOTES = 4_000;

    public const int MAX_PHOTOS = 50;

    /**
     * @param list<Photo> $photos
     */
    private function __construct(
        public string $id,
        public string $title,
        public StepStatus $status,
        public ?DateTimeImmutable $startedAt,
        public ?DateTimeImmutable $doneAt,
        public ?string $notes,
        public array $photos,
    ) {
    }

    /**
     * A planned step, without notes or photos.
     *
     * @throws InvalidCosplayProgress when the identifier or the title is out of its shape
     */
    public static function of(string $id, string $title): self
    {
        return self::restore($id, $title, StepStatus::Planned, null, null, null, []);
    }

    /**
     * A step as it was kept: a planned step was neither started nor done, a step in progress was started and not
     * done, a step done was started, then done.
     *
     * @param list<Photo> $photos
     *
     * @throws InvalidCosplayProgress when a value is out of its shape, the instants do not match the status, or the
     *                                photos are too many
     */
    public static function restore(string $id, string $title, StepStatus $status, ?DateTimeImmutable $startedAt, ?DateTimeImmutable $doneAt, ?string $notes, array $photos): self
    {
        $id = Text::identifier($id, 'A step identifier');
        $title = Text::line($title, 'The title of a step', self::MAX_TITLE);
        $notes = null === $notes ? null : Text::text($notes, 'The notes of a step', self::MAX_NOTES);
        $startedAt = $startedAt instanceof DateTimeImmutable ? Text::utc($startedAt) : null;
        $doneAt = $doneAt instanceof DateTimeImmutable ? Text::utc($doneAt) : null;
        $consistent = match ($status) {
            StepStatus::Planned => !$startedAt instanceof DateTimeImmutable && !$doneAt instanceof DateTimeImmutable,
            StepStatus::InProgress => $startedAt instanceof DateTimeImmutable && !$doneAt instanceof DateTimeImmutable,
            StepStatus::Done => $startedAt instanceof DateTimeImmutable && $doneAt instanceof DateTimeImmutable && $doneAt >= $startedAt,
        };

        if (!$consistent) {
            throw InvalidCosplayProgress::because(\sprintf('Step "%s" is %s: a planned step was neither started nor done, a step in progress was started and not done, a step done was done after it started.', $id, $status->value));
        }

        if (\count($photos) > self::MAX_PHOTOS) {
            throw InvalidCosplayProgress::because(\sprintf('Step "%s" holds %d photos at most.', $id, self::MAX_PHOTOS));
        }

        return new self($id, $title, $status, $startedAt, $doneAt, $notes, $photos);
    }

    /**
     * @throws ProgressRefused when the step is not planned
     */
    public function start(DateTimeImmutable $now): self
    {
        if (StepStatus::Planned !== $this->status) {
            throw ProgressRefused::because(\sprintf('Step "%s" is %s; only a planned step starts.', $this->id, $this->status->value));
        }

        return new self($this->id, $this->title, StepStatus::InProgress, Text::utc($now), null, $this->notes, $this->photos);
    }

    /**
     * The step done at this instant; a planned step is started at the same instant.
     *
     * @throws ProgressRefused when the step is already done, or was started after this instant
     */
    public function complete(DateTimeImmutable $now): self
    {
        if (StepStatus::Done === $this->status) {
            throw ProgressRefused::because(\sprintf('Step "%s" is already done.', $this->id));
        }

        $now = Text::utc($now);

        if ($this->startedAt instanceof DateTimeImmutable && $now < $this->startedAt) {
            throw ProgressRefused::because(\sprintf('Step "%s" is done after it started.', $this->id));
        }

        return new self($this->id, $this->title, StepStatus::Done, $this->startedAt ?? $now, $now, $this->notes, $this->photos);
    }

    /**
     * A step done, back in progress: the maker takes it up again.
     *
     * @throws ProgressRefused when the step is not done
     */
    public function reopen(): self
    {
        if (StepStatus::Done !== $this->status) {
            throw ProgressRefused::because(\sprintf('Step "%s" is %s; only a step done reopens.', $this->id, $this->status->value));
        }

        return new self($this->id, $this->title, StepStatus::InProgress, $this->startedAt, null, $this->notes, $this->photos);
    }

    /**
     * @throws InvalidCosplayProgress when the notes are blank or too long
     */
    public function withNotes(?string $notes): self
    {
        return self::restore($this->id, $this->title, $this->status, $this->startedAt, $this->doneAt, $notes, $this->photos);
    }

    /**
     * @throws InvalidCosplayProgress when the step already holds as many photos as it may
     */
    public function withPhoto(Photo $photo): self
    {
        return self::restore($this->id, $this->title, $this->status, $this->startedAt, $this->doneAt, $this->notes, [...$this->photos, $photo]);
    }

    public function isDone(): bool
    {
        return StepStatus::Done === $this->status;
    }
}
