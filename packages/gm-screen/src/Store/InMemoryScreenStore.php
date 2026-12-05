<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Store;

use Override;
use Tilttek\GmScreen\Contract\ScreenStore;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Exception\ScreenConflict;
use Tilttek\GmScreen\Screen;

/**
 * The screens in memory, for tests: they last as long as the object.
 */
final class InMemoryScreenStore implements ScreenStore
{
    /** @var array<string, Screen> by identifier */
    private array $screens = [];

    #[Override]
    public function screen(string $id): ?Screen
    {
        return $this->screens[$id] ?? null;
    }

    #[Override]
    public function save(Screen $screen): Screen
    {
        if ($screen->version !== ($this->screens[$screen->id]->version ?? 0)) {
            throw ScreenConflict::changed($screen->id);
        }

        return $this->screens[$screen->id] = $screen->withVersion($screen->version + 1);
    }

    #[Override]
    public function delete(Screen $screen): void
    {
        if ($screen->version !== ($this->screens[$screen->id]->version ?? null)) {
            throw ScreenConflict::changed($screen->id);
        }

        unset($this->screens[$screen->id]);
    }

    #[Override]
    public function screensOf(string $campaign, int $limit): iterable
    {
        if ($limit < 1) {
            throw InvalidScreen::because('A store reads at least one screen at once.');
        }

        $screens = array_filter($this->screens, static fn (Screen $screen): bool => $screen->campaign === $campaign);
        ksort($screens);

        return \array_slice(array_values($screens), 0, $limit);
    }
}
