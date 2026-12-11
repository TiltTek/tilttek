<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

use Tilttek\InCharacterMail\Exception\InvalidMail;
use Tilttek\InCharacterMail\Internal\Guard;

/**
 * A campaign whose characters write to each other between sessions: its game master, the day the story has reached,
 * and how many days of the campaign a letter takes to arrive.
 */
final readonly class Campaign
{
    public const int MAX_TITLE_BYTES = 200;

    /** Far enough either way for any calendar, near enough that a day plus a delivery never overflows. */
    public const int MAX_DAY = 100_000_000;

    public const int MAX_DELIVERY_DAYS = 365;

    /**
     * @param int $today        the day the story has reached, counted in days of the campaign: the number of a
     *                          tilttek/fantasy-calendar day, or any count the table keeps
     * @param int $deliveryDays how many days of the campaign a letter takes to arrive; 0 delivers on the day it is written
     * @param int $revision     how many times the store has saved it: 0 for a campaign not kept yet
     *
     * @throws InvalidMail when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $gameMaster,
        public string $title,
        public int $today = 0,
        public int $deliveryDays = 3,
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a campaign');
        Guard::identifier($gameMaster, 'a game master');
        Guard::text($title, self::MAX_TITLE_BYTES, 'The title of a campaign');
        Guard::range($today, -self::MAX_DAY, self::MAX_DAY, 'The day of a campaign');
        Guard::range($deliveryDays, 0, self::MAX_DELIVERY_DAYS, 'The days a letter takes to arrive');
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a campaign');
    }

    /** The campaign kept for the first time, or moved on to another day, one revision on. */
    public function savedOn(int $today): self
    {
        return new self($this->id, $this->gameMaster, $this->title, $today, $this->deliveryDays, $this->revision + 1);
    }
}
