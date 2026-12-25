<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use DateTimeImmutable;
use DateTimeZone;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Verb;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Collections;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Odds;
use Tilttek\Collections\Source;

/**
 * The loot of the activity: an activity of a verb a rule names drops an item at the chance the rule publishes, drawn
 * by rarity, at most a number of times per member and day. The draw of an activity depends on its key and the site's
 * salt only — `Xoshiro256**` seeded with the HMAC-SHA256 of the key under the salt, a number from 1 to 10 000 that
 * drops when at most the chance, then the item —, so that it is the same when the activity is replayed and, once the
 * salt whose commitment the site published is revealed, anyone can check it. Only drops are kept: an activity that
 * drops nothing draws the same nothing again.
 */
final readonly class ActivityLoot
{
    public const int MIN_SALT = 16;

    public const int MAX_RULES = 100;

    public const int MAX_DAILY_CAP = 100;

    /**
     * @param list<LootRule> $rules the first rule whose verbs match an activity is its own
     *
     * @throws InvalidCollection when there is no rule or more than 100, the cap is not 1 to 100, or the salt is shorter
     *                           than 16 bytes
     */
    public function __construct(
        private Collections $collections,
        private LootStore $drops,
        private array $rules,
        public int $dailyCap,
        private string $salt,
        public DateTimeZone $timezone = new DateTimeZone('UTC'),
    ) {
        if ([] === $rules || \count($rules) > self::MAX_RULES) {
            throw InvalidCollection::because(\sprintf('The loot of the activity has 1 to %d rules.', self::MAX_RULES));
        }

        if ($dailyCap < 1 || $dailyCap > self::MAX_DAILY_CAP) {
            throw InvalidCollection::because(\sprintf('The loot of the activity drops 1 to %d items per member and day; %d is not.', self::MAX_DAILY_CAP, $dailyCap));
        }

        if (\strlen($salt) < self::MIN_SALT) {
            throw InvalidCollection::because(\sprintf('The salt of the loot is a secret of at least %d bytes.', self::MIN_SALT));
        }
    }

    /**
     * @return list<LootRule>
     */
    public function rules(): array
    {
        return $this->rules;
    }

    public function ruleFor(Verb $verb): ?LootRule
    {
        return array_find($this->rules, static fn (LootRule $rule): bool => $rule->matches($verb));
    }

    /**
     * The odds of the item a rule drops, once it drops.
     */
    public function odds(LootRule $rule): Odds
    {
        return $this->collections->catalog->catalog()->odds($rule->sets, $rule->weights);
    }

    /**
     * The commitment of the salt: its SHA-256 in hexadecimal, which the site publishes before the salt is used and
     * reveals the salt after, so that the members can check no draw was chosen.
     */
    public function commitment(): string
    {
        return hash('sha256', $this->salt);
    }

    /**
     * The seed of an activity's draw in hexadecimal: the HMAC-SHA256 of its key under the salt.
     */
    public function seed(string $activity): string
    {
        return hash_hmac('sha256', $activity, $this->salt);
    }

    /**
     * Rolls the loot of an activity: gives the member the item it drops, under a key derived from the activity's, unless
     * no rule names its verb, the draw drops nothing, or the member reached the cap of the day the activity falls on.
     * The same activity rolled again returns the drop it made. On a rebuild, an activity whose copy was traded keeps the
     * item it gave, even when the catalog or the rules would now draw another, or nothing.
     */
    public function roll(Activity $activity): ?LootDrop
    {
        $rule = $this->ruleFor($activity->verb);

        if (!$rule instanceof LootRule) {
            return null;
        }

        $key = $activity->key->value;
        $dropped = $this->drops->find($key);

        if ($dropped instanceof LootDrop) {
            return $dropped;
        }

        $seed = $this->seed($key);
        $copyKey = $this->copyKey($key);
        $given = $this->collections->copies->given($copyKey);
        $item = $given instanceof Copy ? $given->item : $this->draw($rule, $seed);
        $day = $activity->occurredAt->setTimezone($this->timezone)->format('Y-m-d');

        if (null === $item || $this->drops->countOn($activity->member, $day) >= $this->dailyCap) {
            return null;
        }

        $copy = $given->id ?? Copy::newId();
        $drop = new LootDrop($key, $activity->member, $day, $activity->verb->value, $item, $seed, $copy, $activity->occurredAt);

        if (!$this->drops->add($drop)) {
            return $this->drops->find($key);
        }

        if (!$given instanceof Copy) {
            $this->collections->grant($activity->member, $item, Source::Loot, $copyKey, $activity->occurredAt, id: $copy);
        }

        return $drop;
    }

    /**
     * Takes back the item an activity dropped — the activity cancelled — if the member still has it and never traded
     * it; returns whether it did. The drop still counts against the cap of its day.
     */
    public function takeBack(Activity $activity): bool
    {
        return $this->collections->takeBack($activity->member, $this->copyKey($activity->key->value));
    }

    /**
     * Forgets the drops from a moment on — all of them when null —, and the copies they gave that never changed hands,
     * before the activity is replayed; returns how many drops.
     */
    public function forget(?DateTimeImmutable $since): int
    {
        $this->collections->copies->forget(Source::Loot, $since);

        return $this->drops->forget($since);
    }

    /**
     * Whether a drop is the draw its activity gives under a salt — the site's, or the one it revealed —: its seed is
     * the salt's, and the rule of its verb, as it is now, drops its item from that seed.
     */
    public function verify(LootDrop $drop, ?string $salt = null): bool
    {
        $rule = $this->ruleFor(Verb::fromString($drop->verb));

        return $rule instanceof LootRule
            && hash_equals(hash_hmac('sha256', $drop->activity, $salt ?? $this->salt), $drop->seed)
            && $this->draw($rule, $drop->seed) === $drop->item;
    }

    /**
     * The item a rule drops from a seed, or null when it drops nothing.
     */
    private function draw(LootRule $rule, string $seed): ?string
    {
        $randomizer = new Randomizer(new Xoshiro256StarStar(sodium_hex2bin($seed)));

        if ($randomizer->getInt(1, LootRule::CHANCE_SCALE) > $rule->chance) {
            return null;
        }

        return $this->odds($rule)->draw($randomizer)->code;
    }

    private function copyKey(string $activity): CollectionKey
    {
        return CollectionKey::internal('loot/'.hash('sha256', $activity));
    }
}
