<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application\Contract;

use DateTimeImmutable;

/**
 * The digests of the secrets of the calendar addresses, one at most per member.
 */
interface FeedStore
{
    /**
     * Keeps the digest in place of the one the member had.
     */
    public function keep(string $member, string $digest, DateTimeImmutable $at): void;

    public function memberOf(string $digest): ?string;

    /**
     * When the member's address was given, or null when they have none.
     */
    public function givenAt(string $member): ?DateTimeImmutable;

    public function remove(string $member): void;
}
