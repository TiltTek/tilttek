<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * A repository where another request stores the same reading just before the next save: that save meets a conflict.
 */
final class Racing implements ReadingRepository
{
    public bool $armed = false;

    public function __construct(
        private readonly ReadingRepository $inner,
    ) {
    }

    #[Override]
    public function current(string $reader, string $book): ?StoredReading
    {
        return $this->inner->current($reader, $book);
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
}
