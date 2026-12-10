<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Tests\Unit;

use Closure;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignStats\Exception\CampaignStatsExceptionInterface;
use Tilttek\CampaignStats\Exception\InvalidCampaignStats;
use Tilttek\CampaignStats\Exception\PrivateLuck;
use Tilttek\CampaignStats\Guard;
use Tilttek\CampaignStats\Milestone;
use Tilttek\CampaignStats\MilestoneKind;
use Tilttek\CampaignStats\Period;
use Tilttek\CampaignStats\Roll;
use Tilttek\CampaignStats\Session;
use Tilttek\CampaignStats\SessionOutcome;

#[CoversClass(Session::class)]
#[CoversClass(Milestone::class)]
#[CoversClass(Roll::class)]
#[CoversClass(Period::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidCampaignStats::class)]
#[CoversClass(PrivateLuck::class)]
final class ValuesTest extends TestCase
{
    public function testAHeldSessionKeepsItsLengthAndPlayers(): void
    {
        $on = new DateTimeImmutable('2026-12-09 19:00:00 America/Toronto');
        $session = Session::held('01JF8Z', $on, 240, ['ana', '42']);

        self::assertSame('01JF8Z', $session->id);
        self::assertSame($on, $session->on);
        self::assertSame(SessionOutcome::Held, $session->outcome);
        self::assertSame(240, $session->minutes);
        self::assertSame(['ana', '42'], $session->present);
        self::assertTrue($session->isHeld());
        self::assertNull(Session::held('s', $on, null, [])->minutes);
        self::assertSame(1, Session::held('s', $on, 1, [])->minutes);
        self::assertSame(1_440, Session::held('s', $on, 1_440, [])->minutes);
    }

    public function testACancelledSessionHasNoLengthNorPlayers(): void
    {
        $on = new DateTimeImmutable('2026-12-16');
        $session = Session::cancelled('s-2', $on);

        self::assertSame('s-2', $session->id);
        self::assertSame($on, $session->on);
        self::assertSame(SessionOutcome::Cancelled, $session->outcome);
        self::assertNull($session->minutes);
        self::assertSame([], $session->present);
        self::assertFalse($session->isHeld());
    }

