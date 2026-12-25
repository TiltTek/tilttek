<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Relationship;

#[CoversClass(Relationship::class)]
final class RelationshipTest extends TestCase
{
    public function testALinkBeginsWithItsFirstAttitude(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $link = Relationship::begin('wren-ash', 'campaign-7', 'wren', 'ash', Direction::OneWay, $first, ['old-pact', 'old-pact']);

        self::assertSame('wren-ash', $link->id);
        self::assertSame('campaign-7', $link->campaign);
        self::assertSame('wren', $link->from);
        self::assertSame('ash', $link->to);
        self::assertSame(Direction::OneWay, $link->direction);
        self::assertSame(['old-pact'], $link->secrets);
        self::assertSame([$first], $link->history);
        self::assertSame($first->attitude, $link->attitude());
        self::assertSame($first->at, $link->since());
        self::assertSame($first->at, $link->changedAt());
        self::assertSame([], Relationship::begin('r', 'c', 'a', 'b', Direction::Mutual, $first)->secrets);
    }

    public function testALinkJoinsTwoDifferentParties(): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A relationship joins two different parties.');
        Relationship::begin('r', 'c', 'wren', 'wren', Direction::OneWay, $this->change('friend', 1, '2026-10-01 19:00'));
    }

    public function testALinkChecksItsIdentifiers(): void
    {
        $first = $this->change('friend', 1, '2026-10-01 19:00');

        foreach ([
            'a relationship' => static fn (): Relationship => Relationship::begin('r 1', 'c', 'a', 'b', Direction::OneWay, $first),
            'a campaign' => static fn (): Relationship => Relationship::begin('r', 'c 1', 'a', 'b', Direction::OneWay, $first),
            'a party' => static fn (): Relationship => Relationship::begin('r', 'c', 'a 1', 'b', Direction::OneWay, $first),
            'a secret' => static fn (): Relationship => Relationship::begin('r', 'c', 'a', 'b', Direction::OneWay, $first, ['s 1']),
        ] as $what => $make) {
            try {
                $make();
                self::fail($what);
            } catch (InvalidRelationship $refused) {
                self::assertStringStartsWith('The identifier of '.$what.' is', $refused->getMessage());
            }
        }

        $this->expectExceptionMessageIsOrContains('The identifier of a party is');
        Relationship::begin('r', 'c', 'a', 'b 1', Direction::OneWay, $first);
    }

    public function testALinkTakesSixteenSecretsAtMost(): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A relationship names 16 secrets at most.');
        Relationship::begin('r', 'c', 'a', 'b', Direction::OneWay, $this->change('friend', 1, '2026-10-01 19:00'), array_map(static fn (int $n): string => 's'.$n, range(1, 17)));
    }

    public function testTheHistoryKeepsEveryAttitudeInOrder(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $second = $this->change('rival', -1, '2026-11-05 21:00');
        $third = $this->change('owes-a-debt', 1, '2026-11-05 21:00');
        $link = Relationship::begin('r', 'c', 'wren', 'ash', Direction::OneWay, $first, ['s']);
        $changed = $link->changed($second)->changed($third);

        self::assertSame([$first], $link->history);
        self::assertSame([$first, $second, $third], $changed->history);
        self::assertSame($third->attitude, $changed->attitude());
        self::assertSame($first->at, $changed->since());
        self::assertSame($third->at, $changed->changedAt());
        self::assertSame(['r', 'c', 'wren', 'ash', Direction::OneWay, ['s']], [$changed->id, $changed->campaign, $changed->from, $changed->to, $changed->direction, $changed->secrets]);
    }

    public function testAnAttitudeIsReadAtAMoment(): void
    {
        $link = Relationship::begin('r', 'c', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'))
            ->changed($this->change('rival', -1, '2026-11-05 21:00'));

        self::assertNull($link->attitudeAt(new DateTimeImmutable('2026-10-01 18:59 UTC')));
        self::assertSame('friend', $link->attitudeAt(new DateTimeImmutable('2026-10-01 19:00 UTC'))?->label);
        self::assertSame('friend', $link->attitudeAt(new DateTimeImmutable('2026-11-05 20:59 UTC'))?->label);
        self::assertSame('rival', $link->attitudeAt(new DateTimeImmutable('2026-11-05 21:00 UTC'))?->label);
        self::assertSame('rival', $link->attitudeAt(new DateTimeImmutable('2027-01-01 00:00 UTC'))?->label);
    }

    public function testAChangeIsNotDatedBeforeTheLastOne(): void
    {
        $link = Relationship::begin('r', 'c', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));

        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A change is dated at or after the change before it.');
        $link->changed($this->change('rival', -1, '2026-10-01 18:59'));
    }

    public function testTheHistoryKeepsFiveHundredChangesAtMost(): void
    {
        $link = Relationship::begin('r', 'c', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));
        $change = $this->change('rival', -1, '2026-11-05 21:00');

        for ($kept = 1; $kept < 500; ++$kept) {
            $link = $link->changed($change);
        }

        self::assertCount(500, $link->history);

        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A relationship keeps 500 changes at most.');
        $link->changed($change);
    }

    public function testALinkKnowsItsEnds(): void
    {
        $oneWay = Relationship::begin('r', 'c', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));
        $mutual = Relationship::begin('m', 'c', 'wren', 'ash', Direction::Mutual, $this->change('sibling', 3, '2026-10-01 19:00'));

        self::assertTrue($oneWay->involves('wren'));
        self::assertTrue($oneWay->involves('ash'));
        self::assertFalse($oneWay->involves('bo'));
        self::assertSame('ash', $oneWay->otherEnd('wren'));
        self::assertSame('wren', $oneWay->otherEnd('ash'));
        self::assertNull($oneWay->otherEnd('bo'));

        self::assertTrue($oneWay->isFeltBy('wren', 'ash'));
        self::assertFalse($oneWay->isFeltBy('ash', 'wren'));
        self::assertFalse($oneWay->isFeltBy('wren', 'bo'));
        self::assertTrue($mutual->isFeltBy('wren', 'ash'));
        self::assertTrue($mutual->isFeltBy('ash', 'wren'));
        self::assertFalse($mutual->isFeltBy('ash', 'bo'));
        self::assertFalse($mutual->isFeltBy('bo', 'wren'));
        self::assertSame('one-way', Direction::OneWay->value);
        self::assertSame('mutual', Direction::Mutual->value);
    }

    public function testAKeptLinkIsReadBackWithItsWholeHistory(): void
    {
        $change = $this->change('friend', 2, '2026-10-01 19:00');

        foreach ([1, 500] as $changes) {
            $history = array_fill(0, $changes, $change);
            $link = Relationship::fromHistory('r', 'c', 'wren', 'ash', Direction::Mutual, $history, ['s', 't']);

            self::assertSame(['r', 'c', 'wren', 'ash', Direction::Mutual, ['s', 't'], $history], [$link->id, $link->campaign, $link->from, $link->to, $link->direction, $link->secrets, $link->history]);
        }

        self::assertSame([], Relationship::fromHistory('r', 'c', 'wren', 'ash', Direction::Mutual, [$change])->secrets);

        foreach ([
            'A relationship has at least the change that began it.' => static fn (): Relationship => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, []),
            'A change is dated at or after the change before it.' => fn (): Relationship => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$change, $this->change('rival', -1, '2026-10-02 19:00'), $change]),
            'A relationship keeps 500 changes at most.' => static fn (): Relationship => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, array_fill(0, 501, $change)),
            'A relationship joins two different parties.' => static fn (): Relationship => Relationship::fromHistory('r', 'c', 'a', 'a', Direction::OneWay, [$change]),
        ] as $message => $read) {
            try {
                $read();
                self::fail($message);
            } catch (InvalidRelationship $refused) {
                self::assertSame($message, $refused->getMessage());
            }
        }

        $this->expectExceptionMessageIsOrContains('The identifier of a relationship is');
        Relationship::fromHistory('1', 'c', 'a', 'b', Direction::OneWay, [$change]);
    }

    public function testTwoLinksOfTheSamePartiesExcludeEachOtherUnlessFeltEachWayRound(): void
    {
        $link = fn (string $from, string $to, Direction $direction): Relationship => Relationship::begin('r', 'c', $from, $to, $direction, $this->change('friend', 1, '2026-10-01 19:00'));

        foreach ([
            'one way, the same way round' => [true, $link('a', 'b', Direction::OneWay), $link('a', 'b', Direction::OneWay)],
            'one way, each way round' => [false, $link('a', 'b', Direction::OneWay), $link('b', 'a', Direction::OneWay)],
            'mutual and one way' => [true, $link('a', 'b', Direction::Mutual), $link('b', 'a', Direction::OneWay)],
            'mutual, each way round' => [true, $link('a', 'b', Direction::Mutual), $link('b', 'a', Direction::Mutual)],
            'the first end shared' => [false, $link('a', 'b', Direction::Mutual), $link('a', 'c', Direction::Mutual)],
            'the second end shared' => [false, $link('a', 'b', Direction::Mutual), $link('c', 'b', Direction::Mutual)],
            'no end shared' => [false, $link('a', 'b', Direction::Mutual), $link('c', 'd', Direction::Mutual)],
        ] as $case => [$excludes, $one, $other]) {
            self::assertSame($excludes, $one->excludes($other), $case);
            self::assertSame($excludes, $other->excludes($one), $case);
        }
    }

    public function testALinkFollowsTheSameLinkWithOneChangeLess(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $second = $this->change('rival', -1, '2026-10-02 19:00');
        $third = $this->change('sibling', 3, '2026-10-03 19:00');
        $kept = Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$first, $second], ['s', 't']);
        $next = $kept->changed($third);
        $sameMoment = new Change($second->attitude, $second->at->setTimezone(new DateTimeZone('America/Toronto')), 'member-gm');

        self::assertTrue($next->follows($kept));
        self::assertTrue($next->follows(Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$first, $sameMoment], ['s', 't'])));
        self::assertFalse($kept->follows($kept));
        self::assertFalse($kept->follows($next));
        self::assertFalse($next->changed($third)->follows($kept));

        foreach ([
            'identifier' => Relationship::fromHistory('q', 'c', 'a', 'b', Direction::OneWay, [$first, $second], ['s', 't']),
            'campaign' => Relationship::fromHistory('r', 'd', 'a', 'b', Direction::OneWay, [$first, $second], ['s', 't']),
            'first end' => Relationship::fromHistory('r', 'c', 'z', 'b', Direction::OneWay, [$first, $second], ['s', 't']),
            'second end' => Relationship::fromHistory('r', 'c', 'a', 'z', Direction::OneWay, [$first, $second], ['s', 't']),
            'direction' => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::Mutual, [$first, $second], ['s', 't']),
            'secrets' => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$first, $second], ['s']),
            'first change' => Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$this->change('foe', -2, '2026-10-01 19:00'), $second], ['s', 't']),
        ] as $what => $other) {
            self::assertFalse($next->follows($other), $what);
            self::assertFalse($kept->isSameLinkAs($other), $what);
        }

        $otherSecond = Relationship::fromHistory('r', 'c', 'a', 'b', Direction::OneWay, [$first, $first], ['s', 't']);

        self::assertFalse($next->follows($otherSecond));
        self::assertTrue($next->isSameLinkAs($otherSecond), 'The changes written since the first do not make another link.');
        self::assertTrue($kept->isSameLinkAs($next));
    }

    public function testTheSecretsOfALinkAreReplaced(): void
    {
        $link = Relationship::begin('r', 'c', 'a', 'b', Direction::Mutual, $this->change('friend', 2, '2026-10-01 19:00'), ['s'])->changed($this->change('rival', -1, '2026-10-02 19:00'));
        $hidden = $link->withSecrets(['t', 'u', 't']);

        self::assertSame(['t', 'u'], $hidden->secrets);
        self::assertSame(['r', 'c', 'a', 'b', Direction::Mutual, $link->history], [$hidden->id, $hidden->campaign, $hidden->from, $hidden->to, $hidden->direction, $hidden->history]);
        self::assertSame(['s'], $link->secrets);
        self::assertSame([], $link->withSecrets([])->secrets);

        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A relationship names 16 secrets at most.');
        $link->withSecrets(array_map(static fn (int $n): string => 's'.$n, range(1, 17)));
    }

    private function change(string $label, int $standing, string $at): Change
    {
        return new Change(new Attitude($label, $standing), new DateTimeImmutable($at.' UTC'), 'member-gm');
    }
}
