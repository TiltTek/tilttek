<?php

declare(strict_types=1);

/*
 * The fuzz target of what a form of the remote control hands the bundle, run by `phil-dev fuzz`: the input is split on
 * new lines into the fields action, key, track and channel. Any input gives an order or InvalidValue, never another
 * error; an order names what it plays, and a track is one a playlist can hold.
 */
use Phil\Ddd\Exception\InvalidValue;
use Tilttek\Soundboard\Playlist;
use Tilttek\SoundboardBundle\Application\RemoteAction;
use Tilttek\SoundboardBundle\Application\RemoteOrder;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    [$action, $key, $track, $channel] = explode("\n", $input, 4) + ['', '', '', ''];

    try {
        $order = RemoteOrder::fromForm(['action' => $action, 'key' => $key, 'track' => $track, 'channel' => $channel]);
    } catch (InvalidValue) {
        return;
    }

    if (RemoteAction::Stop !== $order->action && '' === $order->key) {
        throw new LogicException('An order that plays something does not name it.');
    }

    if ($order->track < 0 || $order->track >= Playlist::MAX_TRACKS) {
        throw new LogicException('An order names a track no playlist holds.');
    }
});
$config->setMaxLen(120);
