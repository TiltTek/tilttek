<?php

declare(strict_types=1);

namespace Tilttek\Generator\Engine;

/**
 * The memory PHP has taken since the meter was started, by one result or by a whole draw, without what the engine keeps
 * from one draw to the next.
 *
 * @internal
 */
final class MemoryMeter
{
    private int $start;

    /**
     * @param ?self $whole the meter of the draw a result belongs to
     */
    public function __construct(private readonly ?self $whole = null)
    {
        $this->start = memory_get_usage();
    }

    public function grown(): int
    {
        return memory_get_usage() - $this->start;
    }

    /**
     * Leaves bytes out of the measure — out of the draw's too —, or counts them again when negative.
     */
    public function leaveOut(int $bytes): void
    {
        $this->start += $bytes;
        $this->whole?->leaveOut($bytes);
    }
}
