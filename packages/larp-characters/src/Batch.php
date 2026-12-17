<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Contract\Appendix;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;

/**
 * The sheets of a game printed together before the event: one copy — the players' or the team's —, in an order, perhaps
 * grouped in envelopes by a choice such as the faction, each sheet followed by what the appendices add to it, such as
 * the plots of tilttek/larp-plots. The incomplete sheets are held back unless the batch says otherwise, and the empty
 * fields left out unless it asks for blank lines. It is immutable: each `sortedBy()`, `groupedBy()`, `collatedIn()` or
 * `with…()` gives a new batch.
 */
final readonly class Batch
{
    public const int MAX_CHARACTERS = 5_000;

    public const int MAX_APPENDICES = 20;

    public const int MAX_INSERTS = 200;

    /**
     * @param array<Character> $characters the characters in the order given
     * @param list<Appendix>   $appendices
     */
    private function __construct(
        public SheetTemplate $template,
        public Copy $copy,
        private array $characters,
        private Order $order = Order::Given,
        private ?Field $orderField = null,
        private ?Field $groupField = null,
        private bool $blanks = false,
        private bool $incomplete = false,
        private Collation $collation = new Collation('und'),
        private array $appendices = [],
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when there are too many characters, one is of another template, or an identifier
     *                               comes twice
     */
    public static function of(SheetTemplate $template, Copy $copy, Character ...$characters): self
    {
        if (\count($characters) > self::MAX_CHARACTERS) {
            throw InvalidLarpCharacters::because(\sprintf('A batch prints %d sheets at most.', self::MAX_CHARACTERS));
        }

        $seen = [];

        foreach ($characters as $character) {
            if (!$character->template->isSameAs($template)) {
                throw InvalidLarpCharacters::because(\sprintf('Character "%s" is written against "%s" version %d, not version %d of "%s": rebase it first.', $character->id, $character->template->game, $character->template->version, $template->version, $template->game));
            }

            if (isset($seen[$character->id])) {
                throw InvalidLarpCharacters::because(\sprintf('The batch holds the character "%s" twice.', $character->id));
            }

            $seen[$character->id] = $character->id;
        }

        return new self($template, $copy, $characters);
    }

    /**
     * @param string|null $field the key of a text, number or choice field, with `Order::Field` only
     *
     * @throws UnknownField          when the template declares no such field
     * @throws InvalidLarpCharacters when a field is given with another order, missing with `Order::Field`, or of a type
     *                               that has no order
     */
    public function sortedBy(Order $order, ?string $field = null): self
    {
        if ((Order::Field === $order) !== (null !== $field)) {
            throw InvalidLarpCharacters::because('A batch is sorted by a field with Order::Field, and only then.');
        }

        $orderField = null === $field ? null : $this->template->field($field);

        if ($orderField instanceof Field && !\in_array($orderField->type, [FieldType::Text, FieldType::LongText, FieldType::Number, FieldType::Choice], true)) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" has no order: sort by a text, a number or a choice.', $orderField->key));
        }

        return clone ($this, ['order' => $order, 'orderField' => $orderField]);
    }

    /**
     * Envelopes by the options of a choice field, in the order of its options, the characters without value last; null
     * for one envelope.
     *
     * @throws UnknownField          when the template declares no such field
     * @throws InvalidLarpCharacters when the field is not a choice
     */
    public function groupedBy(?string $field): self
    {
        $groupField = null === $field ? null : $this->template->field($field);

        if ($groupField instanceof Field && FieldType::Choice !== $groupField->type) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" is not a choice: group by a choice.', $groupField->key));
        }

        return clone ($this, ['groupField' => $groupField]);
    }

    /**
     * Whether the sheets go in envelopes by a choice field.
     */
    public function isGrouped(): bool
    {
        return $this->groupField instanceof Field;
    }

    /**
     * The fields without value printed as blank lines, to fill by hand.
     */
    public function withBlanks(bool $blanks = true): self
    {
        return clone ($this, ['blanks' => $blanks]);
    }

    /**
     * The incomplete sheets printed too, rather than held back.
     */
    public function withIncomplete(bool $incomplete = true): self
    {
        return clone ($this, ['incomplete' => $incomplete]);
    }

    /**
     * The names and texts sorted in the collation of a locale of the game, such as "fr-CA", case ignored and accents
     * kept; "und", the root collation, by default.
     *
     * @throws InvalidLarpCharacters when the locale is not a well-formed BCP 47 tag
     */
    public function collatedIn(string $locale): self
    {
        return clone ($this, ['collation' => new Collation($locale)]);
    }

    /**
     * What the appendices add after each sheet, in the order given: the plots of tilttek/larp-plots, a prologue, the
     * relations of the character. On the players' copy, the team's notes of an insert are never printed.
     *
     * @throws InvalidLarpCharacters when there are more than `MAX_APPENDICES` appendices
     */
    public function withAppendices(Appendix ...$appendices): self
    {
        if (\count($appendices) > self::MAX_APPENDICES) {
            throw InvalidLarpCharacters::because(\sprintf('A batch takes %d appendices at most.', self::MAX_APPENDICES));
        }

        return clone ($this, ['appendices' => array_values($appendices)]);
    }

    /**
     * The characters held back for a required field without value, in the order given.
     *
     * @return list<Character>
     */
    public function held(): array
    {
        return $this->incomplete ? [] : array_values(array_filter($this->characters, static fn (Character $character): bool => !$character->isComplete()));
    }

    /**
     * The envelopes, in the order of the options, each with its sheets in the order of the batch; a single envelope of
     * option null when the batch is not grouped. An envelope with no sheet is left out.
     *
     * @return list<Group>
     */
    public function groups(): array
    {
        $printed = $this->printed();

        if (!$this->groupField instanceof Field) {
            return [] === $printed ? [] : [new Group(null, array_map($this->sheet(...), $printed))];
        }

        $key = $this->groupField->key;
        $groups = [];

        foreach ([...$this->groupField->options, null] as $option) {
            $members = array_values(array_filter($printed, static fn (Character $character): bool => $character->value($key) === $option));

            if ([] !== $members) {
                $groups[] = new Group($option, array_map($this->sheet(...), $members));
            }
        }

        return $groups;
    }

    /**
     * Every sheet printed, envelope after envelope.
     *
     * @return list<Sheet>
     */
    public function sheets(): array
    {
        return array_merge(...array_map(static fn (Group $group): array => $group->sheets, $this->groups()));
    }

    /**
     * @return list<Character>
     */
    private function printed(): array
    {
        $printed = $this->incomplete ? $this->characters : array_filter($this->characters, static fn (Character $character): bool => $character->isComplete());

        if (Order::Given !== $this->order) {
            usort($printed, $this->compare(...));
        }

        return array_values($printed);
    }

    private function compare(Character $a, Character $b): int
    {
        return match ($this->order) {
            Order::Name => $this->texts($a->name, $b->name),
            Order::Player => $this->texts($a->player, $b->player),
            default => $this->byField($a, $b),
        };
    }

    private function byField(Character $a, Character $b): int
    {
        \assert($this->orderField instanceof Field);
        $field = $this->orderField;
        $left = $a->value($field->key);
        $right = $b->value($field->key);

        return match ($field->type) {
            FieldType::Number => $this->numbers(\is_int($left) ? $left : null, \is_int($right) ? $right : null),
            FieldType::Choice => $this->numbers($this->index($field, $left), $this->index($field, $right)),
            default => $this->texts(\is_string($left) ? $left : null, \is_string($right) ? $right : null),
        };
    }

    private function index(Field $field, mixed $value): ?int
    {
        $index = array_search($value, $field->options, true);

        return \is_int($index) ? $index : null;
    }

    private function texts(?string $left, ?string $right): int
    {
        return $this->collation->compare($left, $right);
    }

    private function numbers(?int $left, ?int $right): int
    {
        return match (true) {
            null === $left || null === $right => (null === $left) <=> (null === $right),
            default => $left <=> $right,
        };
    }

    private function sheet(Character $character): Sheet
    {
        $sections = [];

        foreach ($this->template->sections as $section) {
            $lines = [];

            foreach ($section->fields as $field) {
                $value = $character->value($field->key);

                if ($this->copy->shows($field) && (null !== $value || $this->blanks)) {
                    $lines[] = new Line($field, $value);
                }
            }

            if ([] !== $lines) {
                $sections[] = new SheetSection($section, $lines);
            }
        }

        return new Sheet($character, $sections, $this->inserts($character));
    }

    /**
     * @return list<Insert>
     *
     * @throws InvalidLarpCharacters when the appendices add more than `MAX_INSERTS` inserts to one sheet
     */
    private function inserts(Character $character): array
    {
        $inserts = [];

        foreach ($this->appendices as $appendix) {
            foreach ($appendix->inserts($character, $this->copy) as $insert) {
                $inserts[] = Copy::Team === $this->copy ? $insert : $insert->withoutTeamNotes();
            }
        }

        if (\count($inserts) > self::MAX_INSERTS) {
            throw InvalidLarpCharacters::because(\sprintf('The appendices add %d inserts at most to the sheet of "%s".', self::MAX_INSERTS, $character->id));
        }

        return $inserts;
    }
}
