<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use DateTimeImmutable;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Tilttek\Crafting\Crafter;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;

/**
 * One craft of a character under its key, immutable and versioned: the ingredients taken at the start, the items it
 * gives once ready, when it started, when it is ready and when it ended. A craft that takes no time is ready, and
 * finished, the moment it starts.
 */
final readonly class Job
{
    /** The shape of the dates of the stored form: RFC 3339 with microseconds, read back to the same text. */
    public const string DATE_FORMAT = 'Y-m-d\TH:i:s.uP';

    private const array KEYS = ['key', 'holder', 'recipe', 'times', 'state', 'consumed', 'used', 'returned', 'produced', 'started_at', 'ready_at', 'ended_at', 'evolved', 'version'];

    /**
     * @param list<ItemQuantity> $consumed the items taken at the start
     * @param list<ItemQuantity> $used     the tools held at the start, never taken
     * @param list<ItemQuantity> $returned the items given back once ready — an empty flask
     * @param list<ItemQuantity> $produced the items made once ready
     *
     * @throws InvalidLarpCrafting
     */
    public function __construct(
        public string $key,
        public ResourceReference $holder,
        public string $recipe,
        public int $times,
        public JobState $state,
        public array $consumed,
        public array $used,
        public array $returned,
        public array $produced,
        public DateTimeImmutable $startedAt,
        public DateTimeImmutable $readyAt,
        public ?DateTimeImmutable $endedAt = null,
        public ?string $evolved = null,
        public int $version = 1,
    ) {
        Text::key($key);
        Text::code($recipe, 'a recipe');

        if ($times < 1 || $times > Crafter::MAX_TIMES) {
            throw InvalidLarpCrafting::because(\sprintf('A craft repeats its recipe 1 to %d times; "%s" repeats it %d times.', Crafter::MAX_TIMES, $key, $times));
        }

        if ($readyAt < $startedAt || ($endedAt instanceof DateTimeImmutable && $endedAt < $startedAt)) {
            throw InvalidLarpCrafting::because(\sprintf('The craft "%s" is ready and ends after it starts.', $key));
        }

        if ((JobState::Running === $state) !== (!$endedAt instanceof DateTimeImmutable)) {
            throw InvalidLarpCrafting::because(\sprintf('The craft "%s" has an end once finished or interrupted, and only then.', $key));
        }

        if (null !== $evolved) {
            Text::code($evolved, 'an item');
        }

        if ($version < 1) {
            throw InvalidLarpCrafting::because(\sprintf('The version of the craft "%s" is 1 or more; it is %d.', $key, $version));
        }
    }

    /**
     * Whether the craft gave its items the moment it started, taking no game time.
     */
    public function isInstant(): bool
    {
        return $this->readyAt <= $this->startedAt;
    }

    public function isRunning(): bool
    {
        return JobState::Running === $this->state;
    }

    /**
     * Whether the craft is under way and its game time has passed: its items may be collected.
     */
    public function isReady(DateTimeImmutable $now): bool
    {
        return $this->isRunning() && $now >= $this->readyAt;
    }

    /**
     * The craft finished at this moment, one version later.
     *
     * @throws LarpCraftRefused when it is not under way, or not ready yet
     */
    public function finish(DateTimeImmutable $now): self
    {
        if (!$this->isReady($now)) {
            throw LarpCraftRefused::because($this->isRunning() ? \sprintf('The craft "%s" is ready at %s.', $this->key, $this->readyAt->format(DateTimeImmutable::ATOM)) : \sprintf('The craft "%s" is %s already.', $this->key, $this->state->value));
        }

        return $this->ended(JobState::Finished, $now);
    }

    /**
     * The craft interrupted at this moment, one version later: its ingredients are lost.
     *
     * @throws LarpCraftRefused when it is not under way
     */
    public function interrupt(DateTimeImmutable $now): self
    {
        if (!$this->isRunning()) {
            throw LarpCraftRefused::because(\sprintf('The craft "%s" is %s already.', $this->key, $this->state->value));
        }

        return $this->ended(JobState::Interrupted, $now);
    }

    /**
     * Whether the craft is the one asked of this holder, recipe and repetitions.
     */
    public function isFor(ResourceReference $holder, string $recipe, int $times): bool
    {
        return $this->holder->equals($holder) && $this->recipe === $recipe && $this->times === $times;
    }

    /**
     * The stored form, every value spelled out, read back by `fromArray()`.
     *
     * @return array{key: string, holder: string, recipe: string, times: int, state: string, consumed: list<array{item: string, quantity: int}>, used: list<array{item: string, quantity: int}>, returned: list<array{item: string, quantity: int}>, produced: list<array{item: string, quantity: int}>, started_at: string, ready_at: string, ended_at: ?string, evolved: ?string, version: int}
     */
    public function toArray(): array
    {
        $list = static fn (array $items): array => array_map(static fn (ItemQuantity $item): array => $item->toArray(), $items);

        return [
            'key' => $this->key,
            'holder' => $this->holder->toString(),
            'recipe' => $this->recipe,
            'times' => $this->times,
            'state' => $this->state->value,
            'consumed' => $list($this->consumed),
            'used' => $list($this->used),
            'returned' => $list($this->returned),
            'produced' => $list($this->produced),
            'started_at' => $this->startedAt->format(self::DATE_FORMAT),
            'ready_at' => $this->readyAt->format(self::DATE_FORMAT),
            'ended_at' => $this->endedAt?->format(self::DATE_FORMAT),
            'evolved' => $this->evolved,
            'version' => $this->version,
        ];
    }

    /**
     * Reads the stored form `toArray()` wrote, every key and type checked.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidLarpCrafting
     */
    public static function fromArray(array $stored): self
    {
        $keys = array_keys($stored);
        sort($keys);
        $expected = self::KEYS;
        sort($expected);

        if ($keys !== $expected) {
            throw InvalidLarpCrafting::because(\sprintf('A stored craft has exactly the keys %s.', implode(', ', self::KEYS)));
        }

        ['key' => $key, 'holder' => $holder, 'recipe' => $recipe, 'times' => $times, 'state' => $state, 'evolved' => $evolved, 'version' => $version] = $stored;
        $state = \is_string($state) ? JobState::tryFrom($state) : null;

        if (!\is_string($key) || !\is_string($holder) || !\is_string($recipe) || !\is_int($times) || null === $state || (null !== $evolved && !\is_string($evolved)) || !\is_int($version)) {
            throw InvalidLarpCrafting::because('A stored craft names its key, holder and recipe in texts, its repetitions and version in integers, and its state "running", "finished" or "interrupted".');
        }

        try {
            $reference = ResourceReference::fromString($holder);
        } catch (InvalidResource $invalidResource) {
            throw InvalidLarpCrafting::because($invalidResource->getMessage(), $invalidResource);
        }

        return new self(
            $key,
            $reference,
            $recipe,
            $times,
            $state,
            self::items($stored['consumed']),
            self::items($stored['used']),
            self::items($stored['returned']),
            self::items($stored['produced']),
            self::date($stored['started_at']),
            self::date($stored['ready_at']),
            null === $stored['ended_at'] ? null : self::date($stored['ended_at']),
            $evolved,
            $version,
        );
    }

    private function ended(JobState $state, DateTimeImmutable $now): self
    {
        return new self($this->key, $this->holder, $this->recipe, $this->times, $state, $this->consumed, $this->used, $this->returned, $this->produced, $this->startedAt, $this->readyAt, max($now, $this->startedAt), $this->evolved, $this->version + 1);
    }

    /**
     * @return list<ItemQuantity>
     *
     * @throws InvalidLarpCrafting
     */
    private static function items(mixed $items): array
    {
        if (!\is_array($items) || !array_is_list($items)) {
            throw InvalidLarpCrafting::because('The items of a stored craft are lists of items and quantities.');
        }

        $list = [];

        foreach ($items as $item) {
            if (!\is_array($item) || ['item', 'quantity'] !== array_keys($item) || !\is_string($item['item']) || !\is_int($item['quantity'])) {
                throw InvalidLarpCrafting::because('The items of a stored craft are lists of items and quantities.');
            }

            try {
                $list[] = new ItemQuantity($item['item'], $item['quantity']);
            } catch (InvalidRecipe $invalid) {
                throw InvalidLarpCrafting::because($invalid->getMessage(), $invalid);
            }
        }

        return $list;
    }

    /**
     * @throws InvalidLarpCrafting
     */
    private static function date(mixed $date): DateTimeImmutable
    {
        $read = \is_string($date) ? DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $date) : false;

        if (false === $read || $read->format(self::DATE_FORMAT) !== $date) {
            throw InvalidLarpCrafting::because(\sprintf('The dates of a stored craft are RFC 3339 with microseconds, as %s.', '2027-07-14T16:30:00.000000+02:00'));
        }

        return $read;
    }
}
