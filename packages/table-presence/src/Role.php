<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

/**
 * A member's part at the table. The game master and their assistants lead it: they see the members whose presence is
 * shown to the leads only.
 */
enum Role: string
{
    case GameMaster = 'game-master';
    case Assistant = 'assistant';
    case Player = 'player';
    case Observer = 'observer';

    /**
     * Whether the member leads the table: the game master or an assistant.
     */
    public function leads(): bool
    {
        return self::GameMaster === $this || self::Assistant === $this;
    }
}
