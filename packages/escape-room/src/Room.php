<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoom;

use Tilttek\EscapeRoom\Exception\InvalidRoom;
use Tilttek\PuzzleBuilder\Exception\InvalidScenario;
use Tilttek\PuzzleBuilder\Exception\PuzzleRefused;
use Tilttek\PuzzleBuilder\Puzzle;
use Tilttek\PuzzleBuilder\Record\HintTaken;
use Tilttek\PuzzleBuilder\Scenario;
use Tilttek\PuzzleBuilder\Unlock;

/**
 * An escape room: its scenario of puzzles, the time a team has, what a hint and a skipped puzzle cost, the size of a
 * team, the time the staff needs to set the room again before the next team, and the options a team picks from for
 * each multiple-choice puzzle.
 *
 * The time a hint costs is the hint's own penalty when it has one, the room's otherwise; it is added to the final time,
 * not taken from the countdown.
 */
final readonly class Room
{
    public const int MIN_DURATION = 60;

    public const int MAX_DURATION = 86_400;

    public const int MAX_PENALTY = 3_600;

    public const int MAX_PLAYERS = 100;

    public const int MAX_TITLE = 200;

    public const int MAX_RESET = 14_400;

    public const int MIN_CHOICES = 2;

    public const int MAX_CHOICES = 12;

    public const int MAX_CHOICE = 200;

    private const string IDENTIFIER = '/^[a-z](?:[a-z0-9_-]{0,62}[a-z0-9])?$/D';

    /**
     * @param string                      $id           1 to 64 characters among `a-z`, `0-9`, inner `-` and `_`, from a letter
     * @param int                         $duration     the time a team has, in seconds: 60 to 86 400
     * @param int                         $hintPenalty  the seconds a hint without a penalty of its own adds to the final time: 0 to 3 600
     * @param int                         $skipPenalty  the seconds a puzzle skipped by the host adds to the final time: 0 to 3 600
     * @param int                         $minPlayers   the smallest team, 1 or more
     * @param int                         $maxPlayers   the largest team, up to 100: the seats of a session
     * @param int                         $resetSeconds the seconds the staff needs to set the room again once a team leaves: 0 to 14 400
     * @param array<string, list<string>> $choices      the options shown for each multiple-choice puzzle, by puzzle: 2 to
     *                                                  12 distinct labels of 1 to 200 characters; the puzzle's answer key
     *                                                  still decides which one solves it
     *
     * @throws InvalidRoom when a field is out of bounds
     */
    public function __construct(
        public string $id,
        public string $title,
        public Scenario $scenario,
        public int $duration = 3_600,
        public int $hintPenalty = 0,
        public int $skipPenalty = 0,
        public int $minPlayers = 2,
        public int $maxPlayers = 6,
        public int $resetSeconds = 0,
        public array $choices = [],
    ) {
        if (1 !== preg_match(self::IDENTIFIER, $id)) {
            throw InvalidRoom::because(\sprintf('The identifier of a room holds 1 to 64 characters among a-z, 0-9, and inner - and _, from a letter; "%s" does not.', mb_substr($id, 0, 64)));
        }

        if ('' === trim($title) || mb_strlen($title, 'UTF-8') > self::MAX_TITLE) {
            throw InvalidRoom::because(\sprintf('The title of a room holds 1 to %d characters.', self::MAX_TITLE));
        }

        if ($duration < self::MIN_DURATION || $duration > self::MAX_DURATION) {
            throw InvalidRoom::because(\sprintf('A room lasts %d to %d seconds.', self::MIN_DURATION, self::MAX_DURATION));
        }

        if ($hintPenalty < 0 || $hintPenalty > self::MAX_PENALTY || $skipPenalty < 0 || $skipPenalty > self::MAX_PENALTY) {
            throw InvalidRoom::because(\sprintf('A penalty is 0 to %d seconds.', self::MAX_PENALTY));
        }

        if ($minPlayers < 1 || $minPlayers > $maxPlayers || $maxPlayers > self::MAX_PLAYERS) {
            throw InvalidRoom::because(\sprintf('A team holds 1 to %d players, the fewest no more than the most.', self::MAX_PLAYERS));
        }

        if ($resetSeconds < 0 || $resetSeconds > self::MAX_RESET) {
            throw InvalidRoom::because(\sprintf('Setting a room again takes 0 to %d seconds.', self::MAX_RESET));
        }

        foreach ($choices as $puzzle => $labels) {
            $this->assertChoices($scenario, $puzzle, $labels);
        }
    }

    /**
     * A room whose puzzles open one after the other: the first is open, each next one opens when the one before is
     * solved, and the last ends the game.
     *
     * @param list<Puzzle>                $puzzles in the order they are played, 1 or more
     * @param array<string, list<string>> $choices the options of each multiple-choice puzzle, as the constructor takes them
     *
     * @throws InvalidRoom     when a field of the room is out of bounds
     * @throws InvalidScenario when no puzzle is given
     */
    public static function chain(string $id, string $title, array $puzzles, int $duration = 3_600, int $hintPenalty = 0, int $skipPenalty = 0, int $minPlayers = 2, int $maxPlayers = 6, int $resetSeconds = 0, array $choices = []): self
    {
        $chained = [];
        $before = null;

        foreach ($puzzles as $puzzle) {
            $chained[] = $puzzle->withUnlock(null === $before ? Unlock::open() : Unlock::after([$before]));
            $before = $puzzle->id;
        }

        return new self($id, $title, new Scenario($id, $chained, $before), $duration, $hintPenalty, $skipPenalty, $minPlayers, $maxPlayers, $resetSeconds, $choices);
    }

    /**
     * The seconds a hint revealed adds to the final time.
     */
    public function penaltyOf(HintTaken $hint): int
    {
        $own = $this->scenario->puzzle($hint->puzzle)->hints[$hint->tier - 1]->penalty;

        return $own > 0 ? $own : $this->hintPenalty;
    }

    /**
     * The options shown for a multiple-choice puzzle; none for a puzzle answered by typing.
     *
     * @return list<string>
     */
    public function choicesOf(string $puzzle): array
    {
        return $this->choices[$puzzle] ?? [];
    }

    /**
     * @param list<string> $labels
     */
    private function assertChoices(Scenario $scenario, string $puzzle, array $labels): void
    {
        try {
            $scenario->puzzle($puzzle);
        } catch (PuzzleRefused) {
            throw InvalidRoom::because(\sprintf('The choices are given for "%s", which is no puzzle of the room.', mb_substr($puzzle, 0, 64)));
        }

        if (\count($labels) < self::MIN_CHOICES || \count($labels) > self::MAX_CHOICES) {
            throw InvalidRoom::because(\sprintf('A multiple-choice puzzle shows %d to %d options.', self::MIN_CHOICES, self::MAX_CHOICES));
        }

        foreach ($labels as $label) {
            if ('' === trim($label) || mb_strlen($label, 'UTF-8') > self::MAX_CHOICE) {
                throw InvalidRoom::because(\sprintf('An option of a multiple-choice puzzle holds 1 to %d characters.', self::MAX_CHOICE));
            }
        }

        if (\count(array_unique($labels)) !== \count($labels)) {
            throw InvalidRoom::because(\sprintf('The options of the puzzle "%s" are all different.', $puzzle));
        }
    }
}
