<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Store;

use Override;
use Tilttek\CharacterRetirement\Contract\EndingStoreInterface;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Exception\EndingConflict;

/**
 * The endings in memory, for tests: they last as long as the object.
 */
final class InMemoryEndingStore implements EndingStoreInterface
{
    /** @var array<string, Ending> by identifier, in the order first kept */
    private array $endings = [];

    #[Override]
    public function ending(string $id): ?Ending
    {
        return $this->endings[$id] ?? null;
    }

    #[Override]
    public function endingsOf(string $sheet): array
    {
        return array_values(array_filter($this->endings, static fn (Ending $ending): bool => $ending->sheet === $sheet));
    }

    #[Override]
    public function openIn(string $campaign): array
    {
        return array_values(array_filter($this->endings, static fn (Ending $ending): bool => $ending->campaign === $campaign && $ending->isOpen()));
    }

    #[Override]
    public function countIn(string $campaign): int
    {
        return \count(array_filter($this->endings, static fn (Ending $ending): bool => $ending->campaign === $campaign));
    }

    #[Override]
    public function endingsOwnedBy(string $owner): array
    {
        return array_values(array_filter($this->endings, static fn (Ending $ending): bool => $ending->owner === $owner));
    }

    #[Override]
    public function save(Ending $ending): Ending
    {
        if ($ending->version !== ($this->endings[$ending->id]->version ?? 0)) {
            throw EndingConflict::ending($ending->id);
        }

        if (0 === $ending->version) {
            foreach ($this->endingsOf($ending->sheet) as $other) {
                if ($other->isOpen()) {
                    throw EndingConflict::sheet($ending->sheet);
                }
            }
        }

        return $this->endings[$ending->id] = $ending->withVersion($ending->version + 1);
    }

    #[Override]
    public function delete(Ending $ending): void
    {
        if ($ending->version !== ($this->endings[$ending->id]->version ?? null)) {
            throw EndingConflict::ending($ending->id);
        }

        unset($this->endings[$ending->id]);
    }
}
