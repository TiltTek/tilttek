<?php

declare(strict_types=1);

namespace Tilttek\Journal\Contract;

use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * Says which page of the campaign's world each name leads to, for one reader: a wiki, a list of characters. A name
 * whose page the reader may not know is left out, as a name no page holds.
 */
interface PageDirectoryInterface
{
    /**
     * The page of each name the reader sees, by name as given; the other names left out.
     *
     * @param list<string> $names each once, as typed in the entry
     *
     * @return array<string, string> the identifier of the page, by name
     */
    public function resolve(string $journal, array $names, KnowledgeSnapshot $reader): array;
}
