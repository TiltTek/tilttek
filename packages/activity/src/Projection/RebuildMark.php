<?php

declare(strict_types=1);

namespace Tilttek\Activity\Projection;

use DateTimeImmutable;

/**
 * What is left of a rebuild, kept among the checkpoints so that a run stopped halfway is taken up by the next one.
 *
 * It takes two checkpoints of its own, whose names start with `#`, which no projection's name can, and hold a hash of
 * the projection's: a name of 64 characters leaves no room for a prefix.
 *
 * @internal
 */
final readonly class RebuildMark
{
    /**
     * The start kept for a rebuild of everything: 0 says that no rebuild is under way.
     */
    private const int EVERYTHING = 1;

    /**
     * Holds the first second of the period, or {@see self::EVERYTHING}.
     */
    private string $sinceKey;

    /**
     * Holds twice the last position to replay, plus one once the projection is reset: both change in one write.
     */
    private string $endKey;

    public function __construct(
        private Checkpoints $checkpoints,
        string $projection,
    ) {
        $hash = hash('xxh128', $projection);
        $this->sinceKey = '#since:'.$hash;
        $this->endKey = '#end:'.$hash;
    }

    /**
     * Marks a rebuild as begun; returns the start of its period, the earlier one when a rebuild stopped halfway had
     * already forgotten more.
     *
     * The period is replayed up to the last position the projection had seen, and what follows is handed to it whole.
     * A rebuild of everything leaves nothing out, and goes to the end of the journal.
     *
     * @param int $seen the projection's checkpoint, which no longer says what it had seen once a rebuild began
     * @param int $last the last position of the journal
     */
    public function begin(?DateTimeImmutable $since, int $seen, int $last): ?DateTimeImmutable
    {
        $start = $since instanceof DateTimeImmutable ? max(self::EVERYTHING, $since->getTimestamp()) : self::EVERYTHING;
        $left = $this->checkpoints->position($this->sinceKey);

        if ($left > 0) {
            $seen = $this->end();

            // At the same second too: the start of a journal stands for everything.
            if ($left <= $start) {
                $start = $left;
                $since = $this->since();
            }
        }

        $this->checkpoints->save($this->endKey, 2 * ($since instanceof DateTimeImmutable ? $seen : $last));
        $this->checkpoints->save($this->sinceKey, $start);

        return $since;
    }

    public function isPending(): bool
    {
        return $this->checkpoints->position($this->sinceKey) > 0;
    }

    public function since(): ?DateTimeImmutable
    {
        $start = $this->checkpoints->position($this->sinceKey);

        return self::EVERYTHING === $start ? null : new DateTimeImmutable('@'.$start);
    }

    public function end(): int
    {
        return intdiv($this->checkpoints->position($this->endKey), 2);
    }

    public function isReset(): bool
    {
        return 1 === $this->checkpoints->position($this->endKey) % 2;
    }

    public function reset(): void
    {
        $this->checkpoints->save($this->endKey, 2 * $this->end() + 1);
    }

    public function clear(): void
    {
        $this->checkpoints->save($this->sinceKey, 0);
    }
}
