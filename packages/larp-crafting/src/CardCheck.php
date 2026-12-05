<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

/**
 * What the staff learns of an item card: genuine, genuine but expired, or not one the game signed.
 */
enum CardCheck: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case Invalid = 'invalid';

    public function isValid(): bool
    {
        return self::Valid === $this;
    }
}
