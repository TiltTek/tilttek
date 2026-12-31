<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application;

use DateInterval;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\EscapeRoom\EscapeRooms;
use Tilttek\EscapeRoom\Exception\GameRefused;
use Tilttek\EscapeRoom\Exception\InvalidRoom;
use Tilttek\EscapeRoom\Game;
use Tilttek\EscapeRoom\GameOutcome;
use Tilttek\EscapeRoom\Leaderboard;
use Tilttek\EscapeRoom\Room;
use Tilttek\EscapeRoom\RoomGuess;
use Tilttek\EscapeRoom\RoomHint;
use Tilttek\EscapeRoom\RoomResult;
use Tilttek\EscapeRoom\Standing;
use Tilttek\EscapeRoom\Timer;
use Tilttek\EscapeRoomBundle\Application\Contract\GameRecord;
use Tilttek\EscapeRoomBundle\Application\Contract\GameStore;
use Tilttek\EscapeRoomBundle\Application\Contract\ResultStore;
use Tilttek\EscapeRoomBundle\Application\Contract\RoomCatalog;
use Tilttek\EscapeRoomBundle\Application\Contract\ScreenPublisher;
use Tilttek\EscapeRoomBundle\Application\Contract\ScreenStore;
use Tilttek\EscapeRoomBundle\Application\Exception\DeskRefused;
use Tilttek\PuzzleBuilder\Exception\InvalidAnswer;
use Tilttek\PuzzleBuilder\Exception\PuzzleRefused;
use Tilttek\PuzzleBuilder\Progress;
use Tilttek\PuzzleBuilder\PuzzleEngine;
use Tilttek\PuzzleBuilder\Scenario;
use Tilttek\PuzzleBuilder\View\ScenarioView;

/**
 * The games of the application, by identifier: each move reads the game from the store, plays it through
 * `EscapeRooms`, writes it back with the moment its countdown reaches zero, records the result of a team that escaped,
 * keeps what the hint screen shows, and tells the screens that the game moved.
 *
 * A move writes the game back only at the revision it read it: when another move, a consent or an erasure wrote the
 * game in between, it is refused with `DeskRefused::moved()` rather than write over it a state read before.
 *
 * The service keeps nothing between two calls.
 */
