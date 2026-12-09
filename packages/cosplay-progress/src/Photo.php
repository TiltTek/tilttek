<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * A photo of a step: the upload the application keeps — its identifier or its address —, the instant it was taken,
 * kept in UTC, and a caption or none.
 */
final readonly class Photo
{
    public const int MAX_UPLOAD = 255;

    public const int MAX_CAPTION = 200;

    public string $upload;

    public DateTimeImmutable $takenAt;

    public ?string $caption;

    /**
     * @throws InvalidCosplayProgress when the upload or the caption is blank, too long or on several lines
     */
    public function __construct(string $upload, DateTimeImmutable $takenAt, ?string $caption = null)
    {
        $this->upload = Text::line($upload, 'The upload of a photo', self::MAX_UPLOAD);
        $this->takenAt = Text::utc($takenAt);
        $this->caption = null === $caption ? null : Text::line($caption, 'The caption of a photo', self::MAX_CAPTION);
    }
}
