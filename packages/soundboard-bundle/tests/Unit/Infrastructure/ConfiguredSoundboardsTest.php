<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Infrastructure;

use Phil\Ddd\Exception\InvalidValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;

#[CoversClass(ConfiguredSoundboards::class)]
final class ConfiguredSoundboardsTest extends TestCase
{
    public function testEveryValueOfTheConfiguration(): void
    {
        $soundboards = new ConfiguredSoundboards([Boards::TABLE => Boards::table()]);
        $soundboard = $soundboards->forTable(Boards::TABLE);

        self::assertNotNull($soundboard);
        self::assertNull($soundboards->forTable('table:8'));
        self::assertNull(new ConfiguredSoundboards()->forTable(Boards::TABLE));

        $board = $soundboard->board;
        self::assertSame(Boards::GAME_MASTER, $board->policy->gameMaster);
        self::assertSame([Boards::PLAYER], $board->policy->players);
        self::assertFalse($board->policy->everyone);
        self::assertSame([5_200, 524_288], [$board->limits->milliseconds, $board->limits->bytes]);

        [$roar, $whisper] = $board->effects();
        self::assertSame(['roar', 'Dragon roars', 'effects/roar.ogg', 3_100, 210_000, 80, '🐉', false], [$roar->key, $roar->name, $roar->source, $roar->milliseconds, $roar->bytes, $roar->volume->percent, $roar->emoji, $roar->hidden]);
        self::assertSame(['whisper', null, true], [$whisper->key, $whisper->emoji, $whisper->hidden]);

        $forest = $soundboard->ambiences['forest'];
        self::assertSame(['Forest', 'loops/forest.ogg', 60], [$forest->name, $forest->loop, $forest->loopVolume->percent]);
        self::assertSame(['layers/crow.ogg', 20, 90, 40], [$forest->layers[0]->source, $forest->layers[0]->minGap, $forest->layers[0]->maxGap, $forest->layers[0]->volume->percent]);

        $tavern = $soundboard->playlists['tavern'];
        self::assertSame(['Tavern', PlaybackMode::Sequential], [$tavern->name, $tavern->mode]);
        [$jig, $ballad] = $tavern->tracks;
        self::assertSame(['Jig', 'https://cdn.example/jig.ogg', 70, 1_000, 2_000, false], [$jig->name, $jig->source, $jig->volume->percent, $jig->fadeIn, $jig->fadeOut, $jig->hidden]);
        self::assertTrue($ballad->hidden);
        self::assertSame(PlaybackMode::OnDemand, $soundboard->playlists['battle']->mode);
    }

    public function testEveryoneAtTheTableMayPlay(): void
    {
        $soundboard = new ConfiguredSoundboards(['table:1' => ['everyone' => true] + Boards::table()])->forTable('table:1');

        self::assertNotNull($soundboard);
        self::assertTrue($soundboard->hasRemote(Boards::LISTENER));
    }

    public function testASoundOutOfTheLimits(): void
    {
        $this->expectException(InvalidSound::class);
        $this->expectExceptionMessageIs('The sound "roar" lasts 3100 milliseconds, more than the 3000 allowed.');

        new ConfiguredSoundboards([Boards::TABLE => ['limits' => ['milliseconds' => 3_000, 'bytes' => 524_288]] + Boards::table()]);
    }

    public function testAKeyOutOfItsShape(): void
    {
        $table = Boards::table();
        $table['ambiences'] = ['Forest' => $table['ambiences']['forest']];

        $this->expectException(InvalidValue::class);

        new ConfiguredSoundboards([Boards::TABLE => $table]);
    }
}
