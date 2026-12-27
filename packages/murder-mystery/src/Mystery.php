<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Internal\Guard;
use Tilttek\PuzzleBuilder\Exception\InvalidScenario;
use Tilttek\PuzzleBuilder\Puzzle;
use Tilttek\PuzzleBuilder\Scenario;
use Tilttek\PuzzleBuilder\Unlock;

/**
 * The script of a murder mystery party: its characters and their booklets by round, its clues, the weapons and motives
 * a guest may name, and the solution. It is the host's: the application shows a guest only their own booklet and the
 * clues they received, through MurderMystery.
 *
 * It is also a tilttek/puzzle-builder scenario, whose finale is the accusation, opened by the host only; the riddles of
 * the evening, a coded letter or a locked box, are puzzles of the same scenario.
 */
final readonly class Mystery
{
    public const int MAX_TITLE_BYTES = 200;

    public const int MAX_ROUNDS = 10;

    public const int MIN_CHARACTERS = 2;

    public const int MAX_CHARACTERS = 50;

    public const int MAX_CLUES = 200;

    public const int MAX_CHOICES = 50;

    public const int MAX_CHOICE_BYTES = 200;

    /** The identifier of the final puzzle in the scenario. */
    public const string ACCUSATION = 'accusation';

    /** @var array<string, Character> by identifier, in the order of the script */
    public array $characters;

    /** @var array<string, Clue> by identifier, in the order of the script */
    public array $clues;

    public Scenario $scenario;

    /**
     * @param list<Character>       $characters 2 to 50, each with no more booklet parts than the rounds
     * @param array<string, string> $weapons    the weapons a guest may name, their label by identifier; none when the
     *                                          solution names no weapon
     * @param array<string, string> $motives    the motives a guest may name, their label by identifier
     * @param list<Clue>            $clues      200 at most, each handed out in a round of the mystery, to one of its
     *                                          characters or to every guest
     * @param list<Puzzle>          $puzzles    the riddles of the evening, run by tilttek/puzzle-builder
     * @param HostGuide             $guide      what the host reads to run the evening, no more rounds than the mystery
     *
     * @throws InvalidMystery when a value is out of its shape, or the parts of the script do not fit together
     */
    public function __construct(
        public string $id,
        public string $title,
        public int $rounds,
        array $characters,
        public Accusation $solution,
        public array $weapons = [],
        public array $motives = [],
        array $clues = [],
        array $puzzles = [],
        public HostGuide $guide = new HostGuide(),
    ) {
        Guard::identifier($id, 'a mystery');
        Guard::text($title, self::MAX_TITLE_BYTES, 'The title of a mystery');
        Guard::range($rounds, 1, self::MAX_ROUNDS, 'The rounds of a mystery');
        Guard::range(\count($characters), self::MIN_CHARACTERS, self::MAX_CHARACTERS, 'The characters of a mystery');
        Guard::unique(array_map(static fn (Character $character): string => $character->id, $characters), 'The characters of a mystery');

        $byId = [];

        foreach ($characters as $character) {
            Guard::range(\count($character->booklet), 1, $rounds, \sprintf('The parts of the booklet of "%s"', $character->id));
            $byId[$character->id] = $character;
        }

        $this->characters = $byId;
        Guard::range(\count($guide->rounds), 0, $rounds, 'The rounds of the host guide');
        $this->choices($weapons, 'weapon');
        $this->choices($motives, 'motive');
        $this->clues = $this->readClues($clues);
        $this->check($solution);
        $this->scenario = $this->scenario($puzzles);
    }

    public function character(string $id): ?Character
    {
        return $this->characters[$id] ?? null;
    }

    public function clue(string $id): ?Clue
    {
        return $this->clues[$id] ?? null;
    }

    /**
     * Checks that an accusation names a character of the script, and a weapon and a motive among those a guest may
     * name when the solution asks for them: the guess of a guest is then always one the solution reads.
     *
     * @throws InvalidMystery when it names what the script does not hold, or leaves out what the solution asks
     */
    public function check(Accusation $accusation): Accusation
    {
        if (!$this->character($accusation->culprit) instanceof Character) {
            throw InvalidMystery::because(\sprintf('No character "%s" in the mystery.', $accusation->culprit));
        }

        $this->named($accusation->weapon, $this->weapons, null !== $this->solution->weapon, 'weapon');
        $this->named($accusation->motive, $this->motives, null !== $this->solution->motive, 'motive');

        return $accusation;
    }

    /**
     * @param array<string, string> $choices
     */
    private function choices(array $choices, string $what): void
    {
        Guard::range(\count($choices), 0, self::MAX_CHOICES, \sprintf('The %ss of a mystery', $what));

        foreach ($choices as $id => $label) {
            Guard::identifier($id, 'a '.$what);
            Guard::text($label, self::MAX_CHOICE_BYTES, \sprintf('The label of a %s', $what));
        }
    }

    /**
     * @param array<string, string> $choices
     */
    private function named(?string $choice, array $choices, bool $asked, string $what): void
    {
        if (null === $choice) {
            if ($asked) {
                throw InvalidMystery::because(\sprintf('The accusation names a %s.', $what));
            }

            return;
        }

        if (!\array_key_exists($choice, $choices)) {
            throw InvalidMystery::because(\sprintf('No %s "%s" in the mystery.', $what, $choice));
        }
    }

    /**
     * @param list<Clue> $clues
     *
     * @return array<string, Clue>
     */
    private function readClues(array $clues): array
    {
        Guard::range(\count($clues), 0, self::MAX_CLUES, 'The clues of a mystery');
        Guard::unique(array_map(static fn (Clue $clue): string => $clue->id, $clues), 'The clues of a mystery');

        $byId = [];

        foreach ($clues as $clue) {
            if (null !== $clue->round) {
                Guard::range($clue->round, 1, $this->rounds, \sprintf('The round of the clue "%s"', $clue->id));
            }

            if (null !== $clue->character && !$this->character($clue->character) instanceof Character) {
                throw InvalidMystery::because(\sprintf('The clue "%s" goes to no character of the mystery.', $clue->id));
            }

            $byId[$clue->id] = $clue;
        }

        return $byId;
    }

    /**
     * @param list<Puzzle> $puzzles
     */
    private function scenario(array $puzzles): Scenario
    {
        try {
            return new Scenario($this->id, [...$puzzles, new Puzzle(self::ACCUSATION, $this->title, $this->solution, [], Unlock::manual())], self::ACCUSATION);
        } catch (InvalidScenario $invalidScenario) {
            throw InvalidMystery::because($invalidScenario->getMessage());
        }
    }
}
