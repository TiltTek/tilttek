<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Store;

use Override;
use Tilttek\TablePresence\Contract\PresenceStore;
use Tilttek\TablePresence\Exception\PresenceConflict;
use Tilttek\TablePresence\Table;

/**
 * The tables in memory, for tests: they last as long as the object.
 */
final class InMemoryPresenceStore implements PresenceStore
{
    /** @var array<string, Table> by identifier */
    private array $tables = [];

    #[Override]
    public function table(string $id): ?Table
    {
        return $this->tables[$id] ?? null;
    }

    #[Override]
    public function save(Table $table): Table
    {
        if ($table->version !== ($this->tables[$table->id]->version ?? 0)) {
            throw PresenceConflict::changed($table->id);
        }

        return $this->tables[$table->id] = $table->withVersion($table->version + 1);
    }
}
