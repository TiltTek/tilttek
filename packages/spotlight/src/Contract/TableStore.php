<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Contract;

use Tilttek\Spotlight\Exception\SpotlightConflict;
use Tilttek\Spotlight\Table;

/**
 * Keeps the tables, each at a version.
 */
interface TableStore
{
    /**
     * The table, or null when none has the identifier.
     */
    public function table(string $id): ?Table;

    /**
     * Keeps the table at the next version, and returns it. A table at version 0 is new; any other is kept only when the
     * store holds it at that version.
     *
     * @throws SpotlightConflict when the table is new and the store has one of its identifier, or the store holds it at
     *                           another version; nothing is kept
     */
    public function save(Table $table): Table;
}
