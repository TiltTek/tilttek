<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit\Fixture;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Registrations;

/**
 * The contest of the tests: the spring masquerade, open in March and April, whose beginners take two entries, whose
 * masters have three minutes on stage, and whose groups take any number of entries and four minutes on stage.
 */
final class Masquerade
{
    private function __construct()
    {
    }

    public static function contest(int $entriesPerPerson = 1, int $changeover = 30): Contest
    {
        return new Contest(
            'spring',
            'Spring masquerade',
            [
                new Division('beginner', 'Beginner', capacity: 2),
                new Division('master', 'Master', maxStageSeconds: 180),
                new Division('group', 'Group', maxStageSeconds: 240),
            ],
            self::at('2027-03-01 09:00'),
            self::at('2027-05-01 00:00'),
            $entriesPerPerson,
            $changeover,
        );
    }

    public static function at(string $instant): DateTimeImmutable
    {
        return new DateTimeImmutable($instant, new DateTimeZone('America/Toronto'));
    }

    public static function open(): DateTimeImmutable
    {
        return self::at('2027-04-01 12:00');
    }

    /**
     * Five entries: two beginners, two masters, one group.
     */
    public static function registrations(): Registrations
    {
        return Registrations::of(self::contest())
            ->register(self::entry('b1', 'beginner', 'u1')->withStageSeconds(60), self::open())
            ->register(self::entry('b2', 'beginner', 'u2')->withStageSeconds(90), self::open())
            ->register(self::entry('m1', 'master', 'u3')->withStageSeconds(180), self::open())
            ->register(self::entry('m2', 'master', 'u4')->withStageSeconds(120), self::open())
            ->register(Entry::of('g1', 'group', ['u5', 'u6', 'u7'], 'Fellowship', 'The Lord of the Rings')->withStageSeconds(150), self::open());
    }

    public static function entry(string $id, string $division, string $person): Entry
    {
        return Entry::of($id, $division, [$person], 'Character '.$id, 'Work '.$id);
    }
}
