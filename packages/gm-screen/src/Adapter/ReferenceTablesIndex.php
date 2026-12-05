<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Adapter;

use Override;
use Tilttek\GmScreen\Contract\TableIndex;
use Tilttek\ReferenceTables\TableCatalogue;

/**
 * The tables of a `TableCatalogue` of `tilttek/reference-tables`, by their keys.
 */
final readonly class ReferenceTablesIndex implements TableIndex
{
    public function __construct(private TableCatalogue $catalogue)
    {
    }

    #[Override]
    public function has(string $key): bool
    {
        return $this->catalogue->has($key);
    }
}
