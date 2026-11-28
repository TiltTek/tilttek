<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Store;

use Override;
use Tilttek\Spotlight\Contract\TableStore;
use Tilttek\Spotlight\Exception\SpotlightConflict;
use Tilttek\Spotlight\Table;

/**
 * The tables in memory, for tests: they last as long as the object.
 */
final class InMemoryTableStore implements TableStore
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
            throw SpotlightConflict::changed($table->id);
        }

        return $this->tables[$table->id] = $table->withVersion($table->version + 1);
    }
}
