<?php

declare(strict_types=1);

namespace Tilttek\Kudos\Tests\Unit\Fixture;

use Override;
use RuntimeException;
use Tilttek\Activity\Entry;
use Tilttek\Activity\JournalObserver;

/**
 * An observer of the journal that fails on the first entry it is told of, once the entry is written.
 */
final class JournalListener implements JournalObserver
{
    private bool $failed = false;

    #[Override]
    public function appended(Entry $entry): void
    {
        if (!$this->failed) {
            $this->failed = true;

            throw new RuntimeException('Badges down');
        }
    }
}
