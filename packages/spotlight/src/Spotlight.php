<?php

declare(strict_types=1);

namespace Tilttek\Spotlight;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Tilttek\Spotlight\Contract\SpotlightObserver;
use Tilttek\Spotlight\Contract\TableStore;
use Tilttek\Spotlight\Event\HandLowered;
use Tilttek\Spotlight\Event\HandRaised;
use Tilttek\Spotlight\Event\PlayerJoined;
use Tilttek\Spotlight\Event\PlayerLeft;
use Tilttek\Spotlight\Event\SceneEnded;
use Tilttek\Spotlight\Event\SceneGiven;
use Tilttek\Spotlight\Event\SpotlightEvent;
use Tilttek\Spotlight\Event\SpotlightPaused;
use Tilttek\Spotlight\Event\SpotlightResumed;
use Tilttek\Spotlight\Event\TableClosed;
use Tilttek\Spotlight\Event\TableOpened;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\Exception\SpotlightConflict;
use Tilttek\Spotlight\Exception\SpotlightNotFound;
use Tilttek\Spotlight\Exception\SpotlightRefused;
use Tilttek\Spotlight\Internal\Identifier;
use Tilttek\Spotlight\Internal\Millis;
use Tilttek\Spotlight\View\CampaignView;
use Tilttek\Spotlight\View\PlayerCampaign;
use Tilttek\Spotlight\View\PlayerSpotlight;
use Tilttek\Spotlight\View\SpotlightView;

/**
 * The service of the spotlight: it opens a table, gives the scene to a player or to no one, passes it to the next player
 * who should have it, keeps the queue of raised hands, pauses and resumes the count, lets players join and leave, closes
 * the table, and shows the shares. It reads from the store, changes, keeps, then tells the observer what happened, each
 * fact once. It keeps no state between calls: everything is in the store, and the time comes from the PSR-20 clock.
 *
 * The service trusts its caller to say who may give the scene, pause or close a table — the game master, as a rule — and
 * who may raise a hand: a player for themselves.
 */
