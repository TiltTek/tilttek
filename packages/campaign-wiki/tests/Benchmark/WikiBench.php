<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Benchmark;

use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\Store\InMemoryWikiStore;
use Tilttek\CampaignWiki\Wiki;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

/**
 * What a page of a large wiki does: 2 000 pages, each of 20 blocks mentioning five other pages, one block in four
 * hidden behind a secret; read one page as a player who knows half the secrets, list the pages that mention it, and
 * cut a block of 20 000 characters into its mentions.
 */
final readonly class WikiBench
{
    private Wiki $wiki;

    private KnowledgeSnapshot $player;

    private string $longText;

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

        $this->wiki = new Wiki(new InMemoryWikiStore(), $knowledge);

        foreach (range(1, 2_000) as $index) {
            $this->wiki->create('p'.$index, 'campaign', 'Page '.$index, PageKind::Place);
        }

        foreach (range(1, 2_000) as $index) {
            $blocks = [];

            foreach (range(1, 20) as $block) {
                $mentions = implode(', ', array_map(static fn (int $offset): string => '[[Page '.(($index + $block * 7 + $offset * 13) % 2_000 + 1).']]', range(1, 5)));
                $blocks[] = new Block('b'.$block, 'This block names '.$mentions.' in passing.', 0 === $block % 4 ? 's'.($block * $index % 100 + 1) : null);
            }

            $this->wiki->write('p'.$index, 1, $blocks);
        }

        $this->player = new KnowledgeSnapshot('campaign', false, $known);
        $this->longText = str_repeat('Some words of lore about the old kingdom, its many rulers, its wars and its harvests, then [[Page 12|a page]] again. ', 200);
    }

    public function benchRead(): void
    {
        $this->wiki->read('p1000', $this->player);
    }

    public function benchMentionedIn(): void
    {
        $this->wiki->mentionedIn('p1000', $this->player);
    }

    public function benchSplitALongBlock(): void
    {
        new Block('long', mb_substr($this->longText, 0, 20_000));
    }
}
