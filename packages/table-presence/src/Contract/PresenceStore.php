<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Contract;

use Tilttek\TablePresence\Exception\PresenceConflict;
use Tilttek\TablePresence\Table;

/**
 * Keeps the tables, each at a version.
 */
interface PresenceStore
{
    /**
     * The table, or null when none has the identifier.
     */
    public function table(string $id): ?Table;

    /**
     * Keeps the table at the next version, and returns it. A table at version 0 is new; any other is kept only when the
     * store holds it at that version.
     *
     * @throws PresenceConflict when the table is new and the store has one of its identifier, or the store holds it at
     *                          another version; nothing is kept
     */
    public function save(Table $table): Table;
}
