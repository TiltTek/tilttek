<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Contract;

/**
 * The reference tables a screen may name, by their keys: the port to the application's catalogue of tables.
 * `Adapter\ReferenceTablesIndex` reads a `TableCatalogue` of `tilttek/reference-tables`.
 */
interface TableIndex
{
    /**
     * Whether a table has the key. It answers from memory or from one indexed read: a screen asks it once for each
     * table it names.
     */
    public function has(string $key): bool;
}
