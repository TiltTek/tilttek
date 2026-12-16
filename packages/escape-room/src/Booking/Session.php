<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoom\Booking;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\EscapeRoom\Exception\InvalidRoom;
use Tilttek\EscapeRoom\Room;

/**
 * A session of a room: when it starts and ends, and how its seats are sold.
 */
final readonly class Session
{
    public DateTimeImmutable $startsAt;

    public DateTimeImmutable $endsAt;

    /**
     * @param string $id   the session's identifier in the application's reservations
     * @param string $room the identifier of the room
     *
     * @throws InvalidRoom when an identifier is empty, or the session does not end after it starts
     */
    public function __construct(
        public string $id,
        public string $room,
        DateTimeImmutable $startsAt,
        DateTimeImmutable $endsAt,
        public SessionMode $mode = SessionMode::Either,
    ) {
        if ('' === $id || '' === $room) {
            throw InvalidRoom::because('A session names itself and its room.');
        }

        if ($endsAt->getTimestamp() <= $startsAt->getTimestamp()) {
            throw InvalidRoom::because(\sprintf('The session "%s" ends after it starts.', $id));
        }

        $this->startsAt = $startsAt->setTimezone(new DateTimeZone('UTC'));
        $this->endsAt = $endsAt->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * Whether two sessions of the room need it at the same time: each holds the room from its start until the staff
     * has set it again after its end. Sessions of other rooms never clash.
     *
     * @throws InvalidRoom when the room is not the one of this session
     */
    public function clashesWith(self $other, Room $room): bool
    {
        if ($room->id !== $this->room) {
            throw InvalidRoom::because(\sprintf('The session "%s" is one of the room "%s", not "%s".', $this->id, $this->room, $room->id));
        }

        if ($other->room !== $this->room || $other->id === $this->id) {
            return false;
        }

        return $this->startsAt->getTimestamp() < $other->endsAt->getTimestamp() + $room->resetSeconds
            && $other->startsAt->getTimestamp() < $this->endsAt->getTimestamp() + $room->resetSeconds;
    }
}
