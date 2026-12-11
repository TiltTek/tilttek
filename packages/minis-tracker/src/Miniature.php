<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

use DateTimeImmutable;
use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Internal\Guard;

/**
 * Models a member bought together, a box or a blister, and where each of them stands. The collection is the owner's
 * own: it shows to others only once shared, and it names an army or a painting recipe only by its identifier, never
 * by a copy of a catalogue under licence.
 */
final readonly class Miniature
{
    public const int MAX_NAME_BYTES = 200;

    public const int MAX_SOURCE_BYTES = 200;

    public const int MAX_QUANTITY = 1_000;

    public const int MAX_RECIPES = 20;

    public Progress $progress;

    /**
     * @param int           $quantity the models bought together
     * @param Progress|null $progress where each model stands; null when they are all still on their sprue
     * @param string|null   $source   where they were bought, or who gave them
     * @param string|null   $army     the tilttek/wargame-army army they belong to
     * @param list<string>  $recipes  the tilttek/paint-recipes recipes they are painted with
     * @param bool          $shared   whether members other than the owner may see them and their photos
     * @param int           $revision how many times the store has saved it: 0 for a miniature not kept yet
     *
     * @throws InvalidMiniature when a value is out of its shape, or the models at each stage do not add up to the
     *                          quantity
     */
    public function __construct(
        public string $id,
        public string $owner,
        public string $name,
        public int $quantity,
        public DateTimeImmutable $acquiredOn,
        ?Progress $progress = null,
        public ?string $source = null,
        public ?string $army = null,
        public array $recipes = [],
        public bool $shared = false,
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a miniature');
        Guard::identifier($owner, 'an owner');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of a miniature');
        Guard::range($quantity, 1, self::MAX_QUANTITY, 'The models of a miniature');

        if (null !== $source) {
            Guard::text($source, self::MAX_SOURCE_BYTES, 'Where a miniature comes from');
        }

        if (null !== $army) {
            Guard::identifier($army, 'an army');
        }

        Guard::range(\count($recipes), 0, self::MAX_RECIPES, 'The recipes of a miniature');

        foreach ($recipes as $recipe) {
            Guard::identifier($recipe, 'a recipe');
        }

        if (array_unique($recipes) !== $recipes) {
            throw InvalidMiniature::because('The recipes of a miniature name each one once.');
        }

        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a miniature');

        $this->progress = $progress ?? new Progress([Stage::Unassembled->value => $quantity]);

        if ($this->progress->total !== $quantity) {
            throw InvalidMiniature::because(\sprintf('The models at each stage add up to %d, the models of the miniature are %d.', $this->progress->total, $quantity));
        }
    }

    /** The miniature kept once more, one revision on. */
    public function saved(): self
    {
        return $this->with(revision: $this->revision + 1);
    }

    public function withProgress(Progress $progress): self
    {
        return $this->with(progress: $progress);
    }

    /**
     * @param list<string> $recipes
     */
    public function linkedTo(?string $army, array $recipes): self
    {
        return new self($this->id, $this->owner, $this->name, $this->quantity, $this->acquiredOn, $this->progress, $this->source, $army, $recipes, $this->shared, $this->revision);
    }

    public function sharedAs(bool $shared): self
    {
        return $this->with(shared: $shared);
    }

    public function isSeenBy(string $member): bool
    {
        return $this->shared || $member === $this->owner;
    }

    private function with(?Progress $progress = null, ?bool $shared = null, ?int $revision = null): self
    {
        return new self($this->id, $this->owner, $this->name, $this->quantity, $this->acquiredOn, $progress ?? $this->progress, $this->source, $this->army, $this->recipes, $shared ?? $this->shared, $revision ?? $this->revision);
    }
}
