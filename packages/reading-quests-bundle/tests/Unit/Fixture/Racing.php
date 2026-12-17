<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use Closure;
use Override;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * A repository where another request stores the same reading just before the next save: that save meets a conflict.
 * With `$theirs`, the other request stores that reading instead, in its own transaction, right after the next read.
 */
final class Racing implements ReadingRepository
{
    public bool $armed = false;

    public ?StoredReading $theirs = null;

    public function __construct(
        private readonly ReadingRepository $inner,
    ) {
    }

    #[Override]
    public function current(string $reader, string $book): ?StoredReading
    {
        $current = $this->inner->current($reader, $book);

        if ($this->theirs instanceof StoredReading) {
            $this->inner->save($reader, $book, $this->theirs);
            $this->theirs = null;
        }

        return $current;
    }

    #[Override]
    public function save(string $reader, string $book, StoredReading $reading): StoredReading
    {
        if ($this->armed) {
            $this->armed = false;
            $this->inner->save($reader, $book, $reading);
        }

        return $this->inner->save($reader, $book, $reading);
    }

    #[Override]
    public function atomically(Closure $work): mixed
    {
        return $this->inner->atomically($work);
    }
}
