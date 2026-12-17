<?php

declare(strict_types=1);

namespace Tilttek\SecretRolls;

/**
 * Who sees a roll before it is revealed, as the roll modes of Foundry VTT name them. Every mode commits the roll to the
 * scene's journal the same way, so that each is verified and revealed alike; a public roll is revealed at once.
 */
enum RollMode: string
{
    /** Everyone at the table, at once: `/publicroll`. */
    case Public = 'public';

    /** The game master and whoever rolled: `/gmroll`. */
    case GameMaster = 'gm';

    /** No one, the game master included, until it is revealed: `/blindroll`. */
    case Blind = 'blind';

    /** Whoever rolled, alone: `/selfroll`. */
    case SelfOnly = 'self';

    /**
     * The mode a chat command names, its short forms included; null for a command that names none, such as `/roll`,
     * which rolls in the table's default mode.
     */
    public static function fromCommand(string $command): ?self
    {
        return match (strtolower(trim($command))) {
            '/publicroll', '/pr' => self::Public,
            '/gmroll', '/gmr' => self::GameMaster,
            '/blindroll', '/broll', '/br' => self::Blind,
            '/selfroll', '/sr' => self::SelfOnly,
            default => null,
        };
    }

    public function command(): string
    {
        return match ($this) {
            self::Public => '/publicroll',
            self::GameMaster => '/gmroll',
            self::Blind => '/blindroll',
            self::SelfOnly => '/selfroll',
        };
    }

    /**
     * Whether a person sees the roll before it is revealed; after the reveal, everyone does.
     */
    public function shows(bool $gameMaster, bool $roller): bool
    {
        return match ($this) {
            self::Public => true,
            self::GameMaster => $gameMaster || $roller,
            self::Blind => false,
            self::SelfOnly => $roller,
        };
    }
}
