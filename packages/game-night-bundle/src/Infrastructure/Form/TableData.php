<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use Tilttek\GameCatalog\Entry;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Table;

/**
 * A table as the form gives it, without its game, which the address of the page names.
 *
 * @internal
 */
final class TableData
{
    /** The seats of a new table, when no game says how many it takes. */
    public const int SEATS = 4;

    public ?int $seats = self::SEATS;

    public ?string $leader = null;

    /** Whether the table has the game the page shows. */
    public bool $game = true;

    /** Drawn with the page of a new table, so that the same form sent twice adds it once. */
    public ?string $key = null;

    /** The mark of the table the form was shown with; null for a new one. */
    public ?string $seen = null;

    /**
     * A new table, with the seats its game takes at most.
     */
    public static function for(?Entry $game): self
    {
        $data = new self();
        $data->seats = min($game?->details()->players->max ?? self::SEATS, Table::MAX_SEATS);

        return $data;
    }

    public static function of(Table $table): self
    {
        $data = new self();
        $data->seats = $table->seats;
        $data->leader = $table->leader;
        $data->seen = self::mark($table);

        return $data;
    }

    /**
     * What tells two states of a table apart, whatever else changed in its night.
     */
    public static function mark(?Table $table): ?string
    {
        return $table instanceof Table ? hash('xxh128', json_encode([$table->id, $table->seats, $table->game, $table->leader], \JSON_THROW_ON_ERROR)) : null;
    }

    /**
     * @throws InvalidNight when a value is out of its bounds
     */
    public function table(string $id, ?string $game): Table
    {
        return new Table($id, $this->seats ?? throw InvalidNight::because('A table has seats.'), $this->game ? $game : null, $this->leader);
    }
}