final readonly class GameDesk
{
    /** The moves the screens are told of. */
    public const array MOVES = ['start', 'hint', 'skip', 'pause', 'resume', 'message', 'clear', 'consent', 'finish'];

    /** The most games `expireDue()` ends in one call. */
    public const int MAX_BATCH = 1_000;

    private const string IDENTIFIER = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D';

    /** How many times `expire()` plays the end again on a game that moved meanwhile: its claim cannot be made twice. */
    private const int EXPIRY_ATTEMPTS = 3;

    public function __construct(
        private EscapeRooms $rooms,
        private RoomCatalog $catalog,
        private GameStore $games,
        private ResultStore $results,
        private ScreenStore $screens,
        private PuzzleEngine $puzzles,
        private ClockInterface $clock,
        private ?ScreenPublisher $publisher = null,
    ) {
    }

    /**
     * Starts the countdown of a team in a room, under an identifier the application chooses.
     *
     * @throws DeskRefused when the identifier is malformed or taken, or the room unknown
     * @throws InvalidRoom when the team is named by an email address or erased, or the session is empty
     */
    public function start(string $id, string $room, ResourceReference $team, ?string $session = null): StoredGame
    {
        $this->identifier($id);
        $found = $this->catalog->room($room) ?? throw DeskRefused::unknownRoom($room);
        $game = new StoredGame($id, $found, $this->rooms->start($found, $team, $session));

        if (!$this->games->create($id, $game->game->toArray(), self::deadline($game))) {
            throw DeskRefused::exists($id);
        }

        $this->publisher?->moved($id, 'start');

        return $game;
    }

    /**
     * @throws DeskRefused when there is no such game, or its room is no longer in the catalog
     * @throws InvalidRoom when the stored values do not read back as a game of its room
     */
    public function game(string $id): StoredGame
    {
        $record = $this->record($id);
        $roomId = $record->values['room'] ?? null;
        $room = (\is_string($roomId) ? $this->catalog->room($roomId) : null) ?? throw DeskRefused::unknownRoom(\is_string($roomId) ? $roomId : '');

        return new StoredGame($id, $room, Game::fromArray($room, $record->values), $record->revision);
    }

    /**
     * A game read without its puzzles, for a catalog that changed since: a room removed, a puzzle renamed or a hint taken
     * out no longer reads back by `game()`, but its team may still take its result off the leaderboard. The team, the
     * session, the times and the consent are those stored; the progress is empty, and a room no longer in the catalog
     * is a stand-in with its identifier. Never play it: only `consent($id, false)` writes such a game.
     *
     * @throws DeskRefused when there is no such game
     * @throws InvalidRoom when the stored values are not those of a game
     */
    public function withoutPuzzles(string $id): StoredGame
    {
        return $this->standIn($id, $this->record($id));
    }

    public function timer(StoredGame $game): Timer
    {
        return $this->rooms->timer($game->room, $game->game);
    }

    /**
     * The puzzles of the game as the host sees them: their status, hints revealed and left, guesses and skips.
     */
    public function puzzles(StoredGame $game): ScenarioView
    {
        return $this->puzzles->view($game->room->scenario, $game->game->progress);
    }

    /**
     * What the hint screen of the game shows, or null before the host showed anything.
     */
    public function screen(string $id): ?Screen
    {
        return $this->screens->screen($id);
    }

    /**
     * @throws DeskRefused   when there is no such game, or it moved meanwhile
     * @throws GameRefused   when the game is over, paused or out of time
     * @throws PuzzleRefused when the puzzle is unknown, locked or solved
     * @throws InvalidAnswer when the guess is not one the check reads
     */
    public function guess(string $id, string $puzzle, string $answer): RoomGuess
    {
        $game = $this->game($id);
        $guess = $this->rooms->guess($game->room, $game->game, $puzzle, $answer);
        $this->moved($game, $guess->game, null);

        return $guess;
    }

    /**
     * Plays the option a team picked for a multiple-choice puzzle, and keeps in the game's journal the options its page
     * showed and the one picked. A page that showed other options than the room offers now is refused: show the team
     * the current ones, from `StoredGame::$room`.
     *
     * @param list<string> $offered the options the team's page showed, in the order shown
     *
     * @throws DeskRefused   when there is no such game, or it moved meanwhile
     * @throws GameRefused   when the game is over, paused or out of time, the puzzle offers no options, the page
     *                       showed others, or the pick is not one of them
     * @throws PuzzleRefused when the puzzle is unknown, locked or solved
     * @throws InvalidAnswer when the pick is not one the check reads
     */
    public function choose(string $id, string $puzzle, array $offered, string $chosen): RoomGuess
    {
        $game = $this->game($id);
        $guess = $this->rooms->choose($game->room, $game->game, $puzzle, $offered, $chosen);
        $this->moved($game, $guess->game, null);

        return $guess;
    }

    /**
     * When the room of the game is ready for the next team: the end of the game, or the latest it can end, and the time
     * the staff needs to set the room again.
     */
    public function readyAt(StoredGame $game): DateTimeImmutable
    {
        return $this->rooms->readyAt($game->room, $game->game);
    }

    /**
     * @throws DeskRefused   when there is no such game, or it moved meanwhile
     * @throws GameRefused   when the game is over, paused or out of time
     * @throws PuzzleRefused when the puzzle is unknown, locked or solved, or has no hint left
     */
    public function requestHint(string $id, string $puzzle): RoomHint
    {
        $game = $this->game($id);
        $hint = $this->rooms->requestHint($game->room, $game->game, $puzzle);
        $this->moved($game, $hint->game, null);

        return $hint;
    }

    /**
     * Pushes the next hint of a puzzle to the hint screen, which shows it until the host shows something else.
     *
     * @throws DeskRefused   when there is no such game, or it moved meanwhile
     * @throws GameRefused   when the game is over, paused or out of time
     * @throws PuzzleRefused when the puzzle is unknown, locked or solved, or has no hint left
     * @throws InvalidRoom   when the host is erased
     */
    public function pushHint(string $id, string $puzzle, ResourceReference $host): RoomHint
    {
        $game = $this->game($id);
        $hint = $this->rooms->pushHint($game->room, $game->game, $puzzle, $host);
        $pushed = $this->write($game, $hint->game) ?? throw DeskRefused::moved($id);
        $this->screens->show($id, new Screen(ScreenKind::Hint, $host, $this->clock->now(), $puzzle, $hint->result->tier, $hint->penalty));
        $this->tell($game, $pushed, 'hint');

        return $hint;
    }

    /**
     * @throws DeskRefused   when there is no such game, or it moved meanwhile
     * @throws GameRefused   when the game is over, paused or out of time
     * @throws PuzzleRefused when the puzzle is unknown, locked or solved
     * @throws InvalidRoom   when the host is erased
     */
    public function skip(string $id, string $puzzle, ResourceReference $host): RoomGuess
    {
        $game = $this->game($id);
        $skip = $this->rooms->skip($game->room, $game->game, $puzzle, $host);
        $this->moved($game, $skip->game, 'skip');

        return $skip;
    }

    /**
     * @throws DeskRefused when there is no such game, or it moved meanwhile
     * @throws GameRefused when the game is over, paused already or out of time
     * @throws InvalidRoom when the host is erased
     */
    public function pause(string $id, ResourceReference $host): StoredGame
    {
        $game = $this->game($id);

        return $this->moved($game, $this->rooms->pause($game->room, $game->game, $host), 'pause');
    }

    /**
     * @throws DeskRefused when there is no such game, or it moved meanwhile
     * @throws GameRefused when the game is over or not paused
     * @throws InvalidRoom when the host is erased
     */
    public function resume(string $id, ResourceReference $host): StoredGame
    {
        $game = $this->game($id);

        return $this->moved($game, $this->rooms->resume($game->room, $game->game, $host), 'resume');
    }

    /**
     * Shows a message of the host on the hint screen.
     *
     * @throws DeskRefused when there is no such game
     * @throws GameRefused when the game is over
     * @throws InvalidRoom when the host is erased, or the message empty or longer than 280 characters
     */
    public function message(string $id, ResourceReference $host, string $message): void
    {
        $game = $this->game($id);
        $this->rooms->message($game->room, $game->game, $host, $message);
        $this->screens->show($id, new Screen(ScreenKind::Message, $host, $this->clock->now(), message: $message));
        $this->publisher?->moved($id, 'message');
    }

    /**
     * @throws DeskRefused when there is no such game
     * @throws GameRefused when the game is over
     * @throws InvalidRoom when the host is erased
     */
    public function clearScreen(string $id, ResourceReference $host): void
    {
        $game = $this->game($id);
        $this->rooms->clearScreen($game->room, $game->game, $host);
        $this->screens->show($id, new Screen(ScreenKind::Cleared, $host, $this->clock->now()));
        $this->publisher?->moved($id, 'clear');
    }

    /**
     * @throws DeskRefused when there is no such game, or it moved meanwhile
     * @throws GameRefused when the game is over
     */
    public function abandon(string $id): StoredGame
    {
        $game = $this->game($id);

        return $this->moved($game, $this->rooms->abandon($game->room, $game->game), null);
    }

    /**
     * Ends the game when its time is up; a game over, or with time left, is left as it is. Calling it again changes
     * nothing, and of two runs that end the same game at once — two workers, the command beside the schedule —, only
     * the one that claims its deadline ends it, so that `GameFinished` and the screens are told once. When another
     * move wrote the game after the claim, the end is played again on the game as written, since the claim is gone.
     *
     * @return bool whether the game ended now
     *
     * @throws DeskRefused when there is no such game, or it kept moving
     */
    public function expire(string $id): bool
    {
        $game = $this->game($id);

        if (!$this->timeIsUp($game) || !$this->games->claimExpiry($id)) {
            return false;
        }

        for ($attempt = 1; $attempt <= self::EXPIRY_ATTEMPTS; ++$attempt) {
            $ended = $this->write($game, $this->rooms->expire($game->room, $game->game));

            if ($ended instanceof StoredGame) {
                $this->tell($game, $ended, null);

                return true;
            }

            $game = $this->game($id);

            if (!$this->timeIsUp($game)) {
                return false;
            }
        }

        throw DeskRefused::moved($id);
    }

    /**
     * Ends the games whose countdown reached zero, the earliest first.
     *
     * @param int $limit how many at most, 1 to 1 000
     *
     * @return list<string> the games ended now
     *
     * @throws InvalidRoom when the limit is out of bounds
     */
    public function expireDue(int $limit = 100): array
    {
        if ($limit < 1 || $limit > self::MAX_BATCH) {
            throw InvalidRoom::because(\sprintf('A batch of expiries holds 1 to %d games.', self::MAX_BATCH));
        }

        $ended = [];

        foreach ($this->games->due($this->clock->now(), $limit) as $id) {
            if ($this->expire($id)) {
                $ended[] = $id;
            }
        }

        return $ended;
    }

    /**
     * Records whether the team agrees to show its result on the public leaderboard; it may change its mind at any time.
     * The result of a team that escaped is written again with the game, at the same revision.
     *
     * A consent is withdrawn even when the game no longer reads from the catalog: the game returned is then the one
     * `withoutPuzzles()` gives.
     *
     * @throws DeskRefused when there is no such game, or it moved meanwhile, or the team agrees and the room is no longer
     *                     in the catalog
     * @throws InvalidRoom when the team agrees and the stored values do not read back as a game of its room
     */
    public function consent(string $id, bool $public): StoredGame
    {
        try {
            $game = $this->game($id);
        } catch (DeskRefused|InvalidRoom $unreadable) {
            return $public ? throw $unreadable : $this->withdraw($id);
        }

        return $this->moved($game, $this->rooms->consent($game->room, $game->game, $public), 'consent');
    }

    /**
     * The public leaderboard of a room: only the teams that agreed.
     *
     * @param int $limit how many places, 1 to 1 000
     *
     * @return list<Standing>
     *
     * @throws InvalidRoom when the limit is out of bounds
     */
    public function leaderboard(string $room, int $limit = 10): array
    {
        if ($limit < 1 || $limit > Leaderboard::MAX_LIMIT) {
            throw InvalidRoom::because(\sprintf('A leaderboard shows 1 to %d places.', Leaderboard::MAX_LIMIT));
        }

        return Leaderboard::rank($room, $this->results->shown($room, $limit), $limit);
    }

    /**
     * The moment the countdown of a running game reaches zero; null while it is paused or over.
     */
    public static function deadline(StoredGame $game): ?DateTimeImmutable
    {
        if ($game->game->over() || $game->game->paused()) {
            return null;
        }

        return $game->game->startedAt->add(new DateInterval(\sprintf('PT%dS', $game->room->duration + $game->game->pausedSeconds)));
    }

    /**
     * @throws DeskRefused when the identifier is malformed
     */
    private function identifier(string $id): void
    {
        if (1 !== preg_match(self::IDENTIFIER, $id)) {
            throw DeskRefused::identifier();
        }
    }

    /**
     * @throws DeskRefused when there is no such game
     */
    private function record(string $id): GameRecord
    {
        return $this->games->find($id) ?? throw DeskRefused::unknownGame($id);
    }

    private function standIn(string $id, GameRecord $record): StoredGame
    {
        $roomId = $record->values['room'] ?? null;
        $roomId = \is_string($roomId) ? $roomId : '';

        $room = $this->catalog->room($roomId) ?? new Room($roomId, $roomId, Scenario::fromArray(['id' => 'gone', 'finale' => 'gone', 'puzzles' => [['id' => 'gone', 'title' => 'gone', 'answers' => ['gone']]]]));

        return new StoredGame($id, $room, Game::fromArray($room, [...$record->values, 'progress' => Progress::start()->toArray()]), $record->revision);
    }

    /**
     * Withdraws the consent from the values stored and from the result as recorded, which the room is no longer there
     * to compute again.
     */
    private function withdraw(string $id): StoredGame
    {
        $record = $this->record($id);
        $game = $this->standIn($id, $record);
        $withdrawn = new StoredGame($id, $game->room, $this->rooms->consent($game->room, $game->game, false), $record->revision + 1);

        if (!$this->games->update($id, $record->revision, [...$record->values, 'public' => false], $record->deadline)) {
            throw DeskRefused::moved($id);
        }

        $result = $this->results->ofTeam($game->game->team)[$id] ?? null;

        if ($result instanceof RoomResult) {
            $this->results->record($id, $withdrawn->revision, new RoomResult($result->room, $result->team, $result->session, $result->finalSeconds, $result->playedSeconds, $result->penaltySeconds, $result->hints, $result->skips, $result->escapedAt, false));
        }

        $this->publisher?->moved($id, 'consent');

        return $withdrawn;
    }

    private function timeIsUp(StoredGame $game): bool
    {
        return !$game->game->over() && $this->rooms->timer($game->room, $game->game)->timeUp();
    }

    /**
     * @throws DeskRefused when the game moved since it was read
     */
    private function moved(StoredGame $before, Game $after, ?string $move): StoredGame
    {
        $game = $this->write($before, $after) ?? throw DeskRefused::moved($before->id);
        $this->tell($before, $game, $move);

        return $game;
    }

    /**
     * Writes the game played from the state read, with the result of a team that escaped; null when another write came
     * in between.
     */
    private function write(StoredGame $before, Game $after): ?StoredGame
    {
        $game = new StoredGame($before->id, $before->room, $after, $before->revision + 1);

        if (!$this->games->update($game->id, $before->revision, $after->toArray(), self::deadline($game))) {
            return null;
        }

        if (GameOutcome::Escaped === $after->outcome) {
            $this->results->record($game->id, $game->revision, $this->rooms->result($game->room, $after));
        }

        return $game;
    }

    private function tell(StoredGame $before, StoredGame $after, ?string $move): void
    {
        $told = $after->game->over() && !$before->game->over() ? 'finish' : $move;

        if (null !== $told) {
            $this->publisher?->moved($after->id, $told);
        }
    }
}
