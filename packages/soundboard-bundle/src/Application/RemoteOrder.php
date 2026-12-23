<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Phil\Ddd\Exception\InvalidValue;
use Tilttek\Soundboard\Channel;
use Tilttek\Soundboard\Playlist;

/**
 * One press of a button of the remote control, read from the fields of its form: `action`, then `key` for what it
 * names, `track` for a track of a playlist, and `channel` for the channel a stop silences, all of them when empty.
 */
final readonly class RemoteOrder
{
    private function __construct(
        public RemoteAction $action,
        public string $key = '',
        public int $track = 0,
        public ?Channel $channel = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     *
     * @throws InvalidValue when a field the action needs is missing or out of its shape
     */
    public static function fromForm(array $fields): self
    {
        $action = RemoteAction::tryFrom(self::text($fields, 'action')) ?? throw InvalidValue::because('The action of the remote control is effect, ambience, playlist, track or stop.');

        if (RemoteAction::Stop === $action) {
            $channel = self::text($fields, 'channel');

            return new self($action, channel: '' === $channel ? null : (Channel::tryFrom($channel) ?? throw InvalidValue::because('A stop silences the music, the ambience, the effects or every channel.')));
        }

        $key = self::text($fields, 'key');
        if ('' === $key) {
            throw InvalidValue::because(\sprintf('The %s action names what it plays.', $action->value));
        }

        if (RemoteAction::Track !== $action) {
            return new self($action, $key);
        }

        $track = filter_var(self::text($fields, 'track'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => Playlist::MAX_TRACKS - 1]]);
        if (!\is_int($track)) {
            throw InvalidValue::because(\sprintf('A track is counted from 0 to %d.', Playlist::MAX_TRACKS - 1));
        }

        return new self($action, $key, $track);
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    private static function text(array $fields, string $name): string
    {
        $value = $fields[$name] ?? '';

        return \is_string($value) ? $value : throw InvalidValue::because(\sprintf('The field %s of the remote control is a text.', $name));
    }
}
