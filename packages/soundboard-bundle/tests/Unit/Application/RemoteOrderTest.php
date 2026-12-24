<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Application;

use Phil\Ddd\Exception\InvalidValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Channel;
use Tilttek\SoundboardBundle\Application\RemoteAction;
use Tilttek\SoundboardBundle\Application\RemoteOrder;

#[CoversClass(RemoteOrder::class)]
final class RemoteOrderTest extends TestCase
{
    public function testThePressesOfTheButtons(): void
    {
        $effect = RemoteOrder::fromForm(['action' => 'effect', 'key' => 'roar', 'track' => '4', 'channel' => 'music', '_token' => 'x']);
        self::assertSame([RemoteAction::Effect, 'roar', 0, null], [$effect->action, $effect->key, $effect->track, $effect->channel]);

        $ambience = RemoteOrder::fromForm(['action' => 'ambience', 'key' => 'forest']);
        self::assertSame([RemoteAction::Ambience, 'forest', 0, null], [$ambience->action, $ambience->key, $ambience->track, $ambience->channel]);

        $playlist = RemoteOrder::fromForm(['action' => 'playlist', 'key' => 'tavern']);
        self::assertSame(RemoteAction::Playlist, $playlist->action);

        $track = RemoteOrder::fromForm(['action' => 'track', 'key' => 'tavern', 'track' => '199']);
        self::assertSame([RemoteAction::Track, 'tavern', 199], [$track->action, $track->key, $track->track]);
        self::assertSame(0, RemoteOrder::fromForm(['action' => 'track', 'key' => 'tavern', 'track' => '0'])->track);

        $stop = RemoteOrder::fromForm(['action' => 'stop', 'key' => 'ignored', 'channel' => 'ambience']);
        self::assertSame([RemoteAction::Stop, '', 0, Channel::Ambience], [$stop->action, $stop->key, $stop->track, $stop->channel]);
        self::assertNull(RemoteOrder::fromForm(['action' => 'stop'])->channel);
        self::assertNull(RemoteOrder::fromForm(['action' => 'stop', 'channel' => ''])->channel);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        $action = 'The action of the remote control is effect, ambience, playlist, track or stop.';
        $track = 'A track is counted from 0 to 199.';

        yield 'no action' => [[], $action];
        yield 'unknown action' => [['action' => 'roll'], $action];
        yield 'action in capitals' => [['action' => 'Effect', 'key' => 'roar'], $action];
        yield 'action as a list' => [['action' => ['effect']], 'The field action of the remote control is a text.'];
        yield 'no key' => [['action' => 'effect'], 'The effect action names what it plays.'];
        yield 'empty key' => [['action' => 'playlist', 'key' => ''], 'The playlist action names what it plays.'];
        yield 'key as a list' => [['action' => 'ambience', 'key' => ['forest']], 'The field key of the remote control is a text.'];
        yield 'no track' => [['action' => 'track', 'key' => 'tavern'], $track];
        yield 'negative track' => [['action' => 'track', 'key' => 'tavern', 'track' => '-1'], $track];
        yield 'track past the last' => [['action' => 'track', 'key' => 'tavern', 'track' => '200'], $track];
        yield 'track not a number' => [['action' => 'track', 'key' => 'tavern', 'track' => '1.5'], $track];
        yield 'unknown channel' => [['action' => 'stop', 'channel' => 'voice'], 'A stop silences the music, the ambience, the effects or every channel.'];
        yield 'channel as a number' => [['action' => 'stop', 'channel' => 3], 'The field channel of the remote control is a text.'];
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    #[DataProvider('invalid')]
    public function testAFormOutOfItsShape(array $fields, string $message): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessageIs($message);

        RemoteOrder::fromForm($fields);
    }
}
