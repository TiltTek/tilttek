<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Phil\Resource\ResourceReference;
use Random\Randomizer;
use Tilttek\SoundboardBundle\Application\Contract\CuePublisher;
use Tilttek\SoundboardBundle\Application\Contract\SourceUrls;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;
use Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository;
use Tilttek\SoundboardBundle\Domain\Exception\RemoteRefused;
use Tilttek\SoundboardBundle\Domain\Exception\UnknownSound;
use Tilttek\SoundboardBundle\Domain\Soundboard;

/**
 * The remote control of a table: who may press what, and the cue each press pushes to the players.
 *
 * The listener is always the one the application's `TableAccess` names for the current viewer, never one the request
 * names, so that a player cannot press a button as the game master.
 */
final readonly class SoundboardRemote
{
    public function __construct(
        private SoundboardRepository $soundboards,
        private TableAccess $access,
        private CuePublisher $publisher,
        private SourceUrls $urls,
        private Randomizer $randomizer = new Randomizer(),
    ) {
    }

    /**
     * The current viewer at the table, or null when they may not listen to it or it has no soundboard.
     */
    public function seat(ResourceReference $table): ?Seat
    {
        try {
            return $this->requireSeat($table);
        } catch (RemoteRefused|UnknownSound) {
            return null;
        }
    }

    /**
     * @throws RemoteRefused when the current viewer may not listen to the table
     * @throws UnknownSound  when the table has no soundboard
     */
    public function requireSeat(ResourceReference $table): Seat
    {
        $listener = $this->access->listener($table) ?? throw RemoteRefused::notAtTable();

        return new Seat($table, $listener, $this->soundboards->forTable($table->toString()) ?? throw UnknownSound::table($table->toString()));
    }

    /**
     * @throws RemoteRefused when the current viewer may not listen to the table, or may not press that button
     * @throws UnknownSound  when the table has no soundboard, or it holds nothing of that key
     */
    public function press(ResourceReference $table, RemoteOrder $order): PlayerCue
    {
        $seat = $this->requireSeat($table);
        $player = $seat->listener;
        $soundboard = $seat->soundboard;

        $cue = match ($order->action) {
            RemoteAction::Effect => PlayerCue::effect($order->key, $soundboard->effect($order->key, $player), $this->urls),
            RemoteAction::Ambience => PlayerCue::ambience($order->key, $soundboard->ambience($order->key, $player), $this->urls),
            RemoteAction::Playlist => PlayerCue::playlist($order->key, $soundboard->playlist($order->key, $player), $this->urls, $this->randomizer),
            RemoteAction::Track => PlayerCue::track($order->key, $order->track, $soundboard->track($order->key, $order->track, $player), $this->urls),
            RemoteAction::Stop => $this->stop($soundboard, $player, $order),
        };
        $this->publisher->publish($table, $cue);

        return $cue;
    }

    private function stop(Soundboard $soundboard, string $player, RemoteOrder $order): PlayerCue
    {
        $soundboard->assertGameMaster($player);

        return PlayerCue::stop($order->channel);
    }
}
