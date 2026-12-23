<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

/**
 * The situations the built-in tips are tagged with. A tag is a plain slug: an application tags its own tips with
 * these or with its own.
 */
final class Tag
{
    public const string QUIET_PLAYER = 'quiet-player';

    public const string DOMINANT_PLAYER = 'dominant-player';

    public const string NEW_PLAYER = 'new-player';

    public const string MISSING_PLAYER = 'missing-player';

    public const string DRAGGING_FIGHT = 'dragging-fight';

    public const string OFF_SCRIPT = 'off-script';

    public const string STALLED_INVESTIGATION = 'stalled-investigation';

    public const string LOW_ENERGY = 'low-energy';

    public const string RULES_DISPUTE = 'rules-dispute';

    public const string RUNNING_LATE = 'running-late';

    public const string DISCOMFORT = 'discomfort';

    public const string SHORT_ON_PREP = 'short-on-prep';

    public const string WRAP_UP = 'wrap-up';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::QUIET_PLAYER,
            self::DOMINANT_PLAYER,
            self::NEW_PLAYER,
            self::MISSING_PLAYER,
            self::DRAGGING_FIGHT,
            self::OFF_SCRIPT,
            self::STALLED_INVESTIGATION,
            self::LOW_ENERGY,
            self::RULES_DISPUTE,
            self::RUNNING_LATE,
            self::DISCOMFORT,
            self::SHORT_ON_PREP,
            self::WRAP_UP,
        ];
    }
}