    public function testASessionSeatsAHundredPlayersAtMost(): void
    {
        $players = array_map(static fn (int $n): string => 'p'.$n, range(1, 100));

        self::assertCount(100, Session::held('s', new DateTimeImmutable(), null, $players)->present);

        $this->expectException(InvalidCampaignStats::class);
        $this->expectExceptionMessageIsOrContains('A session has 100 players at most.');
        Session::held('s', new DateTimeImmutable(), null, [...$players, 'p101']);
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        $on = new DateTimeImmutable('2026-12-09');

        yield 'no minute' => [static fn (): Session => Session::held('s', $on, 0, []), 'The minutes of a session is 1 to 1440, not 0.'];
        yield 'more than a day' => [static fn (): Session => Session::held('s', $on, 1_441, []), 'The minutes of a session is 1 to 1440, not 1441.'];
        yield 'a player twice' => [static fn (): Session => Session::held('s', $on, null, ['ana', 'ana']), 'A player is present once at a session.'];
        yield 'a player with a space' => [static fn (): Session => Session::held('s', $on, null, ['an a']), 'A player is 1 to 128 printable ASCII characters without spaces.'];
        yield 'an empty session' => [static fn (): Session => Session::held('', $on, null, []), 'A session is 1 to 128 printable ASCII characters without spaces.'];
        yield 'a long session' => [static fn (): Session => Session::cancelled(str_repeat('s', 129), $on), 'A session is 1 to 128 printable ASCII characters without spaces.'];
        yield 'a session with a line' => [static fn (): Session => Session::cancelled("s\n", $on), 'A session is 1 to 128 printable ASCII characters without spaces.'];
        yield 'an empty label' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, '', $on), 'The label of a milestone is 1 to 200 characters on one line, not only spaces.'];
        yield 'a blank label' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, '   ', $on), 'The label of a milestone is 1 to 200 characters on one line, not only spaces.'];
        yield 'a label on two lines' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, "The end\nof the arc", $on), 'The label of a milestone is 1 to 200 characters on one line, not only spaces.'];
        yield 'a long label' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, str_repeat('é', 201), $on), 'The label of a milestone is 1 to 200 characters on one line, not only spaces.'];
        yield 'a label not in UTF-8' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, "\xE9t\xE9", $on), 'The label of a milestone is 1 to 200 characters on one line, not only spaces.'];
        yield 'a milestone of no session' => [static fn (): Milestone => new Milestone(MilestoneKind::Story, 'Arc', $on, ''), 'The session of a milestone is 1 to 128 printable ASCII characters without spaces.'];
        yield 'a roll of nobody' => [static fn (): Roll => new Roll('', 20, 1), 'The player of a roll is 1 to 128 printable ASCII characters without spaces.'];
        yield 'a one-faced die' => [static fn (): Roll => new Roll('ana', 1, 1), 'The faces of a die is 2 to 1000, not 1.'];
        yield 'too many faces' => [static fn (): Roll => new Roll('ana', 1_001, 1), 'The faces of a die is 2 to 1000, not 1001.'];
        yield 'a zero' => [static fn (): Roll => new Roll('ana', 20, 0), 'The result of a d20 is 1 to 20, not 0.'];
        yield 'past the faces' => [static fn (): Roll => new Roll('ana', 20, 21), 'The result of a d20 is 1 to 20, not 21.'];
        yield 'a period backwards' => [static fn (): Period => Period::between($on, $on->modify('-1 second')), 'A period ends at or after it starts.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refused')]
    public function testAValueOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        try {
            $build();
            self::fail('The value was accepted.');
        } catch (InvalidCampaignStats $invalidCampaignStats) {
            self::assertSame($message, $invalidCampaignStats->getMessage());
            self::assertInstanceOf(CampaignStatsExceptionInterface::class, $invalidCampaignStats);
            self::assertInstanceOf(InvalidArgumentException::class, $invalidCampaignStats);
        }
    }

    public function testTheBoundsAreAccepted(): void
    {
        $on = new DateTimeImmutable('2026-12-09');
        $longest = str_repeat('~', 128);

        self::assertSame($longest, Session::cancelled($longest, $on)->id);
        self::assertSame('!', Session::cancelled('!', $on)->id);
        self::assertSame(str_repeat('é', 200), new Milestone(MilestoneKind::Story, str_repeat('é', 200), $on)->label);
        self::assertSame(' Arc ', new Milestone(MilestoneKind::Story, ' Arc ', $on)->label);

        $roll = new Roll('ana', 2, 2);
        self::assertSame(['ana', 2, 2], [$roll->player, $roll->faces, $roll->result]);
        self::assertSame(1_000, new Roll('ana', 1_000, 1_000)->result);
        self::assertSame(1, new Roll('ana', 6, 1)->result);
    }

    public function testAMilestoneKeepsItsKindDateAndSession(): void
    {
        $on = new DateTimeImmutable('2026-12-09');
        $milestone = new Milestone(MilestoneKind::Highlight, 'The dragon spared', $on, 's-7');

        self::assertSame(MilestoneKind::Highlight, $milestone->kind);
        self::assertSame('The dragon spared', $milestone->label);
        self::assertSame($on, $milestone->on);
        self::assertSame('s-7', $milestone->session);
        self::assertNull(new Milestone(MilestoneKind::Level, 'Ana reached level 5', $on)->session);
        self::assertSame(['level', 'story', 'highlight'], array_map(static fn (MilestoneKind $kind): string => $kind->value, MilestoneKind::cases()));
        self::assertSame(['held', 'cancelled'], array_map(static fn (SessionOutcome $outcome): string => $outcome->value, SessionOutcome::cases()));
    }

    public function testAPeriodIncludesBothEnds(): void
    {
        $from = new DateTimeImmutable('2026-12-01 00:00:00 UTC');
        $until = new DateTimeImmutable('2026-12-31 23:59:59 UTC');
        $period = Period::between($from, $until);

        self::assertSame($from, $period->from);
        self::assertSame($until, $period->until);
        self::assertTrue($period->contains($from));
        self::assertTrue($period->contains($until));
        self::assertFalse($period->contains($from->modify('-1 second')));
        self::assertFalse($period->contains($until->modify('+1 second')));
        self::assertTrue(Period::between($from, $from)->contains($from));
    }

    public function testThePrivateLuckNamesThePlayer(): void
    {
        $exception = PrivateLuck::of('ana');

        self::assertSame('The luck of the player "ana" is visible to that player alone.', $exception->getMessage());
        self::assertInstanceOf(CampaignStatsExceptionInterface::class, $exception);
        self::assertInstanceOf(DomainException::class, $exception);
    }
}
