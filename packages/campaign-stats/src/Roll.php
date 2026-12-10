<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * One die rolled at the table, by a player, with its natural result.
 */
final readonly class Roll
{
    public const int MAX_FACES = 1_000;

    public string $player;

    public int $faces;

    public int $result;

    public function __construct(string $player, int $faces, int $result)
    {
        $this->player = Guard::identifier($player, 'The player of a roll');
        $this->faces = Guard::between($faces, 2, self::MAX_FACES, 'The faces of a die');
        $this->result = Guard::between($result, 1, $faces, 'The result of a d'.$faces);
    }
}
