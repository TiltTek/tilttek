<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Internal;

use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\SamePot;

/**
 * @internal one name for all those a member declared to be the same pot, through as many renames as there were
 */
final class PotNames
{
    /** @var array<string, string> from the key of a paint to another key of the same pot, closer to the one kept */
    private array $next = [];

    /**
     * @param list<SamePot> $declared
     */
    public function __construct(array $declared)
    {
        foreach ($declared as $same) {
            $kept = $this->of($same->paint);
            $other = $this->of($same->other);

            if ($kept !== $other) {
                $this->next[$other] = $kept;
            }
        }
    }

    /** The key kept for the pot of the paint: its own when the member declared nothing of it. */
    public function of(Paint $paint): string
    {
        $key = $paint->key;

        while (isset($this->next[$key])) {
            $next = $this->next[$key];
            // Halves the path at each reading, so that a long chain of renames stays quick to follow.
            $this->next[$key] = $this->next[$next] ?? $next;
            $key = $next;
        }

        return $key;
    }
}