final readonly class Spotlight
{
    /** The most sessions one campaign view reads. */
    public const int MAX_SESSIONS = 1_000;

    public function __construct(
        private TableStore $store,
        private ClockInterface $clock,
        private ?SpotlightObserver $observer = null,
    ) {
    }

    /**
     * @throws InvalidSpotlight  when the identifier is not one
     * @throws SpotlightNotFound when no table has it
     */
    public function table(string $id): Table
    {
        return $this->store->table(Identifier::check($id, 'a table')) ?? throw SpotlightNotFound::table($id);
    }

    /**
     * Opens a table: no one holds the scene, and no one waits.
     *
     * @param list<string> $players 1 to 20, in seat order
     *
     * @throws InvalidSpotlight  when an identifier is not one, a player comes twice, or the players are too few or too
     *                           many
     * @throws SpotlightRefused  when a table has the identifier
     * @throws SpotlightConflict when a table of the identifier was kept meanwhile
     */
    public function open(string $id, array $players, Visibility $visibility = Visibility::GameMaster, FairnessPolicy $policy = new FairnessPolicy()): Table
    {
        $table = new Table($id, array_map(static fn (string $player): PlayerShare => new PlayerShare($player), $players), $visibility, $policy);
        if ($this->store->table($id) instanceof Table) {
            throw SpotlightRefused::because(\sprintf('A table has the identifier %s.', $id));
        }

        $kept = $this->store->save($table);
        $this->tell([new TableOpened($kept->id)]);

        return $kept;
    }

    /**
     * Gives the scene to a player: the scene in progress ends and is counted, the player leaves the queue, and their time
     * counts — from when the table resumes, when it is paused. Giving it to the player holding it changes nothing.
     *
     * @throws SpotlightNotFound when no table or player has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function give(string $id, string $player): Table
    {
        $before = $this->editable($id);
        $target = $before->player($player) ?? throw SpotlightNotFound::player($before->id, $player);
        if ($target->id === $before->holder) {
            return $before;
        }

        return $this->giveTo($before, $target->id);
    }

    /**
     * Gives the scene to the player who should have it next: the first raised hand, or else the player who held it the
     * least, who has waited the longest since their last scene at equal time, the first in seat order at equal waits.
     * A table where no one else can take the scene does not change.
     *
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function giveNext(string $id): Table
    {
        $before = $this->editable($id);
        $next = $this->suggest($before);

        return null === $next ? $before : $this->giveTo($before, $next);
    }

    /**
     * Takes the scene back: the scene in progress ends and is counted, and no one holds it — a scene of the whole group,
     * or the game master's. A table where no one holds it does not change.
     *
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function release(string $id): Table
    {
        $before = $this->editable($id);
        if (null === $before->holder) {
            return $before;
        }

        [$ended, $events] = $this->endScene($before, $this->clock->now());

        return $this->keep($ended, $events);
    }

    /**
     * Puts a player at the end of the queue. A player who waits already, or holds the scene, does not move.
     *
     * @throws SpotlightNotFound when no table or player has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function raiseHand(string $id, string $player): Table
    {
        $before = $this->editable($id);
        $target = $before->player($player) ?? throw SpotlightNotFound::player($before->id, $player);
        if ($target->isWaiting() || $target->id === $before->holder) {
            return $before;
        }

        $changed = $before->withPlayer($target->waiting($this->clock->now()));

        return $this->keep($changed->with($changed->players, $changed->holder, $changed->sceneElapsed, $changed->runningSince, [...$changed->queue, $target->id], $changed->paused, false), [new HandRaised($before->id, $target->id)]);
    }

    /**
     * Takes a player out of the queue. A player who does not wait does not change.
     *
     * @throws SpotlightNotFound when no table or player has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function lowerHand(string $id, string $player): Table
    {
        $before = $this->editable($id);
        $target = $before->player($player) ?? throw SpotlightNotFound::player($before->id, $player);
        if (!$target->isWaiting()) {
            return $before;
        }

        $changed = $before->withPlayer($target->waiting(null));

        return $this->keep($changed->with($changed->players, $changed->holder, $changed->sceneElapsed, $changed->runningSince, $this->without($changed->queue, $target->id), $changed->paused, false), [new HandLowered($before->id, $target->id)]);
    }

    /**
     * Pauses the table: the scene in progress counts no time until it resumes. Pausing it again changes nothing.
     *
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function pause(string $id): Table
    {
        $before = $this->editable($id);
        if ($before->paused) {
            return $before;
        }

        $elapsed = $before->sceneTime(Millis::of($this->clock->now()));

        return $this->keep($before->with($before->players, $before->holder, $elapsed, null, $before->queue, true, false), [new SpotlightPaused($before->id)]);
    }

    /**
     * Resumes a paused table: the scene in progress counts time again. Resuming a table that is not paused changes
     * nothing.
     *
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function resume(string $id): Table
    {
        $before = $this->editable($id);
        if (!$before->paused) {
            return $before;
        }

        $since = null === $before->holder ? null : $this->clock->now();

        return $this->keep($before->with($before->players, $before->holder, $before->sceneElapsed, $since, $before->queue, false, false), [new SpotlightResumed($before->id)]);
    }

    /**
     * Seats a player in the last seat, with an empty count.
     *
     * @throws InvalidSpotlight  when the identifier is not one, or the table is full
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed, or the player is at it already
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function join(string $id, string $player): Table
    {
        $before = $this->editable($id);
        if ($before->player($player) instanceof PlayerShare) {
            throw SpotlightRefused::because(\sprintf('The player %s is at the table already.', $player));
        }

        $changed = $before->with([...$before->players, new PlayerShare($player)], $before->holder, $before->sceneElapsed, $before->runningSince, $before->queue, $before->paused, false);

        return $this->keep($changed, [new PlayerJoined($before->id, $player)]);
    }

    /**
     * Takes a player away from the table, with their count: their scene ends first when they hold it, and they leave the
     * queue.
     *
     * @throws SpotlightNotFound when no table or player has the identifier
     * @throws SpotlightRefused  when the table is closed, or the player is the last one
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function leave(string $id, string $player): Table
    {
        $before = $this->editable($id);
        $target = $before->player($player) ?? throw SpotlightNotFound::player($before->id, $player);
        if (1 === \count($before->players)) {
            throw SpotlightRefused::because('The last player of a table does not leave it: close the table.');
        }

        [$ended, $events] = $target->id === $before->holder ? $this->endScene($before, $this->clock->now()) : [$before, []];
        $players = array_values(array_filter($ended->players, static fn (PlayerShare $one): bool => $one->id !== $target->id));
        $changed = $ended->with($players, $ended->holder, $ended->sceneElapsed, $ended->runningSince, $this->without($ended->queue, $target->id), $ended->paused, false);

        return $this->keep($changed, [...$events, new PlayerLeft($before->id, $target->id)]);
    }

    /**
     * Closes the table: the scene in progress ends and is counted, no one waits any more, and the table changes no more.
     *
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     * @throws SpotlightConflict when the table changed since it was read
     */
    public function close(string $id): Table
    {
        $before = $this->editable($id);
        [$ended, $events] = $this->endScene($before, $this->clock->now());
        $players = array_map(static fn (PlayerShare $one): PlayerShare => $one->waiting(null), $ended->players);

        return $this->keep($ended->with($players, null, 0, null, [], $ended->paused, true), [...$events, new TableClosed($before->id)]);
    }

    /**
     * The spotlight now: for the game master as it is, for the table through `SpotlightView::toTableArray()`.
     *
     * @throws SpotlightNotFound when no table has the identifier
     */
    public function view(string $id): SpotlightView
    {
        $table = $this->table($id);
        $now = Millis::of($this->clock->now());
        $total = $table->total($now);
        $count = \count($table->players);
        $places = array_flip($table->queue);
        $players = [];
        foreach ($table->players as $player) {
            $held = $table->held($player, $now);
            $holding = $player->id === $table->holder;
            $place = $places[$player->id] ?? null;
            $players[] = new PlayerSpotlight(
                $player->id,
                $held,
                $player->scenes,
                0 === $total ? 0 : intdiv($held * 10_000, $total),
                $holding,
                null === $place ? null : $place + 1,
                null === $player->waitingSince ? null : Millis::between($player->waitingSince, $now),
                $holding ? 0 : (null === $player->lastSceneEndedAt ? null : Millis::between($player->lastSceneEndedAt, $now)),
                $table->policy->isBehind($held, $total, $count),
            );
        }

        return new SpotlightView($table->id, $table->holder, $table->paused, $table->closed, $table->visibility, $total, $table->closed ? null : $this->suggest($table), $table->queue, $players, $table->version);
    }

    /**
     * How the time was shared over the sessions of a campaign, one table each, closed or not, for the game master
     * alone. A player is measured over the sessions they sat at only, so an absence never lowers their share; a table
     * that counted no time is left out.
     *
     * @param iterable<Table> $tables at most `MAX_SESSIONS`, each once, as the application reads them for the campaign
     *
     * @throws InvalidSpotlight when a table comes twice, or there are too many
     */
    public function campaign(iterable $tables): CampaignView
    {
        $now = Millis::of($this->clock->now());
        $seen = [];
        $sessions = 0;
        $total = 0;
        $parts = [];

        foreach ($tables as $table) {
            if (isset($seen[$table->id])) {
                throw InvalidSpotlight::because(\sprintf('The table %s comes twice in the campaign.', $table->id));
            }

            $seen[$table->id] = $table->id;

            if (\count($seen) > self::MAX_SESSIONS) {
                throw InvalidSpotlight::because(\sprintf('A campaign is read over at most %d sessions.', self::MAX_SESSIONS));
            }

            $counted = $table->total($now);

            if (0 === $counted) {
                continue;
            }

            ++$sessions;
            $total += $counted;

            foreach ($table->players as $player) {
                $part = $parts[$player->id] ?? ['sessions' => 0, 'held' => 0, 'scenes' => 0, 'total' => 0, 'even' => 0];
                $parts[$player->id] = [
                    'sessions' => $part['sessions'] + 1,
                    'held' => $part['held'] + $table->held($player, $now),
                    'scenes' => $part['scenes'] + $player->scenes,
                    'total' => $part['total'] + $counted,
                    'even' => $part['even'] + intdiv($counted, \count($table->players)),
                ];
            }
        }

        $players = [];

        foreach ($parts as $player => $part) {
            $players[] = new PlayerCampaign($player, $part['sessions'], $part['held'], $part['scenes'], $part['total'], intdiv($part['held'] * 10_000, $part['total']), intdiv($part['even'] * 10_000, $part['total']));
        }

        return new CampaignView($sessions, $total, $players);
    }

    /**
     * The player who should have the scene next, or null when no one else can take it.
     */
    private function suggest(Table $table): ?string
    {
        if ([] !== $table->queue) {
            return $table->queue[0];
        }

        $best = null;
        foreach ($table->players as $player) {
            if ($player->id === $table->holder) {
                continue;
            }

            if (!$best instanceof PlayerShare || $this->before($player, $best)) {
                $best = $player;
            }
        }

        return $best?->id;
    }

    /**
     * Whether a player comes before another for the scene: less time held, or at equal time, no scene yet or a last
     * scene that ended earlier.
     */
    private function before(PlayerShare $one, PlayerShare $other): bool
    {
        if ($one->held !== $other->held) {
            return $one->held < $other->held;
        }

        if (!$other->lastSceneEndedAt instanceof DateTimeImmutable) {
            return false;
        }

        return !$one->lastSceneEndedAt instanceof DateTimeImmutable || Millis::of($one->lastSceneEndedAt) < Millis::of($other->lastSceneEndedAt);
    }

    private function giveTo(Table $before, string $player): Table
    {
        $now = $this->clock->now();
        [$ended, $events] = $this->endScene($before, $now);
        $players = array_map(static fn (PlayerShare $one): PlayerShare => $one->id === $player ? $one->given() : $one, $ended->players);
        $changed = $ended->with($players, $player, 0, $ended->paused ? null : $now, $this->without($ended->queue, $player), $ended->paused, false);

        return $this->keep($changed, [...$events, new SceneGiven($before->id, $player)]);
    }

    /**
     * The table with its scene ended and counted, and the event of it; the table as it is when no one holds the scene.
     *
     * @return array{Table, list<SpotlightEvent>}
     */
    private function endScene(Table $table, DateTimeImmutable $now): array
    {
        $holder = null === $table->holder ? null : $table->player($table->holder);
        if (!$holder instanceof PlayerShare) {
            return [$table, []];
        }

        $millis = $table->sceneTime(Millis::of($now));
        $changed = $table->withPlayer($holder->ended($millis, $now));

        return [$changed->with($changed->players, null, 0, null, $changed->queue, $changed->paused, false), [new SceneEnded($table->id, $holder->id, $millis)]];
    }

    /**
     * @throws SpotlightNotFound when no table has the identifier
     * @throws SpotlightRefused  when the table is closed
     */
    private function editable(string $id): Table
    {
        $table = $this->table($id);
        if ($table->closed) {
            throw SpotlightRefused::because(\sprintf('The table %s is closed.', $table->id));
        }

        return $table;
    }

    /**
     * @param list<SpotlightEvent> $events
     */
    private function keep(Table $table, array $events): Table
    {
        $kept = $this->store->save($table);
        $this->tell($events);

        return $kept;
    }

    /**
     * @param list<SpotlightEvent> $events
     */
    private function tell(array $events): void
    {
        foreach ($events as $event) {
            $this->observer?->notify($event);
        }
    }

    /**
     * @param list<string> $queue
     *
     * @return list<string>
     */
    private function without(array $queue, string $player): array
    {
        return array_values(array_filter($queue, static fn (string $one): bool => $one !== $player));
    }
}
