<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Store;

use Override;
use Tilttek\MinisTracker\Contract\MinisStoreInterface;
use Tilttek\MinisTracker\Exception\MinisConflict;
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\Photo;
use Tilttek\MinisTracker\StageChange;

/**
 * The collections in memory, for tests: they last as long as the object.
 */
final class InMemoryMinisStore implements MinisStoreInterface
{
    /** @var array<string, Miniature> by identifier, in the order first kept */
    private array $miniatures = [];

    /** @var array<string, Photo> by identifier, in the order first kept */
    private array $photos = [];

    /** @var array<int, StageChange> in the order kept */
    private array $changes = [];

    #[Override]
    public function miniature(string $id): ?Miniature
    {
        return $this->miniatures[$id] ?? null;
    }

    #[Override]
    public function miniatures(string $owner): array
    {
        return array_values(array_filter($this->miniatures, static fn (Miniature $miniature): bool => $miniature->owner === $owner));
    }

    #[Override]
    public function saveMiniature(Miniature $miniature): void
    {
        if ($miniature->revision !== ($this->miniature($miniature->id)->revision ?? 0) + 1) {
            throw MinisConflict::because(\sprintf('The miniature "%s" has changed since it was read: reload it and try again.', $miniature->id));
        }

        $this->miniatures[$miniature->id] = $miniature;
    }

    #[Override]
    public function removeMiniature(string $id): void
    {
        unset($this->miniatures[$id]);
        $this->photos = array_filter($this->photos, static fn (Photo $photo): bool => $photo->miniature !== $id);
        $this->changes = array_filter($this->changes, static fn (StageChange $change): bool => $change->miniature !== $id);
    }

    #[Override]
    public function photo(string $id): ?Photo
    {
        return $this->photos[$id] ?? null;
    }

    #[Override]
    public function photos(string $miniature): array
    {
        return array_values(array_filter($this->photos, static fn (Photo $photo): bool => $photo->miniature === $miniature));
    }

    #[Override]
    public function savePhoto(Photo $photo): void
    {
        $this->photos[$photo->id] = $photo;
    }

    #[Override]
    public function removePhoto(string $id): void
    {
        unset($this->photos[$id]);
    }

    #[Override]
    public function changes(string $owner): array
    {
        return array_values(array_filter($this->changes, static fn (StageChange $change): bool => $change->owner === $owner));
    }

    #[Override]
    public function saveChange(StageChange $change): void
    {
        $this->changes[] = $change;
    }
}
