<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

use DateTimeImmutable;
use Tilttek\TablePresence\Exception\InvalidPresence;
use Tilttek\TablePresence\Internal\Identifier;

/**
 * One connection of a member — a tab, a device — and when its last heartbeat came. Its identifier is opaque and chosen
 * by the application; it never holds an address or a device name.
 */
final readonly class Connection
{
    /**
     * @throws InvalidPresence when the identifier is not one
     */
    public function __construct(
        public string $id,
        public DateTimeImmutable $lastSeen,
    ) {
        Identifier::check($id, 'a connection');
    }
}
