<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit\Fixture;

use Override;
use Tilttek\Journal\Contract\PageDirectoryInterface;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

/**
 * A directory of pages by name, each page behind an optional secret; it keeps the calls it is asked.
 */
final class Directory implements PageDirectoryInterface
{
    /** @var list<array{string, list<string>}> */
    public array $calls = [];

    /**
     * @param array<string, array{string, string|null}> $pages the page and its secret, by name
     */
    public function __construct(private readonly array $pages)
    {
    }

    #[Override]
    public function resolve(string $journal, array $names, KnowledgeSnapshot $reader): array
    {
        $this->calls[] = [$journal, $names];
        $found = [];

        foreach ($names as $name) {
            [$page, $secret] = $this->pages[$name] ?? [null, null];

            if (null !== $page && (null === $secret || $reader->knows($secret))) {
                $found[$name] = $page;
            }
        }

        return $found;
    }
}
