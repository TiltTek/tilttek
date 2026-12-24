<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Application\Contract\CuePublisher;
use Tilttek\SoundboardBundle\Application\PlayerCue;

/**
 * A publisher that keeps each cue with the reference of its table.
 */
final class RecordingPublisher implements CuePublisher
{
    /** @var list<array{string, PlayerCue}> */
    public array $cues = [];

    #[Override]
    public function publish(ResourceReference $table, PlayerCue $cue): void
    {
        $this->cues[] = [$table->toString(), $cue];
    }
}
