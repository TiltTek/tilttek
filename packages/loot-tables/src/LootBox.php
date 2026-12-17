<?php

declare(strict_types=1);

namespace Tilttek\LootTables;

use Tilttek\Dice\Die\StandardDie;
use Tilttek\Dice\Expression\Dice;
use Tilttek\Dice\Expression\Pool;
use Tilttek\LootTables\Exception\InvalidLoot;

/**
 * What a product rolls: its tables, in order, each rolled once with its own die. Six tables of six entries roll 6d6;
 * a d20 table and two d8 tables roll 1d20, 1d8 and 1d8. A table may come back more than once.
 */
final readonly class LootBox
{
    /** The most tables: the expressions `tilttek/dice` rolls together by default. */
    public const int MAX_TABLES = 10;

    /** What the fingerprint of a box hashes before the box, so that it is never the hash of anything else. */
    private const string FINGERPRINT = "tilttek/loot-tables box v1\n";

    /**
     * @var non-empty-list<LootTable>
     */
    public array $tables;

    /**
     * @param string          $key    1 to 64 lowercase letters, digits, "_" or "-", starting with a letter or a digit
     * @param string          $name   1 to 200 characters of UTF-8, not blank
     * @param list<LootTable> $tables 1 to 10, in the order they are rolled
     *
     * @throws InvalidLoot
     */
    public function __construct(
        public string $key,
        public string $name,
        array $tables,
    ) {
        if (1 !== preg_match(LootEntry::KEY_PATTERN, $key)) {
            throw InvalidLoot::because(\sprintf('"%s" is not the key of a box: 1 to 64 lowercase letters, digits, "_" or "-".', $key));
        }

        LootEntry::checkName($name, \sprintf('The name of the box %s', $key), LootTable::MAX_NAME);
        if ([] === $tables || \count($tables) > self::MAX_TABLES) {
            throw InvalidLoot::because(\sprintf('The box %s has %d tables; a box has 1 to %d.', $key, \count($tables), self::MAX_TABLES));
        }

        $this->tables = $tables;
    }

    /**
     * A box of one table: a text drawn from a list.
     */
    public static function single(LootTable $table): self
    {
        return new self($table->key, $table->name, [$table]);
    }

    /**
     * The sides of each die, in the order of the tables.
     *
     * @return non-empty-list<int>
     */
    public function dice(): array
    {
        return array_map(static fn (LootTable $table): int => $table->sides(), $this->tables);
    }

    /**
     * The fingerprint of the box as it stands: the SHA-256, in hexadecimal, of its key and name, and of each table in
     * order with its key, its name and each entry in order — key, name, image and slot. Any change to what the box gives
     * changes it, so that a draw committed to a box is a draw of that version of the box, rewards included. The
     * provenance of the tables is left out: it says where a table comes from, not what it gives.
     */
    public function fingerprint(): string
    {
        $tables = array_map(static fn (LootTable $table): array => [
            $table->key,
            $table->name,
            array_map(static fn (LootEntry $entry): array => [$entry->key, $entry->name, $entry->image, $entry->slot], $table->entries),
        ], $this->tables);

        return hash('sha256', self::FINGERPRINT.json_encode([$this->key, $this->name, $tables], \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR));
    }

    /**
     * The licences of its tables, each once, in the order of the tables: more than one, and an export or a sheet of the
     * box names each table's own.
     *
     * @return list<string>
     */
    public function licences(): array
    {
        $licences = [];

        foreach ($this->tables as $table) {
            if ($table->provenance instanceof Provenance && !\in_array($table->provenance->licence, $licences, true)) {
                $licences[] = $table->provenance->licence;
            }
        }

        return $licences;
    }

    /**
     * Its tables without a provenance, each once, in the order of the tables: what is still to be traced before the box
     * is sold.
     *
     * @return list<LootTable>
     */
    public function unattributed(): array
    {
        $tables = [];

        foreach ($this->tables as $table) {
            if (!$table->provenance instanceof Provenance && !\in_array($table, $tables, true)) {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    /**
     * The dice of the box as `tilttek/dice` rolls them: one instruction per table, `1d6, 1d6, 1d20`.
     */
    public function pool(): Pool
    {
        return new Pool(...array_map(static fn (int $sides): Dice => new Dice(1, new StandardDie($sides)), $this->dice()));
    }
}
