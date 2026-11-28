<?php

declare(strict_types=1);

namespace Tilttek\Stickers\Exception;

use RuntimeException;

/**
 * A placement the rules refuse: a sticker the holder does not own, retired or unknown, a surface that is not theirs, a
 * limit of the site reached, or a placement that is not theirs to move or remove.
 */
final class StickerRefused extends RuntimeException implements StickersException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    /**
     * The surface already holds the most placements the site allows.
     */
    public static function surfaceFull(int $perSurface): self
    {
        return new self(\sprintf('A surface holds at most %d stickers on this site.', $perSurface));
    }

    /**
     * The holder already made the most placements the site allows.
     */
    public static function holderFull(int $perHolder): self
    {
        return new self(\sprintf('A holder places at most %d stickers on this site.', $perHolder));
    }
}
