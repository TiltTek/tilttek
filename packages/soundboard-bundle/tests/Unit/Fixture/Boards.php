<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit\Fixture;

/**
 * The soundboard of the table 7, as the bundle's configuration gives it: the game master `member:1`, who alone starts
 * the ambiences and the music, and `member:2`, who may play the short sounds; `member:3` sits at the table and only
 * listens. The crow is a hidden sound, and so is the last track of the tavern.
 */
final class Boards
{
    public const string TABLE = 'table:7';

    public const string GAME_MASTER = 'member:1';

    public const string PLAYER = 'member:2';

    public const string LISTENER = 'member:3';

    private function __construct()
    {
    }

    /**
     * @return array{game_master: string, players: list<string>, everyone: bool, limits: array{milliseconds: int, bytes: int}, effects: array<string, array{name: string, source: string, milliseconds: int, bytes: int, volume: int, emoji: ?string, hidden: bool}>, ambiences: array<string, array{name: string, loop: string, volume: int, layers: list<array{source: string, min_gap: int, max_gap: int, volume: int}>}>, playlists: array<string, array{name: string, mode: string, tracks: list<array{name: string, source: string, volume: int, fade_in: int, fade_out: int, hidden: bool}>}>}
     */
    public static function table(): array
    {
        return [
            'game_master' => self::GAME_MASTER,
            'players' => [self::PLAYER],
            'everyone' => false,
            'limits' => ['milliseconds' => 5_200, 'bytes' => 524_288],
            'effects' => [
                'roar' => ['name' => 'Dragon roars', 'source' => 'effects/roar.ogg', 'milliseconds' => 3_100, 'bytes' => 210_000, 'volume' => 80, 'emoji' => '🐉', 'hidden' => false],
                'whisper' => ['name' => 'The traitor whispers', 'source' => '/media/whisper.ogg', 'milliseconds' => 1_500, 'bytes' => 90_000, 'volume' => 100, 'emoji' => null, 'hidden' => true],
            ],
            'ambiences' => [
                'forest' => ['name' => 'Forest', 'loop' => 'loops/forest.ogg', 'volume' => 60, 'layers' => [
                    ['source' => 'layers/crow.ogg', 'min_gap' => 20, 'max_gap' => 90, 'volume' => 40],
                ]],
            ],
            'playlists' => [
                'tavern' => ['name' => 'Tavern', 'mode' => 'sequential', 'tracks' => [
                    ['name' => 'Jig', 'source' => 'https://cdn.example/jig.ogg', 'volume' => 70, 'fade_in' => 1_000, 'fade_out' => 2_000, 'hidden' => false],
                    ['name' => 'Ballad of the traitor', 'source' => 'music/ballad.ogg', 'volume' => 70, 'fade_in' => 0, 'fade_out' => 0, 'hidden' => true],
                ]],
                'battle' => ['name' => 'Battle', 'mode' => 'on-demand', 'tracks' => [
                    ['name' => 'Drums', 'source' => 'music/drums.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 500, 'hidden' => false],
                ]],
            ],
        ];
    }
}
