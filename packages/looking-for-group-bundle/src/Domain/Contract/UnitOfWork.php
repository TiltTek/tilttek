<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain\Contract;

use Closure;

/**
 * Writes that hold together or not at all: a listing with its details, a response with its message.
 */
interface UnitOfWork
{
    /**
     * Runs the writes; when they throw, undoes them and lets the exception through.
     *
     * @template T
     *
     * @param Closure(): T $writes
     *
     * @return T
     */
    public function run(Closure $writes): mixed;
}
