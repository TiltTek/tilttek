<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Tilttek\Badges\Criterion\CriterionReader;
use Tilttek\Badges\Criterion\Leaf;
use Tilttek\Badges\Criterion\Measure;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Exception\UnknownBadgeSet;
use Tilttek\Sets\Exception\InvalidSet;
use Tilttek\Sets\Reward;
use Tilttek\Sets\SetDefinition;
use Tilttek\Sets\Tier as SetTier;

/**
 * The badges of an application, in the order it lists them: each code once, each rank of a series once, the paths of
 * their criteria at most 64 bytes long, and each set they name declared. The definition of a set holds its published
 * badges: an archived badge is no longer required, a draft not yet.
 */
final readonly class Catalog
{
    public const int MAX_PATH_LENGTH = 64;

    /**
     * @var array<string, Badge>
     */
    private array $badges;

    /**
     * @var array<string, array<string, Leaf>>
     */
    private array $leaves;

    /**
     * @var array<string, array<int, Badge>>
     */
    private array $series;

    /**
     * @var array<string, BadgeSet>
     */
    private array $sets;

    /**
     * @var array<string, SetDefinition>
     */
    private array $definitions;

    /**
     * @param list<Badge>    $badges
     * @param list<BadgeSet> $sets
     */
    public function __construct(array $badges = [], array $sets = [])
    {
        $declared = [];

        foreach ($sets as $set) {
            if (isset($declared[$set->code])) {
                throw InvalidBadge::because(\sprintf('The set "%s" is in the catalog twice.', $set->code));
            }

            $declared[$set->code] = $set;
        }

        $byCode = [];
        $leaves = [];
        $tiers = [];

        foreach ($badges as $badge) {
            if (isset($byCode[$badge->code])) {
                throw InvalidBadge::because(\sprintf('The badge "%s" is in the catalog twice.', $badge->code));
            }

            if ($badge->tier instanceof Tier) {
                $holder = $tiers[$badge->tier->series][$badge->tier->rank] ?? null;

                if ($holder instanceof Badge) {
                    throw InvalidBadge::because(\sprintf('The badges "%s" and "%s" hold the same rank %d of the series "%s".', $holder->code, $badge->code, $badge->tier->rank, $badge->tier->series));
                }

                $tiers[$badge->tier->series][$badge->tier->rank] = $badge;
            }

            if (null !== $badge->set && !isset($declared[$badge->set])) {
                throw InvalidBadge::because(\sprintf('The badge "%s" is in the set "%s", which the catalog does not declare.', $badge->code, $badge->set));
            }

            $leaves[$badge->code] = $badge->criterion->leaves(Badge::ROOT);

            foreach (array_keys($leaves[$badge->code]) as $path) {
                if (\strlen($path) > self::MAX_PATH_LENGTH) {
                    throw InvalidBadge::because(\sprintf('The criterion of the badge "%s" nests too deep: the path "%s" is longer than %d bytes.', $badge->code, $path, self::MAX_PATH_LENGTH));
                }
            }

            $byCode[$badge->code] = $badge;
        }

        $this->badges = $byCode;
        $this->leaves = $leaves;
        $this->series = $tiers;
        $this->sets = $declared;
        $this->definitions = $this->define($declared, $byCode);
    }

    /**
     * The catalog from plain values, as a configuration holds them: by code, a name, a description, an image, whether
     * the badge is repeatable, hidden, revocable, archived or a draft, its tier, its set, its limit, its price —
     * `amount`, `unlock` and `currency` —, whether it is requestable or nominable, the dates of its scan code —
     * `since`, `until` and `revision` —, and its criterion as `CriterionReader` reads it; the sets by code, with their
     * version, whether they are additional, and their tiers and rewards as `tilttek/sets` reads them.
     *
     * @param array<array-key, mixed> $badges
     * @param array<array-key, mixed> $sets
     */
    public static function fromArray(array $badges, string $timezone = 'UTC', array $sets = []): self
    {
        try {
            $zone = new DateTimeZone($timezone);
        } catch (Throwable) {
            throw InvalidBadge::because(\sprintf('"%s" is not a timezone.', $timezone));
        }

        $reader = new CriterionReader($zone);
        $list = [];

        foreach ($badges as $code => $values) {
            if (!\is_string($code) || !\is_array($values)) {
                throw InvalidBadge::because('The badges of a catalog are values by code.');
            }

            $criterion = $values['criterion'] ?? null;
            $tier = $values['tier'] ?? null;

            if (!\is_array($criterion)) {
                throw InvalidBadge::because(\sprintf('The badge "%s" has a criterion.', $code));
            }

            $list[] = new Badge(
                $code,
                self::text($values, 'name', $code) ?? $code,
                $reader->read($criterion),
                self::text($values, 'description', $code) ?? '',
                self::text($values, 'image', $code),
                true === ($values['repeatable'] ?? false),
                true === ($values['hidden'] ?? false),
                true === ($values['revocable'] ?? false),
                \is_array($tier) ? new Tier(self::text($tier, 'series', $code) ?? '', \is_int($tier['rank'] ?? null) ? $tier['rank'] : 0) : null,
                self::text($values, 'set', $code),
                true === ($values['archived'] ?? false),
                true === ($values['draft'] ?? false),
                self::limit($values, $code),
                self::price($values, $code),
                true === ($values['requestable'] ?? false),
                true === ($values['nominable'] ?? false),
                self::scan($values, $code, $zone),
            );
        }

        return new self($list, self::readSets($sets));
    }

    /**
     * @return list<Badge>
     */
    public function all(): array
    {
        return array_values($this->badges);
    }

    public function has(string $code): bool
    {
        return isset($this->badges[$code]);
    }

    /**
     * @throws UnknownBadge
     */
    public function get(string $code): Badge
    {
        return $this->badges[$code] ?? throw UnknownBadge::named($code);
    }

    /**
     * The leaves of a badge's criterion, by path.
     *
     * @return array<string, Leaf>
     */
    public function leaves(Badge $badge): array
    {
        return $this->leaves[$badge->code] ?? [];
    }

    /**
     * The badges of a series, by rank.
     *
     * @return list<Badge>
     */
    public function series(string $series): array
    {
        $badges = $this->series[$series] ?? [];
        ksort($badges);

        return array_values($badges);
    }

    /**
     * The badges of the catalog for everyone, neither drafts nor archived, in its order.
     *
     * @return list<Badge>
     */
    public function published(): array
    {
        return array_values(array_filter($this->badges, static fn (Badge $badge): bool => $badge->isPublished()));
    }

    /**
     * The sets of badges, in the order the catalog declares them.
     *
     * @return list<BadgeSet>
     */
    public function sets(): array
    {
        return array_values($this->sets);
    }

    /**
     * @throws UnknownBadgeSet
     */
    public function set(string $code): BadgeSet
    {
        return $this->sets[$code] ?? throw UnknownBadgeSet::named($code);
    }

    /**
     * Every badge of a set, archived and drafts with them, in the catalog's order.
     *
     * @return list<Badge>
     *
     * @throws UnknownBadgeSet
     */
    public function inSet(string $code): array
    {
        $set = $this->set($code)->code;

        return array_values(array_filter($this->badges, static fn (Badge $badge): bool => $set === $badge->set));
    }

    /**
     * The definition of a set for `tilttek/sets`: its published badges, at its version; null when it has none.
     *
     * @throws UnknownBadgeSet
     */
    public function definition(string $code): ?SetDefinition
    {
        return $this->definitions[$this->set($code)->code] ?? null;
    }

    /**
     * Every verb pattern a leaf reads, each once.
     *
     * @return list<string>
     */
    public function patterns(): array
    {
        $patterns = [];

        foreach ($this->leaves as $leaves) {
            foreach ($leaves as $leaf) {
                array_push($patterns, ...$leaf->patterns());
            }
        }

        return array_values(array_unique($patterns));
    }

    /**
     * Whether a leaf reads a measure the application provides.
     */
    public function measures(): bool
    {
        return array_any($this->leaves, static fn (array $leaves): bool => array_any($leaves, static fn (Leaf $leaf): bool => $leaf instanceof Measure));
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function text(array $values, string $key, string $code): ?string
    {
        $value = $values[$key] ?? null;

        if (null !== $value && !\is_string($value)) {
            throw InvalidBadge::because(\sprintf('The "%s" of the badge "%s" is a string.', $key, $code));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function limit(array $values, string $code): ?int
    {
        $limit = $values['limit'] ?? null;

        if (null !== $limit && !\is_int($limit)) {
            throw InvalidBadge::because(\sprintf('The limit of the badge "%s" is an integer.', $code));
        }

        return $limit;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function price(array $values, string $code): ?PointsPrice
    {
        $price = $values['price'] ?? null;

        if (null === $price) {
            return null;
        }

        $unlock = \is_array($price) ? $price['unlock'] ?? Unlock::Gesture->value : null;

        if (!\is_array($price) || !\is_int($price['amount'] ?? null) || !\is_string($unlock) || !Unlock::tryFrom($unlock) instanceof Unlock) {
            throw InvalidBadge::because(\sprintf('The price of the badge "%s" is an amount, and "gesture" or "automatic".', $code));
        }

        return new PointsPrice($price['amount'], Unlock::from($unlock), self::text($price, 'currency', $code));
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function scan(array $values, string $code, DateTimeZone $timezone): ?ScanWindow
    {
        $scan = $values['scan'] ?? null;

        if (null === $scan) {
            return null;
        }

        $revision = \is_array($scan) ? $scan['revision'] ?? 1 : null;

        if (!\is_array($scan) || !\is_int($revision)) {
            throw InvalidBadge::because(\sprintf('The scan code of the badge "%s" has the dates "since" and "until", and an integer revision.', $code));
        }

        return new ScanWindow(self::scanDate($scan, 'since', $code, $timezone), self::scanDate($scan, 'until', $code, $timezone), $revision);
    }

    /**
     * A full date only: "tomorrow", or an empty text, would move with the clock.
     *
     * @param array<array-key, mixed> $scan
     */
    private static function scanDate(array $scan, string $key, string $code, DateTimeZone $timezone): DateTimeImmutable
    {
        $value = $scan[$key] ?? null;

        try {
            if (\is_string($value) && 1 === preg_match('/^\d{4}-\d{2}-\d{2}(?!\d)/', $value)) {
                return new DateTimeImmutable($value, $timezone);
            }
        } catch (DateMalformedStringException) {
        }

        throw InvalidBadge::because(\sprintf('The "%s" of the scan code of the badge "%s" is a date in quotes, "2027-02-13" or "2027-02-13 09:00".', $key, $code));
    }

    /**
     * The definitions of the sets that hold at least one published badge.
     *
     * @param array<string, BadgeSet> $sets
     * @param array<string, Badge>    $badges
     *
     * @return array<string, SetDefinition>
     */
    private function define(array $sets, array $badges): array
    {
        $definitions = [];

        foreach ($sets as $code => $set) {
            $members = [];

            foreach ($badges as $badge) {
                if ($code === $badge->set && $badge->isPublished()) {
                    $members[] = $badge->code;
                }
            }

            if ([] === $members) {
                continue;
            }

            try {
                $definitions[$code] = new SetDefinition($code, $set->version, $members, $set->tiers, $set->rewards);
            } catch (InvalidSet $invalidSet) {
                throw InvalidBadge::because(\sprintf('The set "%s" does not hold together: %s', $code, $invalidSet->getMessage()), $invalidSet);
            }
        }

        return $definitions;
    }

    /**
     * @param array<array-key, mixed> $sets
     *
     * @return list<BadgeSet>
     */
    private static function readSets(array $sets): array
    {
        $list = [];

        foreach ($sets as $code => $values) {
            if (!\is_string($code) || !\is_array($values)) {
                throw InvalidBadge::because('The sets of a catalog are values by code.');
            }

            $version = $values['version'] ?? 1;
            $tiers = $values['tiers'] ?? [];
            $rewards = $values['rewards'] ?? [];

            if (!\is_int($version) || !\is_array($tiers) || !\is_array($rewards)) {
                throw InvalidBadge::because(\sprintf('The set "%s" has an integer version, and lists of tiers and rewards.', $code));
            }

            try {
                $list[] = new BadgeSet(
                    $code,
                    $version,
                    true === ($values['additional'] ?? false),
                    array_values(array_map(SetTier::fromArray(...), $tiers)),
                    array_values(array_map(Reward::fromArray(...), $rewards)),
                );
            } catch (InvalidSet $invalidSet) {
                throw InvalidBadge::because(\sprintf('The set "%s" does not hold together: %s', $code, $invalidSet->getMessage()), $invalidSet);
            }
        }

        return $list;
    }
}
