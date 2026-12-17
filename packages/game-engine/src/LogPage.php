<?php

declare(strict_types=1);

namespace Tilttek\GameEngine;

use Tilttek\GameEngine\Exception\InvalidGame;

/**
 * A page of the log of a table: its header, seed included, and the moves from `$from`, at most `$size` of them, so that
 * showing the log of a long game never holds it whole. A reader asks for the pages in turn from the move 1, follows
 * `next()` until it is null, checks that every page holds the same commitment, and replays the moves put end to end,
 * which read back with `GameLog::fromArray()`; `LogPages` does so on the server.
 */
final readonly class LogPage
{
    /** The most moves a page may hold: with payloads of at most `Move::MAX_PAYLOAD` bytes, about 4 MiB of JSON. */
    public const int MAX_MOVES = 256;

    /**
     * @param int              $from  the place in the log of the first move, from 1; the number of moves plus 1 for the
     *                                page past the last move, which holds none
     * @param list<LoggedMove> $moves the moves from `$from`, as many as the log holds up to `$size`
     * @param int              $size  the most moves a page holds, from 1 to `MAX_MOVES`
     *
     * @throws InvalidGame
     */
    public function __construct(
        public LogHeader $header,
        public int $from,
        public array $moves,
        public int $size = self::MAX_MOVES,
    ) {
        self::checkSize($size);

        if ($from < 1 || $from > $header->sequence + 1) {
            throw InvalidGame::because(\sprintf('A page of the log of the table "%s" starts at the move %d, not 1 to %d.', $header->gameId, $from, $header->sequence + 1));
        }

        $expected = min($size, $header->sequence - $from + 1);

        if (\count($moves) !== $expected) {
            throw InvalidGame::because(\sprintf('The page of the log of the table "%s" from the move %d holds %d moves, not %d.', $header->gameId, $from, \count($moves), $expected));
        }

        foreach ($moves as $index => $move) {
            if ($move->sequence !== $from + $index) {
                throw InvalidGame::because(\sprintf('The move %d of the log of the table "%s" is numbered %d.', $from + $index, $header->gameId, $move->sequence));
            }
        }
    }

    /**
     * Refuses a size of page out of 1 to `MAX_MOVES`.
     *
     * @throws InvalidGame
     */
    public static function checkSize(int $size): void
    {
        if ($size < 1 || $size > self::MAX_MOVES) {
            throw InvalidGame::because(\sprintf('A page of a log holds 1 to %d moves, not %d.', self::MAX_MOVES, $size));
        }
    }

    /**
     * Where the next page starts, or null when this one holds the last move.
     */
    public function next(): ?int
    {
        $next = $this->from + \count($this->moves);

        return $next > $this->header->sequence ? null : $next;
    }

    /**
     * The page as plain values: the fields of `GameLog::toArray()` with the moves of the page only, the commitment, the
     * number of moves of the whole log, and where this page and the next start.
     *
     * @return array{game_id: string, game: string, version: string, seed: string, seats: list<string>, options: array<string, bool|int|string>, commitment: string, total: int, from: int, next: ?int, moves: list<array{type: string, seat: ?string, payload: array<string, mixed>, drew: bool}>}
     */
    public function toArray(): array
    {
        return [
            'game_id' => $this->header->gameId,
            'game' => $this->header->game,
            'version' => $this->header->version,
            'seed' => $this->header->seed,
            'seats' => $this->header->seats,
            'options' => $this->header->options,
            'commitment' => $this->header->commitment(),
            'total' => $this->header->sequence,
            'from' => $this->from,
            'next' => $this->next(),
            'moves' => array_map(static fn (LoggedMove $logged): array => $logged->toArray(), $this->moves),
        ];
    }
}
