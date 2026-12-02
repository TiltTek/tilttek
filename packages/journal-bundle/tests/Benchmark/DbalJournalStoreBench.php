<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Benchmark;

use LogicException;
use Tilttek\Journal\Block;
use Tilttek\Journal\Entry;
use Tilttek\Journal\Genre;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Database;

/**
 * What the journal costs kept in the database, beside the memory store of the library's own benchmark: on SQLite in
 * memory, a campaign of 1 000 entries of 20 blocks, one entry read, the whole journal read — what a timeline reads, two
 * queries whatever its size —, and a change saved, its 20 blocks written again in one transaction.
 */
final class DbalJournalStoreBench
{
    private readonly DbalJournalStore $store;

    private Entry $changed;

    public function __construct()
    {
        $this->store = new DbalJournalStore(Database::connection());
        $blocks = array_map(static fn (int $index): Block => new Block('b'.$index, 'The party rested at [[The Mill]]. '.str_repeat('They slept until dawn. ', 9)), range(1, 20));

        for ($index = 1; $index <= 1_000; ++$index) {
            $this->store->save(new Entry('e'.$index, 'c1', Genre::Session, 'member:'.($index % 6), 'Session '.$index, $blocks, subject: 's'.$index));
        }

        $this->changed = $this->store->entry('e500') ?? throw new LogicException('The entry was kept.');
    }

    public function benchReadOneEntry(): void
    {
        $this->store->entry('e500');
    }

    public function benchReadAJournalOf1000Entries(): void
    {
        $this->store->entries('c1');
    }

    public function benchSaveAChangeOf20Blocks(): void
    {
        $this->changed = $this->store->save($this->changed->with(title: 'Session '.$this->changed->version));
    }
}
