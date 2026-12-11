<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

use DateTimeImmutable;
use Tilttek\MinisTracker\Contract\MinisStoreInterface;
use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Exception\MiniatureNotFound;
use Tilttek\MinisTracker\Exception\MinisConflict;
use Tilttek\MinisTracker\Exception\NotAllowed;
use Tilttek\MinisTracker\Exception\PhotoNotFound;

/**
 * The miniatures of each member, from the box to the shelf: what they bought, where each model stands, the photos of
 * the way, and how far the pile has come. Each collection is read on its own: nothing here ranks members against each
 * other.
 */
final readonly class MinisTracker
{
    public const int MAX_MINIATURES = 10_000;

    public const int MAX_PHOTOS = 50;

    public function __construct(
        private MinisStoreInterface $store,
    ) {
    }

    /**
     * @throws InvalidMiniature when the miniature is not new, or the owner already has 10 000
     * @throws MinisConflict    when a miniature already has the identifier
     */
    public function add(Miniature $miniature): Miniature
    {
        if (0 !== $miniature->revision) {
            throw InvalidMiniature::because('A miniature is added new, never saved before.');
        }

        if ($this->store->miniature($miniature->id) instanceof Miniature) {
            throw MinisConflict::because(\sprintf('A miniature "%s" already exists.', $miniature->id));
        }

        if (\count($this->store->miniatures($miniature->owner)) >= self::MAX_MINIATURES) {
            throw InvalidMiniature::because(\sprintf('A collection holds %d miniatures at most.', self::MAX_MINIATURES));
        }

        return $this->save($miniature);
    }

    /**
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     */
    public function miniature(string $id, string $viewer): Miniature
    {
        $miniature = $this->store->miniature($id);

        if (!$miniature instanceof Miniature || !$miniature->isSeenBy($viewer)) {
            throw MiniatureNotFound::withId($id);
        }

        return $miniature;
    }

    /**
     * The owner's miniatures the member may see: all of them for the owner, the shared ones for anyone else.
     *
     * @return list<Miniature>
     */
    public function collection(string $owner, string $viewer): array
    {
        return array_values(array_filter($this->store->miniatures($owner), static fn (Miniature $miniature): bool => $miniature->isSeenBy($viewer)));
    }

    /** Where the models of the collection the member may see stand. */
    public function progress(string $owner, string $viewer): Progress
    {
        $progress = new Progress();

        foreach ($this->collection($owner, $viewer) as $miniature) {
            $progress = $progress->plus($miniature->progress);
        }

        return $progress;
    }

    /**
     * Moves models of the miniature from one stage to another, forward or back, and keeps the change in its history.
     *
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not its owner
     * @throws InvalidMiniature  when no model moves, or they stay at their stage
     * @throws MinisConflict     when fewer models stand at the stage they leave
     */
    public function move(string $id, Stage $from, Stage $to, int $models, DateTimeImmutable $on, string $by): Miniature
    {
        $miniature = $this->owned($id, $by);
        $change = new StageChange($miniature->id, $miniature->owner, $from, $to, $models, $on);
        $moved = $this->save($miniature->withProgress($miniature->progress->moved($from, $to, $models)));
        $this->store->saveChange($change);

        return $moved;
    }

    /**
     * Links the miniature to its army and its painting recipes, by their identifiers; null and an empty list unlink.
     *
     * @param list<string> $recipes
     *
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not its owner
     * @throws InvalidMiniature  when an identifier is out of its shape, or the recipes are more than 20 or repeat one
     */
    public function link(string $id, ?string $army, array $recipes, string $by): Miniature
    {
        return $this->save($this->owned($id, $by)->linkedTo($army, $recipes));
    }

    /**
     * Shows the miniature and its photos to the other members, or hides them again.
     *
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not its owner
     */
    public function share(string $id, bool $shared, string $by): Miniature
    {
        return $this->save($this->owned($id, $by)->sharedAs($shared));
    }

    /**
     * Forgets the miniature, its photos and its history: sold, given away, or never to be counted again.
     *
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not its owner
     */
    public function remove(string $id, string $by): void
    {
        $this->store->removeMiniature($this->owned($id, $by)->id);
    }

    /**
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not the owner of the miniature
     * @throws MinisConflict     when a photo already has the identifier
     * @throws InvalidMiniature  when the miniature already has its 50 photos
     */
    public function addPhoto(Photo $photo, string $by): Photo
    {
        $miniature = $this->owned($photo->miniature, $by);

        if ($this->store->photo($photo->id) instanceof Photo) {
            throw MinisConflict::because(\sprintf('A photo "%s" already exists.', $photo->id));
        }

        if (\count($this->store->photos($miniature->id)) >= self::MAX_PHOTOS) {
            throw InvalidMiniature::because(\sprintf('A miniature has %d photos at most.', self::MAX_PHOTOS));
        }

        $this->store->savePhoto($photo);

        return $photo;
    }

    /**
     * @return list<Photo>
     *
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     */
    public function photos(string $miniature, string $viewer): array
    {
        return $this->store->photos($this->miniature($miniature, $viewer)->id);
    }

    /**
     * @throws PhotoNotFound when no photo has the identifier, or the member may not see its miniature
     * @throws NotAllowed    when the member is not the owner of its miniature
     */
    public function removePhoto(string $id, string $by): void
    {
        $photo = $this->store->photo($id);

        try {
            $this->owned($photo->miniature ?? '', $by);
        } catch (MiniatureNotFound) {
            throw PhotoNotFound::withId($id);
        }

        $this->store->removePhoto($id);
    }

    /**
     * The changes of stage the owner made from $since until just before $until.
     *
     * @return list<StageChange>
     *
     * @throws NotAllowed when the member is not the owner: the history stays theirs, even of a shared miniature
     */
    public function history(string $owner, DateTimeImmutable $since, DateTimeImmutable $until, string $by): array
    {
        if ($by !== $owner) {
            throw NotAllowed::because('The history of a collection is read by its owner only.');
        }

        return array_values(array_filter($this->store->changes($owner), static fn (StageChange $change): bool => $change->on >= $since && $change->on < $until));
    }

    /**
     * How many models the owner brought to the stage or past it from $since until just before $until, less the ones
     * taken back below it: the models painted this month, for Stage::Painted.
     *
     * @throws NotAllowed when the member is not the owner
     */
    public function reached(string $owner, Stage $stage, DateTimeImmutable $since, DateTimeImmutable $until, string $by): int
    {
        $models = 0;

        foreach ($this->history($owner, $since, $until, $by) as $change) {
            $models += $change->reaching($stage);
        }

        return $models;
    }

    /**
     * @throws MiniatureNotFound when no miniature has the identifier, or the member may not see it
     * @throws NotAllowed        when the member is not its owner
     */
    private function owned(string $id, string $by): Miniature
    {
        $miniature = $this->miniature($id, $by);

        if ($miniature->owner !== $by) {
            throw NotAllowed::because('Only the owner changes a miniature.');
        }

        return $miniature;
    }

    private function save(Miniature $miniature): Miniature
    {
        $saved = $miniature->saved();
        $this->store->saveMiniature($saved);

        return $saved;
    }
}
