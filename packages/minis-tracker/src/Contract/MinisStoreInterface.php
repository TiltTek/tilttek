<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Contract;

use Tilttek\MinisTracker\Exception\MinisConflict;
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\Photo;
use Tilttek\MinisTracker\StageChange;

/**
 * Keeps the miniatures, their photos and the history of their stages. The service checks every rule before it
 * writes; the store keeps what it is given, and saves a miniature only over the revision it was read at, so that two
 * writers never both move the same models.
 */
interface MinisStoreInterface
{
    /** The miniature, or null when none has the identifier. */
    public function miniature(string $id): ?Miniature;

    /**
     * The miniatures of the owner, in the order they were added.
     *
     * @return list<Miniature>
     */
    public function miniatures(string $owner): array;

    /**
     * @throws MinisConflict when the miniature does not follow the revision kept: another writer saved it first
     */
    public function saveMiniature(Miniature $miniature): void;

    /** Forgets the miniature, its photos and its history. */
    public function removeMiniature(string $id): void;

    /** The photo, or null when none has the identifier. */
    public function photo(string $id): ?Photo;

    /**
     * The photos of the miniature, in the order they were added.
     *
     * @return list<Photo>
     */
    public function photos(string $miniature): array;

    public function savePhoto(Photo $photo): void;

    public function removePhoto(string $id): void;

    /**
     * The changes of stage of the owner's miniatures, in the order they were made.
     *
     * @return list<StageChange>
     */
    public function changes(string $owner): array;

    public function saveChange(StageChange $change): void;
}
