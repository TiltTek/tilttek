<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Store;

use Override;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Contract\SheetStore;
use Tilttek\CharacterSheet\Exception\SheetConflict;

/**
 * The sheets in memory, for tests: they last as long as the object.
 */
final class InMemorySheetStore implements SheetStore
{
    /** @var array<string, CharacterSheet> by identifier */
    private array $sheets = [];

    #[Override]
    public function sheet(string $id): ?CharacterSheet
    {
        return $this->sheets[$id] ?? null;
    }

    #[Override]
    public function save(CharacterSheet $sheet): CharacterSheet
    {
        if ($sheet->version !== ($this->sheets[$sheet->id]->version ?? 0)) {
            throw SheetConflict::changed($sheet->id);
        }

        return $this->sheets[$sheet->id] = $sheet->with(version: $sheet->version + 1);
    }

    #[Override]
    public function delete(CharacterSheet $sheet): void
    {
        if ($sheet->version !== ($this->sheets[$sheet->id]->version ?? null)) {
            throw SheetConflict::changed($sheet->id);
        }

        unset($this->sheets[$sheet->id]);
    }
}
