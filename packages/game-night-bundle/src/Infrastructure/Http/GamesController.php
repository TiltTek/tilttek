<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\GameCatalog\Exception\EntryNotFound;
use Tilttek\GameNight\Choice\Criteria;
use Tilttek\GameNight\Choice\GameChooser;
use Tilttek\GameNight\Choice\Suggestion;
use Tilttek\GameNight\Choice\TimedSuggestions;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Candidates;
use Tilttek\GameNightBundle\Application\Contract\ClubLibrary;
use Tilttek\GameNightBundle\Application\Contract\GameIndex;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\OpenGames;

/**
 * The games of a night: those a host searches and proposes to the vote, and those suggested for the players and the time.
 */
final readonly class GamesController
{
    public const string SEARCH = 'tilttek_game_night_games';

    public const string PROPOSE = 'tilttek_game_night_propose';

    public const string DROP = 'tilttek_game_night_drop';

    public const string SUGGEST = 'tilttek_game_night_suggestions';

    private const int TEXT = 200;

    private const int FOUND = 20;

    private const int SUGGESTED = 20;

    /** The players the suggestions are for, when neither the address nor a table says how many. */
    private const int PLAYERS = 4;

    /**
     * @param bool $journal whether the games played go to a play log
     */
    public function __construct(
        private Screens $screens,
        private Candidates $candidates,
        private NightReader $reader,
        private NightLines $lines,
        private GameIndex $index,
        private GameChooser $chooser,
        private ClubLibrary $library,
        private OpenGames $games,
        private ClockInterface $clock,
        private bool $journal,
    ) {
    }

    /**
     * A search of the catalogue, for the vote, a new table, a game played, or the table the address names.
     */
    public function search(Request $request, string $night): Response
    {
        $member = $this->screens->member();
        $kept = $this->screens->found(fn (): GameNight => $this->reader->run($night, $member));
        $text = mb_substr(mb_trim(mb_scrub($request->query->getString('q'), 'UTF-8'), encoding: 'UTF-8'), 0, self::TEXT, 'UTF-8');
        $asked = $request->query->getString('table');
        $table = '' === $asked ? null : ($kept->table($asked) ?? throw new NotFoundHttpException('No such table.'))->id;

        return $this->screens->render($request, 'games.html.twig', [
            'night' => $this->lines->of([$kept], $member)[0],
            'search' => $text,
            'table' => $table,
            'games' => '' === $text ? [] : \array_slice($this->index->search($text, self::FOUND), 0, self::FOUND, true),
            'proposed' => $kept->candidates,
            'journal' => $this->journal,
        ]);
    }

    /**
     * Adds the game of the field "game" to the vote. Those the catalogue has hidden or lost since leave it: the library
     * takes the whole list again.
     */
    public function propose(Request $request, string $night): RedirectResponse
    {
        $game = $request->request->getString('game');

        return $this->change($request, $night, fn (GameNight $kept): array => array_values(array_unique([
            ...$this->games->among($kept->candidates),
            $this->games->find($game)->id ?? throw EntryNotFound::withId($game),
        ])));
    }

    /**
     * Takes the game of the field "game" out of the vote, with the votes it received.
     */
    public function drop(Request $request, string $night): RedirectResponse
    {
        $game = $request->request->getString('game');

        return $this->change($request, $night, fn (GameNight $kept): array => array_values(array_diff($this->games->among($kept->candidates), [$game])));
    }

    /**
     * The games that suit the players and the time there is, for a table or for a number of players, among those the club
     * keeps and those the members who hold a place can bring. Only they, and those who run the night, read them: a
     * suggestion names who owns the game. Those who run the night may say that its end cannot move: the games whose
     * length nobody knows are then apart from those that end in time.
     */
    public function suggest(Request $request, string $night): Response
    {
        $member = $this->screens->member();
        $kept = $this->screens->found(fn (): GameNight => $this->reader->night($night, $member));

        if (NightStatus::Cancelled === $kept->status || !$this->reader->meets($kept, $member)) {
            throw new NotFoundHttpException('No suggestion for this night.');
        }

        $asked = $request->query->getString('table');
        $table = '' === $asked ? null : ($kept->table($asked) ?? throw new NotFoundHttpException('No such table.'));
        $players = $request->query->getString('players');
        $players = 1 === preg_match('/^[1-9]\d?$/D', $players) ? min((int) $players, Table::MAX_SEATS) : null;

        $page = $this->lines->page($kept, $member);
        $end = $page->line->runs ? FixedEnd::asked($request) : new FixedEnd();
        $minutes = $end->minutes($kept, $this->clock->now());
        $criteria = $this->criteria($kept, $table, $players, max(1, $minutes));
        $timed = match (true) {
            !$end->chosen => new TimedSuggestions($this->chooser->suggest($criteria), []),
            0 === $minutes => new TimedSuggestions([], []),
            default => $this->chooser->suggestInTime($criteria),
        };
        $owners = [];

        foreach ([...$timed->inTime, ...$timed->unknownPlaytime] as $suggestion) {
            $owners = [...$owners, ...$suggestion->owners];
        }

        $names = $this->lines->names($owners, $member);
        $line = static fn (Suggestion $suggestion): SuggestionLine => new SuggestionLine(
            $suggestion,
            array_map(static fn (string $owner): string => $names[$owner], $suggestion->owners),
            \in_array($suggestion->game, $kept->candidates, true),
        );

        return $this->screens->render($request, 'suggestions.html.twig', [
            'night' => $page->line,
            'tables' => $page->tables,
            'table' => $table?->id,
            'players' => $players,
            'criteria' => $criteria,
            'most' => Table::MAX_SEATS,
            'end' => $end,
            'minutes' => $minutes,
            'longest' => GameNight::MAX_MINUTES,
            'suggestions' => array_map($line, $timed->inTime),
            'unknown' => array_map($line, $timed->unknownPlaytime),
        ]);
    }

    private function criteria(GameNight $night, ?Table $table, ?int $players, int $minutes): Criteria
    {
        $library = $this->library();

        if (!$table instanceof Table) {
            $owners = array_map(static fn (Registration $registration): string => $registration->member, $night->confirmed());

            return new Criteria($players ?? self::PLAYERS, $minutes, $owners, $library, self::SUGGESTED);
        }

        $criteria = Criteria::forTable($night, $table->id, $library, self::SUGGESTED, $minutes);

        return null === $players ? $criteria : new Criteria($players, $minutes, $criteria->owners, $library, self::SUGGESTED);
    }

    /**
     * @return list<string>
     */
    private function library(): array
    {
        $games = [];

        foreach ($this->library->games() as $game) {
            $games[$game] = $game;

            if (\count($games) >= Criteria::MAX_LIBRARY) {
                break;
            }
        }

        return array_values($games);
    }

    /**
     * @param callable(GameNight): list<string> $candidates
     */
    private function change(Request $request, string $night, callable $candidates): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($night, $member, $candidates): void {
            $kept = $this->reader->run($night, $member);
            $this->candidates->change($kept, $candidates($kept));
        }, [PlanningController::MANAGE, ['night' => $night]]);
    }
}
