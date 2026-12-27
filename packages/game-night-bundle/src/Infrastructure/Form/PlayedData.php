<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\Table;

/**
 * A game played at a table of a night, as the form gives it.
 *
 * @internal
 */
final class PlayedData
{
    public ?string $table = null;

    /** @var array<array-key, string> */
    public array $players = [];

    public ?int $guests = 0;

    public ?int $minutes = null;

    /** Drawn with the page, so that the same form sent twice logs the game once. */
    public ?string $key = null;

    /**
     * The first table of the game, with those who sit there.
     */
    public static function at(GameNight $night, string $game): self
    {
        $data = new self();
        $table = array_find($night->tables, static fn (Table $table): bool => $game === $table->game);

        if (!$table instanceof Table) {
            return $data;
        }

        $data->table = $table->id;
        $guests = 0;

        foreach ($night->confirmed() as $registration) {
            if ($table->id === $registration->table) {
                $data->players[] = $registration->member;
                $guests += $registration->places() - 1;
            }
        }

        $data->guests = $guests;

        return $data;
    }
}
