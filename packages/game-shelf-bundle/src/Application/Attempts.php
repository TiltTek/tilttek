<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameShelf\Exception\ShelfConflict;

/**
 * Makes a change again when the shelf changed meanwhile: a member who works in two windows gets an answer
 * in both. The library raises its events only once the shelf is kept, so that none is raised twice.
 *
 * @internal
 */
final class Attempts
{
    private const int MOST = 5;

    private function __construct()
    {
    }

    /**
     * @template T
     *
     * @param callable(): T $change reads the shelf anew each time it is called
     *
     * @return T
     *
     * @throws ShelfConflict when the shelf changed under each attempt
     */
    public static function run(callable $change): mixed
    {
        for ($attempt = 1; true; ++$attempt) {
            try {
                return $change();
            } catch (ShelfConflict $conflict) {
                if (self::MOST === $attempt) {
                    throw $conflict;
                }
            }
        }
    }
}
