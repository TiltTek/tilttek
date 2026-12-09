<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * What a participant needs to pass one checkpoint of a game: always a credential of the game, and as the team asks
 * the rules quiz passed, the waiver signed, being of age, one of some roles, one of some factions. It is written as the
 * ExpressionLanguage rule `phil/checkin-bundle` evaluates on {@see LarpAttributes}, and read back by the gate to say
 * why someone is kept out: the two always agree, since both come from these few fields and nothing else.
 *
 * Immutable: each `with…()` gives a new set of rules.
 */
final readonly class EntryRules
{
    /** The longest rule the bundle evaluates, in bytes: `CheckpointRules::MAX_LENGTH`. */
    public const int MAX_LENGTH = 1_000;

    /** The most factions one checkpoint admits. */
    public const int MAX_FACTIONS = 20;

    private const string ATTRIBUTE = "attributes['larp']['%s']";

    private const array KEYS = ['rules_quiz', 'waiver', 'adult', 'roles', 'factions'];

    /**
     * @param list<Role>|null   $roles
     * @param list<string>|null $factions
     */
    private function __construct(
        public bool $rulesQuiz,
        public bool $waiver,
        public bool $adult,
        public ?array $roles,
        public ?array $factions,
    ) {
        if (\strlen($this->expression()) > self::MAX_LENGTH) {
            throw InvalidLarpCheckin::because(\sprintf('An entry rule is written in %d bytes at most: name fewer or shorter factions.', self::MAX_LENGTH));
        }
    }

    /**
     * The rules of a checkpoint every participant of the game passes.
     */
    public static function open(): self
    {
        return new self(false, false, false, null, null);
    }

    /**
     * The rules read back from {@see self::toArray()}, each key checked.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidLarpCheckin when the form is not one these rules write
     */
    public static function fromArray(array $stored, string $place = 'rules'): self
    {
        if (self::KEYS !== array_keys($stored)) {
            throw InvalidLarpCheckin::at($place, \sprintf('a map of %s, in this order.', implode(', ', self::KEYS)));
        }

        foreach (['rules_quiz', 'waiver', 'adult'] as $key) {
            if (!\is_bool($stored[$key])) {
                throw InvalidLarpCheckin::at($place.'.'.$key, 'true or false.');
            }
        }

        $rules = new self($stored['rules_quiz'], $stored['waiver'], $stored['adult'], null, null);

        if (null !== $stored['roles']) {
            $roles = self::roles($stored['roles'], $place.'.roles');

            try {
                $rules = $rules->withRoles(...$roles);
            } catch (InvalidLarpCheckin $invalid) {
                throw InvalidLarpCheckin::at($place.'.roles', $invalid->getMessage());
            }
        }

        if (null !== $stored['factions']) {
            $factions = self::factions($stored['factions'], $place.'.factions');

            try {
                $rules = $rules->withFactions(...$factions);
            } catch (InvalidLarpCheckin $invalid) {
                throw InvalidLarpCheckin::at($place.'.factions', $invalid->getMessage());
            }
        }

        return $rules;
    }

    public function withRulesQuiz(): self
    {
        return new self(true, $this->waiver, $this->adult, $this->roles, $this->factions);
    }

    public function withWaiver(): self
    {
        return new self($this->rulesQuiz, true, $this->adult, $this->roles, $this->factions);
    }

    public function withAdult(): self
    {
        return new self($this->rulesQuiz, $this->waiver, true, $this->roles, $this->factions);
    }

    /**
     * The checkpoint admits these roles only.
     *
     * @throws InvalidLarpCheckin when no role is named, or one twice
     */
    public function withRoles(Role ...$roles): self
    {
        if ([] === $roles || \count(array_unique(array_map(static fn (Role $role): string => $role->value, $roles))) !== \count($roles)) {
            throw InvalidLarpCheckin::because('A checkpoint admits at least one role, each named once.');
        }

        return new self($this->rulesQuiz, $this->waiver, $this->adult, array_values($roles), $this->factions);
    }

    /**
     * The checkpoint admits participants of these factions only; one without a faction is kept out.
     *
     * @throws InvalidLarpCheckin when no faction is named, one twice, more than {@see self::MAX_FACTIONS}, or one is not a faction name
     */
    public function withFactions(string ...$factions): self
    {
        if ([] === $factions || \count($factions) > self::MAX_FACTIONS || \count(array_unique($factions)) !== \count($factions)) {
            throw InvalidLarpCheckin::because(\sprintf('A checkpoint admits 1 to %d factions, each named once.', self::MAX_FACTIONS));
        }

        return new self($this->rulesQuiz, $this->waiver, $this->adult, $this->roles, array_values(array_map(Names::faction(...), $factions)));
    }

    /**
     * The rule as `phil/checkin-bundle` evaluates it on {@see LarpAttributes}: one condition per requirement, joined by
     * `and`.
     */
    public function expression(): string
    {
        $conditions = [$this->attribute('known').' === true'];

        foreach (['rules_quiz' => $this->rulesQuiz, 'waiver' => $this->waiver, 'adult' => $this->adult] as $key => $required) {
            if ($required) {
                $conditions[] = $this->attribute($key).' === true';
            }
        }

        if (null !== $this->roles) {
            $conditions[] = $this->attribute('role').' in '.$this->list(array_map(static fn (Role $role): string => $role->value, $this->roles));
        }

        if (null !== $this->factions) {
            $conditions[] = $this->attribute('faction').' in '.$this->list($this->factions);
        }

        return implode(' and ', $conditions);
    }

    /**
     * Why a participant's attributes do not meet the rules, in the order the rule reads them; none when they pass.
     * A credential of no one in the game is refused for that alone.
     *
     * @param array<mixed> $larp the library's attributes, {@see LarpAttributes::of()}
     *
     * @return list<EntryRefusal>
     */
    public function refusals(array $larp): array
    {
        if (true !== ($larp['known'] ?? null)) {
            return [EntryRefusal::UnknownParticipant];
        }

        $refusals = [];

        if ($this->rulesQuiz && true !== ($larp['rules_quiz'] ?? null)) {
            $refusals[] = EntryRefusal::RulesQuiz;
        }

        if ($this->waiver && true !== ($larp['waiver'] ?? null)) {
            $refusals[] = EntryRefusal::Waiver;
        }

        if ($this->adult && true !== ($larp['adult'] ?? null)) {
            $refusals[] = EntryRefusal::Adult;
        }

        if (null !== $this->roles && !\in_array($larp['role'] ?? null, array_map(static fn (Role $role): string => $role->value, $this->roles), true)) {
            $refusals[] = EntryRefusal::Role;
        }

        if (null !== $this->factions && !\in_array($larp['faction'] ?? null, $this->factions, true)) {
            $refusals[] = EntryRefusal::Faction;
        }

        return $refusals;
    }

    /**
     * The rules as values a store keeps: booleans and lists of names.
     *
     * @return array{rules_quiz: bool, waiver: bool, adult: bool, roles: list<string>|null, factions: list<string>|null}
     */
    public function toArray(): array
    {
        return [
            'rules_quiz' => $this->rulesQuiz,
            'waiver' => $this->waiver,
            'adult' => $this->adult,
            'roles' => null === $this->roles ? null : array_map(static fn (Role $role): string => $role->value, $this->roles),
            'factions' => $this->factions,
        ];
    }

    private function attribute(string $key): string
    {
        return \sprintf(self::ATTRIBUTE, $key);
    }

    /**
     * @param list<string> $names names that hold neither a quote nor a backslash
     */
    private function list(array $names): string
    {
        return '['.implode(', ', array_map(static fn (string $name): string => '"'.$name.'"', $names)).']';
    }

    /**
     * @return list<Role>
     */
    private static function roles(mixed $roles, string $place): array
    {
        if (!\is_array($roles) || !array_is_list($roles)) {
            throw InvalidLarpCheckin::at($place, 'a list of roles, or null.');
        }

        $read = [];

        foreach ($roles as $index => $role) {
            $read[] = (\is_string($role) ? Role::tryFrom($role) : null) ?? throw InvalidLarpCheckin::at(\sprintf('%s[%d]', $place, $index), \sprintf('one of %s.', implode(', ', array_map(static fn (Role $role): string => $role->value, Role::cases()))));
        }

        return $read;
    }

    /**
     * @return list<string>
     */
    private static function factions(mixed $factions, string $place): array
    {
        if (!\is_array($factions) || !array_is_list($factions)) {
            throw InvalidLarpCheckin::at($place, 'a list of faction names, or null.');
        }

        $read = [];

        foreach ($factions as $faction) {
            $read[] = \is_string($faction) ? $faction : throw InvalidLarpCheckin::at($place, 'a list of faction names, or null.');
        }

        return $read;
    }
}
