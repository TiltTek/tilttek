<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Contract\CareNotes;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\NotResponsible;

/**
 * The diets or the safety notes of the cast, by the name of the characters the team calls the players by at the event,
 * drawn for one steward and the responsibility they hold: the kitchen reads only the diets, the safety team only the
 * safety notes, and nobody else reads either. The characters without a note for that responsibility are left out.
 */
final readonly class CareRoster
{
    /**
     * @param list<CareLine> $lines
     */
    private function __construct(
        public string $reader,
        public Responsibility $responsibility,
        public array $lines,
    ) {
    }

    /**
     * @param list<Character> $characters
     * @param string          $locale     the collation of the names, such as "fr-CA"
     *
     * @throws NotResponsible        when the reader does not hold the responsibility for the game; no note is read
     * @throws InvalidLarpCharacters when a character is of another game, comes twice, there are more than
     *                               `Batch::MAX_CHARACTERS`, or the locale is not a well-formed BCP 47 tag
     */
    public static function draw(Stewards $stewards, string $reader, Responsibility $responsibility, CareNotes $notes, array $characters, string $locale = 'und'): self
    {
        if (!$stewards->holds($reader, $responsibility)) {
            throw NotResponsible::for($reader, $responsibility, $stewards->game);
        }

        if (\count($characters) > Batch::MAX_CHARACTERS) {
            throw InvalidLarpCharacters::because(\sprintf('A care roster lists %d characters at most.', Batch::MAX_CHARACTERS));
        }

        $collation = new Collation($locale);
        $cast = [];

        foreach ($characters as $character) {
            if ($character->template->game !== $stewards->game) {
                throw InvalidLarpCharacters::because(\sprintf('A care roster of "%s" lists the characters of that game only.', $stewards->game));
            }

            if (isset($cast[$character->id])) {
                throw InvalidLarpCharacters::because(\sprintf('The care roster holds the character "%s" twice.', $character->id));
            }

            $cast[$character->id] = $character;
        }

        $drawn = [];

        foreach ($cast as $character) {
            $note = $notes->of($character)?->for($responsibility);

            if (null !== $note) {
                $drawn[] = new CareLine($character->id, $character->name, $character->player, $note);
            }
        }

        usort($drawn, static fn (CareLine $a, CareLine $b): int => $collation->compare($a->name, $b->name));

        return new self($reader, $responsibility, $drawn);
    }
}
