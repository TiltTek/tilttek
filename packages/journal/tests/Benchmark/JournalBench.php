<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Benchmark;

use DateTimeImmutable;
use Override;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\Contract\PageDirectoryInterface;
use Tilttek\Journal\Contract\SessionEventSourceInterface;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Reader;
use Tilttek\Journal\SessionEvent;
use Tilttek\Journal\Store\InMemoryJournalStore;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

/**
 * What a long campaign's journal does: 1 000 published entries of 20 blocks, each block mentioning five pages, one block
 * in four behind a secret; read one entry and the timeline of one character as a player who knows half the secrets,
 * and assemble the draft of a session of 200 events.
 */
final readonly class JournalBench
{
    private Journal $journal;

    private Reader $player;

    public function __construct()
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $known = [];

        foreach (range(1, 100) as $index) {
            $knowledge->record('s'.$index, 'campaign', 'Secret '.$index);

            if (0 === $index % 2) {
                $known['s'.$index] = null;
            }
        }

        $pages = new class implements PageDirectoryInterface {
            #[Override]
            public function resolve(string $journal, array $names, KnowledgeSnapshot $reader): array
            {
                return array_combine($names, array_map(static fn (string $name): string => 'p'.crc32($name), $names));
            }
        };
        $events = new class implements SessionEventSourceInterface {
            #[Override]
            public function events(string $journal, string $session): array
            {
                $start = new DateTimeImmutable('2026-12-01T19:00:00+00:00');

                return array_map(
                    static fn (int $at): SessionEvent => new SessionEvent('roll-'.$at, 'Rolled 2d6 against [[Page '.$at.']]: '.($at % 11 + 2).'.', $start->modify(\sprintf('+%d seconds', (200 - $at) * 7)), BlockKind::Roll),
                    range(1, Journal::MAX_EVENTS),
                );
            }
        };

        $this->journal = new Journal(new InMemoryJournalStore(), $knowledge, $pages, $events);
        $at = new DateTimeImmutable('2026-12-01T20:00:00+00:00');

        foreach (range(1, 1_000) as $index) {
            $blocks = [];

            foreach (range(1, 20) as $block) {
                $mentions = implode(', ', array_map(static fn (int $offset): string => '[[Page '.(($index + $block * 7 + $offset * 13) % 2_000 + 1).']]', range(1, 5)));
                $blocks[] = new Block('b'.$block, 'This block tells of '.$mentions.' in passing.', secret: 0 === $block % 4 ? 's'.($block * $index % 100 + 1) : null);
            }

            $genre = 0 === $index % 2 ? Genre::Character : Genre::Session;
            $this->journal->draft('e'.$index, 'campaign', $genre, 'gm', 'Entry '.$index, 'mira');
            $this->journal->write('e'.$index, 1, $blocks);
            $this->journal->publish('e'.$index, 2, $at);
        }

        $this->player = new Reader('ana', new KnowledgeSnapshot('campaign', false, $known));
    }

    public function benchRead(): void
    {
        $this->journal->read('e500', $this->player);
    }

    public function benchCharacterTimeline(): void
    {
        $this->journal->timeline($this->player, Genre::Character, 'mira');
    }

    public function benchAssemble(): void
    {
        static $draft = 0;
        $this->journal->assemble('d'.++$draft, 's1', 'Session', $this->player);
    }
}
