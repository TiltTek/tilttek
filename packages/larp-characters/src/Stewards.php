<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The members of the team of a game who answer for the kitchen or for safety, by their identifier on the site. Only
 * they read a care roster, and each only the part of their responsibility. It is immutable: `with()` and `without()`
 * give new stewards.
 */
final readonly class Stewards
{
    public const int MAX_STEWARDS = 100;

    /**
     * @param array<string, list<Responsibility>> $members
     */
    private function __construct(
        public string $game,
        private array $members,
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when the game is not an identifier
     */
    public static function of(string $game): self
    {
        return new self(Text::identifier($game, 'A game identifier'), []);
    }

    /**
     * The member answers for these responsibilities, in place of those they held.
     *
     * @throws InvalidLarpCharacters when the member is not an identifier, no responsibility is given, or there would be
     *                               more than `MAX_STEWARDS` stewards
     */
    public function with(string $member, Responsibility $responsibility, Responsibility ...$more): self
    {
        Text::identifier($member, 'A steward identifier');
        $members = $this->members;
        $members[$member] = array_values(array_unique([$responsibility, ...$more], \SORT_REGULAR));

        if (\count($members) > self::MAX_STEWARDS) {
            throw InvalidLarpCharacters::because(\sprintf('A game has %d stewards at most.', self::MAX_STEWARDS));
        }

        return new self($this->game, $members);
    }

    public function without(string $member): self
    {
        $members = $this->members;
        unset($members[$member]);

        return new self($this->game, $members);
    }

    public function holds(string $member, Responsibility $responsibility): bool
    {
        return \in_array($responsibility, $this->members[$member] ?? [], true);
    }

    /**
     * The stewards by identifier, with what each answers for.
     *
     * @return array<string, list<Responsibility>>
     */
    public function all(): array
    {
        return $this->members;
    }
}
