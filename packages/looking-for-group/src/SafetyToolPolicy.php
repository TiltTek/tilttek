<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Tilttek\LookingForGroup\Exception\SafetyToolRequired;

/**
 * Whether the site asks each table to name a safety tool of tilttek/table-safety, as StartPlaying shows one on every
 * table. A post of players runs no table: the policy never applies to it.
 */
enum SafetyToolPolicy: string
{
    /** A table names its tools or not; nothing is said either way. */
    case Optional = 'optional';

    /** A table without a tool is posted, and the form suggests one: the default. */
    case Recommended = 'recommended';

    /** A table without a tool is refused. */
    case Required = 'required';

    /**
     * Whether the form should suggest a tool to this post before it is posted.
     */
    public function suggests(TableDetails $details): bool
    {
        return self::Optional !== $this && self::namesNone($details);
    }

    /**
     * @throws SafetyToolRequired when the site requires a tool and this table names none
     */
    public function expect(TableDetails $details): void
    {
        if (self::Required === $this && self::namesNone($details)) {
            throw SafetyToolRequired::onTables();
        }
    }

    private static function namesNone(TableDetails $details): bool
    {
        return PostKind::Table === $details->kind && [] === $details->safetyTools;
    }
}
