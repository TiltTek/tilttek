<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use JsonSerializable;
use Override;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;
use Tilttek\LegacyCampaign\Internal\Record;

/**
 * What opens a sealed envelope: "when the city falls", "when the vault is found and the king is scarred". A closed set
 * of shapes, so that a condition is data an export carries and a store keeps, never code.
 */
final readonly class Condition implements JsonSerializable
{
    /** Combinations nested at most: deeper, nobody at the table can read the rule any more. */
    public const int MAX_DEPTH = 3;

    public const int MAX_TERMS = 8;

    /**
     * @param list<self> $terms
     */
    private function __construct(
        public ConditionKind $kind,
        public ?string $element = null,
        public ?string $sticker = null,
        public array $terms = [],
        public ?int $week = null,
    ) {
    }

    /**
     * Met once the element has been unlocked, even if it was destroyed since.
     *
     * @throws InvalidLegacyCampaign when the identifier is out of its shape
     */
    public static function unlocked(string $element): self
    {
        return new self(ConditionKind::Unlocked, Guard::identifier($element, 'an element'));
    }

    /**
     * @throws InvalidLegacyCampaign when the identifier is out of its shape
     */
    public static function destroyed(string $element): self
    {
        return new self(ConditionKind::Destroyed, Guard::identifier($element, 'an element'));
    }

    /**
     * Met once the element carries a sticker of the slug.
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public static function marked(string $element, string $sticker): self
    {
        return new self(ConditionKind::Marked, Guard::identifier($element, 'an element'), Guard::slug($sticker, 'The slug of a sticker'));
    }

    /**
     * Met once the calendar of the campaign has reached the week, and ever after.
     *
     * @throws InvalidLegacyCampaign when the week is not from 1 to 1,000
     */
    public static function week(int $week): self
    {
        return new self(ConditionKind::Week, week: Guard::week($week));
    }

    /**
     * @throws InvalidLegacyCampaign when there are no terms or too many, a term is manual, or the nesting is too deep
     */
    public static function allOf(self ...$terms): self
    {
        return new self(ConditionKind::AllOf, terms: self::terms(array_values($terms)));
    }

    /**
     * @throws InvalidLegacyCampaign when there are no terms or too many, a term is manual, or the nesting is too deep
     */
    public static function anyOf(self ...$terms): self
    {
        return new self(ConditionKind::AnyOf, terms: self::terms(array_values($terms)));
    }

    /** Never met by itself: the game master opens the envelope when the story says so. */
    public static function manual(): self
    {
        return new self(ConditionKind::Manual);
    }

    /**
     * Reads back what `jsonSerialize()` wrote, once decoded into arrays, from a column of a store or an export.
     *
     * @param array<array-key, mixed> $condition
     *
     * @throws InvalidLegacyCampaign when the data is not a condition, or one out of its bounds
     */
    public static function fromArray(array $condition): self
    {
        return self::fromRecord(new Record($condition));
    }

    /**
     * @internal an export reads its conditions by it, so that a refusal names the path of the value
     *
     * @param int $level the level of the condition in its rule, from 1: the terms of one too deep are never read
     */
    public static function fromRecord(Record $record, int $level = 1): self
    {
        $kind = ConditionKind::tryFrom($record->string('kind')) ?? throw InvalidLegacyCampaign::because('The kind of a condition is not one the library knows.');

        if ($level > self::MAX_DEPTH && \in_array($kind, [ConditionKind::AllOf, ConditionKind::AnyOf], true)) {
            throw InvalidLegacyCampaign::because(\sprintf('Combined conditions nest %d deep at most.', self::MAX_DEPTH));
        }

        $terms = static fn (): array => array_map(static fn (Record $term): self => self::fromRecord($term, $level + 1), $record->records('terms', self::MAX_TERMS));

        return match ($kind) {
            ConditionKind::Unlocked => self::unlocked($record->string('element')),
            ConditionKind::Destroyed => self::destroyed($record->string('element')),
            ConditionKind::Marked => self::marked($record->string('element'), $record->string('sticker')),
            ConditionKind::Week => self::week($record->int('week')),
            ConditionKind::AllOf => self::allOf(...$terms()),
            ConditionKind::AnyOf => self::anyOf(...$terms()),
            ConditionKind::Manual => self::manual(),
        };
    }

    public function isManual(): bool
    {
        return ConditionKind::Manual === $this->kind;
    }

    public function isMetBy(CampaignState $state): bool
    {
        return match ($this->kind) {
            ConditionKind::Unlocked => $state->isRevealed((string) $this->element),
            ConditionKind::Destroyed => ElementStatus::Destroyed === $state->status((string) $this->element),
            ConditionKind::Marked => $state->hasSticker((string) $this->element, (string) $this->sticker),
            ConditionKind::Week => $state->week() >= $this->week,
            ConditionKind::AllOf => array_all($this->terms, static fn (self $term): bool => $term->isMetBy($state)),
            ConditionKind::AnyOf => array_any($this->terms, static fn (self $term): bool => $term->isMetBy($state)),
            ConditionKind::Manual => false,
        };
    }

    /**
     * The elements the condition reads, each once, in their order.
     *
     * @return list<string>
     */
    public function elements(): array
    {
        if (null !== $this->element) {
            return [$this->element];
        }

        return array_values(array_unique(array_merge([], ...array_map(static fn (self $term): array => $term->elements(), $this->terms))));
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return match ($this->kind) {
            ConditionKind::Unlocked, ConditionKind::Destroyed => ['kind' => $this->kind->value, 'element' => $this->element],
            ConditionKind::Marked => ['kind' => $this->kind->value, 'element' => $this->element, 'sticker' => $this->sticker],
            ConditionKind::Week => ['kind' => $this->kind->value, 'week' => $this->week],
            ConditionKind::AllOf, ConditionKind::AnyOf => ['kind' => $this->kind->value, 'terms' => array_map(static fn (self $term): array => $term->jsonSerialize(), $this->terms)],
            ConditionKind::Manual => ['kind' => $this->kind->value],
        };
    }

    /**
     * @param list<self> $terms
     *
     * @return list<self>
     */
    private static function terms(array $terms): array
    {
        if ([] === $terms || \count($terms) > self::MAX_TERMS) {
            throw InvalidLegacyCampaign::because(\sprintf('A combined condition has 1 to %d terms.', self::MAX_TERMS));
        }

        foreach ($terms as $term) {
            if ($term->isManual()) {
                throw InvalidLegacyCampaign::because('A manual condition stands alone, never inside another.');
            }

            if ($term->depth() >= self::MAX_DEPTH) {
                throw InvalidLegacyCampaign::because(\sprintf('Combined conditions nest %d deep at most.', self::MAX_DEPTH));
            }
        }

        return $terms;
    }

    private function depth(): int
    {
        return [] === $this->terms ? 0 : 1 + max(array_map(static fn (self $term): int => $term->depth(), $this->terms));
    }
}
