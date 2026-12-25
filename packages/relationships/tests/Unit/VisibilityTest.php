<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;
use Tilttek\Relationships\Visibility;

#[CoversClass(Visibility::class)]
final class VisibilityTest extends TestCase
{
    public function testAPartyShowsWhenEveryOneOfItsSecretsIsKnown(): void
    {
        $spy = Party::npc('spy', 'campaign-7', 'The spy', ['spy-unmasked', 'spy-name']);
        $snapshot = $this->knowing('spy-unmasked');
        $visibility = new Visibility($snapshot);

        self::assertSame($snapshot, $visibility->snapshot);
        self::assertFalse($visibility->sees($spy));
        self::assertTrue(new Visibility($this->knowing('spy-unmasked', 'spy-name'))->sees($spy));
        self::assertTrue($visibility->sees(Party::npc('ash', 'campaign-7', 'Ash')));
        self::assertFalse($visibility->sees(Party::npc('far', 'campaign-8', 'Far')));
        self::assertFalse(new Visibility(new KnowledgeSnapshot('campaign-8', true, []))->sees($spy));
    }

    public function testALinkNeedsTheSecretsOfBothEndsAndItsOwn(): void
    {
        $wren = Party::character('wren', 'campaign-7', 'Wren', ['wren-past', 'shared']);
        $spy = Party::npc('spy', 'campaign-7', 'The spy', ['spy-unmasked', 'shared', 'spy-name']);
        $link = Relationship::begin('wren-spy', 'campaign-7', 'wren', 'spy', Direction::OneWay, $this->first(), ['old-debt', 'shared', 'old-oath']);
        $all = ['wren-past', 'shared', 'spy-unmasked', 'spy-name', 'old-debt', 'old-oath'];

        self::assertSame($all, Visibility::secretsOf($link, $wren, $spy));
        self::assertTrue(new Visibility($this->knowing(...$all))->seesRelationship($link, $wren, $spy));

        foreach ($all as $unknown) {
            $known = array_values(array_diff($all, [$unknown]));

            self::assertFalse(new Visibility($this->knowing(...$known))->seesRelationship($link, $wren, $spy), $unknown);
        }

        self::assertTrue(new Visibility(new KnowledgeSnapshot('campaign-7', true, []))->seesRelationship($link, $wren, $spy));
        self::assertFalse(new Visibility(new KnowledgeSnapshot('campaign-8', true, []))->seesRelationship($link, $wren, $spy));
    }

    public function testTheEndsGivenAreTheEndsOfTheLink(): void
    {
        $wren = Party::character('wren', 'campaign-7', 'Wren');
        $spy = Party::npc('spy', 'campaign-7', 'The spy');
        $link = Relationship::begin('wren-spy', 'campaign-7', 'wren', 'spy', Direction::OneWay, $this->first());

        foreach ([[$spy, $wren], [$wren, $wren], [$spy, $spy]] as [$from, $to]) {
            try {
                Visibility::secretsOf($link, $from, $to);
                self::fail('The ends are refused.');
            } catch (InvalidRelationship $refused) {
                self::assertSame('The parties given are not the two ends of the relationship "wren-spy".', $refused->getMessage());
            }
        }
    }

    private function knowing(string ...$secrets): KnowledgeSnapshot
    {
        return new KnowledgeSnapshot('campaign-7', false, array_fill_keys($secrets, null));
    }

    private function first(): Change
    {
        return new Change(new Attitude('friend', 1), new DateTimeImmutable('2026-10-01 UTC'), 'member-gm');
    }
}
