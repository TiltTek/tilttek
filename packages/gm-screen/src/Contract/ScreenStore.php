<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Contract;

use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Exception\ScreenConflict;
use Tilttek\GmScreen\Screen;

/**
 * Keeps the screens, each at a version.
 */
interface ScreenStore
{
    /**
     * The screen, or null when none has the identifier.
     */
    public function screen(string $id): ?Screen;

    /**
     * Keeps the screen at the next version, and returns it. A screen at version 0 is new; any other is kept only when
     * the store holds it at that version.
     *
     * @throws ScreenConflict when the screen is new and the store has one of its identifier, or the store holds it at
     *                        another version; nothing is kept
     */
    public function save(Screen $screen): Screen;

    /**
     * Forgets the screen, when the store holds it at its version.
     *
     * @throws ScreenConflict when the store holds it at another version, or not at all; nothing is forgotten
     */
    public function delete(Screen $screen): void;

    /**
     * The screens of a campaign, by identifier; at most the limit.
     *
     * @param int $limit 1 or more
     *
     * @return iterable<Screen>
     *
     * @throws InvalidScreen when the limit is below 1
     */
    public function screensOf(string $campaign, int $limit): iterable;
}
