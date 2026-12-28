<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use DateTimeInterface;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Application\PlayReader;

/**
 * The plays of a member as a file, each as its page shows it to them.
 */
final readonly class PlayExport
{
    /** The most plays of a file, the latest: a longer log is taken home one period at a time. */
    public const int MAX_PLAYS = 10_000;

    private const int BATCH = 200;

    private const array COLUMNS = ['id', 'game', 'played_at', 'minutes', 'result', 'group', 'other_group', 'place', 'score', 'won', 'players', 'names'];

    public function __construct(
        private PlayReader $reader,
        private PlayLines $lines,
    ) {
    }

    public function json(PlayQuery $query, string $member): string
    {
        $plays = [];

        foreach ($this->plays($query, $member) as $play) {
            $plays[] = [
                'id' => $play->id,
                'game' => $play->game,
                'played_at' => $play->playedAt?->format(DateTimeInterface::ATOM),
                'minutes' => $play->minutes,
                'result' => $play->result->value,
                'group' => $play->group,
                'other_group' => $play->isReadByOthers(),
                'place' => $play->place,
                'seats' => array_map(static fn (SeatLine $seat): array => ['name' => $seat->name, 'score' => $seat->score, 'won' => $seat->won, 'you' => $seat->own], $play->seats),
            ];
        }

        return json_encode(['plays' => $plays], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT);
    }

    public function csv(PlayQuery $query, string $member): string
    {
        $lines = [implode(',', self::COLUMNS)];

        foreach ($this->plays($query, $member) as $play) {
            $seat = $play->seat();
            $lines[] = implode(',', array_map($this->cell(...), [
                $play->id,
                $play->game,
                $play->playedAt?->format(DateTimeInterface::ATOM),
                $play->minutes,
                $play->result->value,
                $play->group,
                $play->isReadByOthers() ? 1 : 0,
                $play->place,
                $seat?->score,
                true === $seat?->won ? 1 : 0,
                \count($play->seats),
                implode('; ', array_map(static fn (SeatLine $seat): string => $seat->name, $play->seats)),
            ]));
        }

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @return iterable<PlayLine>
     */
    private function plays(PlayQuery $query, string $member): iterable
    {
        for ($offset = 0; $offset < self::MAX_PLAYS; $offset += self::BATCH) {
            $plays = $this->reader->page($query, $member, $offset, self::BATCH);

            if ([] === $plays) {
                return;
            }

            yield from $this->lines->of($plays, $member);
        }
    }

    private function cell(string|int|null $value): string
    {
        if (!\is_string($value)) {
            return (string) $value;
        }

        // A spreadsheet runs a text that starts so as a formula.
        if (1 === preg_match('/^\s*[=+\-@\t\r]/', $value)) {
            $value = "'".$value;
        }

        return '"'.str_replace('"', '""', $value).'"';
    }
}
