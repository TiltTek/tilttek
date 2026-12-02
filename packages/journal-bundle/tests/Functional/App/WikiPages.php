<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Functional\App;

use Override;
use Tilttek\Journal\Contract\PageDirectoryInterface;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * The pages of a wiki the application keeps: one, the mill, which every reader sees.
 */
final class WikiPages implements PageDirectoryInterface
{
    #[Override]
    public function resolve(string $journal, array $names, KnowledgeSnapshot $reader): array
    {
        return array_intersect_key(['The Mill' => 'mill'], array_flip($names));
    }
}
