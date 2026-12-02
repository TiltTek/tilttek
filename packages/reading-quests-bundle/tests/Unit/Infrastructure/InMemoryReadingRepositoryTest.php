<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryReadingRepository;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(InMemoryReadingRepository::class)]
final class InMemoryReadingRepositoryTest extends ReadingRepositoryContract
{
    public function testResetEmptiesIt(): void
    {
        $repository = new InMemoryReadingRepository();
        $repository->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $repository->reset();

        self::assertNull($repository->current(Shelf::READER, Shelf::BOOK));
    }

    public function testAReaderWhoseNameHoldsALineBreakIsNotAnotherReadersBook(): void
    {
        $repository = new InMemoryReadingRepository();
        $repository->save("a\nb", 'c', new StoredReading(1, Shelf::progressAt(1)));

        self::assertNull($repository->current('a', "b\nc"));
        self::assertNotNull($repository->current("a\nb", 'c'));
    }

    #[Override]
    protected function repository(): InMemoryReadingRepository
    {
        return new InMemoryReadingRepository();
    }
}
