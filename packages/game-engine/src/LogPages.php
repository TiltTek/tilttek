<?php

declare(strict_types=1);

namespace Tilttek\GameEngine;

use Closure;
use Generator;
use IteratorAggregate;
use Tilttek\GameEngine\Exception\ConcurrentMove;
use Tilttek\GameEngine\Exception\InvalidGame;

/**
 * The log of a table read a page at a time: its header, read once, and its moves in pages of `LogPage`, each read from
 * the store only when it is reached, so that going through a long log never holds it whole. A page throws
 * `ConcurrentMove` when the log is no longer the one of the header, so that the pages put end to end are one log.
 *
 * @implements IteratorAggregate<int, LogPage>
 */
final readonly class LogPages implements IteratorAggregate
{
    /**
     * @param Closure(int): LogPage $page the page that starts at a place of the log, from 1
     */
    public function __construct(
        public LogHeader $header,
        private Closure $page,
    ) {
    }

    /**
     * The pages in order, by the place of their first move; a log without a move has one page, without a move.
     *
     * @return Generator<int, LogPage>
     *
     * @throws ConcurrentMove when the log changed since its header was read
     * @throws InvalidGame
     */
    public function getIterator(): Generator
    {
        $from = 1;

        do {
            $page = ($this->page)($from);

            yield $from => $page;

            $from = $page->next();
        } while (null !== $from);
    }

    /**
     * The moves of every page in order, by their place in the log, which `Engine::advance()` replays as they come.
     *
     * @return Generator<int, LoggedMove>
     *
     * @throws ConcurrentMove when the log changed since its header was read
     * @throws InvalidGame
     */
    public function moves(): Generator
    {
        foreach ($this as $page) {
            foreach ($page->moves as $move) {
                yield $move->sequence => $move;
            }
        }
    }

    /**
     * The commitment to the seed, `GameLog::commitment()`.
     */
    public function commitment(): string
    {
        return $this->header->commitment();
    }

    /**
     * The number of moves of the log.
     */
    public function sequence(): int
    {
        return $this->header->sequence;
    }
}
