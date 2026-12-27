<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit;

use DateTimeImmutable;
use Phil\Checkin\ScanOutcome;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\AttendanceAwards;
use Tilttek\LarpCheckin\Exception\AwardRefused;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;
use Tilttek\LarpCheckin\ExperienceAward;
use Tilttek\LarpCheckin\Role;
use Tilttek\LarpCheckin\SiteRegister;
use Tilttek\LarpCheckin\Tests\Unit\Fixture\Game;

#[CoversClass(AttendanceAwards::class)]
#[CoversClass(ExperienceAward::class)]
#[CoversClass(AwardRefused::class)]
final class AttendanceAwardsTest extends TestCase
{
    public function testThePlayersWhoCameReceiveTheAwardInOneRecord(): void
    {
        $game = new Game();
        $game->scan('ticket-ana');
        $game->scan('ticket-ben');
        $game->scan('ticket-ben', ScanOutcome::CheckedOut);
        $game->scan('ticket-cid');
        $game->scan('ticket-dee');
        $game->clock->modify('+2 days');

        $awards = new AttendanceAwards(new SiteRegister($game->ledger, $game->roster), $game->clock);

        $award = $awards->award('game:2027-spring', 3, 'member:dee', '  Spring game, three days.  ');

        self::assertSame('game:2027-spring', $award->event);
        self::assertSame(3, $award->points);
        self::assertSame('member:dee', $award->author);
        self::assertSame('Spring game, three days.', $award->reason);
        self::assertEquals(new DateTimeImmutable('2027-05-03 10:00:00 UTC'), $award->awardedAt);
        self::assertSame(['member:ana', 'member:ben'], $award->recipients);
        self::assertSame(['member:ana', 'member:ben', 'member:cid'], $awards->award('game:2027-spring', 1, 'member:dee', 'All who played.', Role::Player, Role::NonPlayer)->recipients);
    }

    public function testAnAwardToNobodyIsRefused(): void
    {
        $game = new Game();
        $game->scan('ticket-dee');

        $this->expectException(AwardRefused::class);
        $this->expectExceptionMessageIsOrContains('Nobody of the roles named entered the game "game:1": no award is recorded.');

        new AttendanceAwards(new SiteRegister($game->ledger, $game->roster), $game->clock)->award('game:1', 3, 'member:dee', 'Spring.');
    }

    public function testAnAwardWrittenBackReadsBack(): void
    {
        $award = ExperienceAward::of('game:1', 10_000, 'member:dee', 'Spring.', new DateTimeImmutable('2027-05-01 12:00:00.123456+02:00'), ['member:ana', 'member:ben']);
        $stored = $award->toArray();

        self::assertSame([
            'version' => 1,
            'event' => 'game:1',
            'points' => 10_000,
            'author' => 'member:dee',
            'reason' => 'Spring.',
            'awarded_at' => '2027-05-01T10:00:00.123456Z',
            'recipients' => ['member:ana', 'member:ben'],
        ], $stored);
        self::assertEquals($award, ExperienceAward::fromArray($stored));
        self::assertEquals($award, ExperienceAward::fromArray(array_reverse($stored)));
        self::assertSame('UTC', $award->awardedAt->getTimezone()->getName());
    }

    /**
     * @return iterable<string, array{string, int, string, string, list<string>, string}>
     */
    public static function badAwards(): iterable
    {
        yield 'no points' => ['game:1', 0, 'a', 'r', ['p'], 'An award gives 1 to 10000 points.'];
        yield 'too many points' => ['game:1', 10_001, 'a', 'r', ['p'], 'An award gives 1 to 10000 points.'];
        yield 'empty reason' => ['game:1', 1, 'a', '   ', ['p'], 'The reason of an award is 1 to 500 characters on one line.'];
        yield 'reason too long' => ['game:1', 1, 'a', str_repeat('é', 501), ['p'], 'The reason of an award is 1 to 500 characters on one line.'];
        yield 'reason on two lines' => ['game:1', 1, 'a', "one\ntwo", ['p'], 'The reason of an award is 1 to 500 characters on one line.'];
        yield 'reason not UTF-8' => ['game:1', 1, 'a', "\xC3", ['p'], 'The reason of an award is 1 to 500 characters on one line.'];
        yield 'nobody' => ['game:1', 1, 'a', 'r', [], 'An award goes to 1 to 20000 participants, each once.'];
        yield 'someone twice' => ['game:1', 1, 'a', 'r', ['p', 'p'], 'An award goes to 1 to 20000 participants, each once.'];
        yield 'bad event' => ['game 1', 1, 'a', 'r', ['p'], 'A game identifier is'];
        yield 'bad author' => ['game:1', 1, '', 'r', ['p'], 'An author identifier is'];
        yield 'bad recipient' => ['game:1', 1, 'a', 'r', ['p q'], 'A participant identifier is'];
    }

    /**
     * @param list<string> $recipients
     */
    #[DataProvider('badAwards')]
    public function testAnAwardOutOfItsBoundsIsRefused(string $event, int $points, string $author, string $reason, array $recipients, string $message): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains($message);

        ExperienceAward::of($event, $points, $author, $reason, new DateTimeImmutable(), $recipients);
    }

    public function testTheBoundsThemselvesAreKept(): void
    {
        $award = ExperienceAward::of('g', 1, 'a', str_repeat('é', 500), new DateTimeImmutable(), array_map(static fn (int $i): string => 'p'.$i, range(1, SiteRegister::MAX_PARTICIPANTS)));

        self::assertSame(500, mb_strlen($award->reason));
        self::assertSame('Ā… game', ExperienceAward::of('g', 1, 'a', 'Ā… game', new DateTimeImmutable(), ['p'])->reason);
        self::assertCount(20_000, $award->recipients);

        $this->expectException(InvalidLarpCheckin::class);

        ExperienceAward::of('g', 1, 'a', 'r', new DateTimeImmutable(), array_map(static fn (int $i): string => 'p'.$i, range(0, SiteRegister::MAX_PARTICIPANTS)));
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badForms(): iterable
    {
        $good = ExperienceAward::of('game:1', 3, 'member:dee', 'Spring.', new DateTimeImmutable('2027-05-01 10:00:00 UTC'), ['member:ana'])->toArray();

        yield 'missing key' => [['version' => 1], 'award: a map of version, event, points, author, reason, awarded_at, recipients, at version 1.'];
        yield 'another version' => [array_replace($good, ['version' => 2]), 'award: a map of version'];
        yield 'event not a text' => [array_replace($good, ['event' => 1]), 'event: a text.'];
        yield 'author not a text' => [array_replace($good, ['author' => null]), 'author: a text.'];
        yield 'reason not a text' => [array_replace($good, ['reason' => []]), 'reason: a text.'];
        yield 'instant not a text' => [array_replace($good, ['awarded_at' => 0]), 'awarded_at: a text.'];
        yield 'points not a number' => [array_replace($good, ['points' => '3']), 'points: a whole number.'];
        yield 'recipients not a list' => [array_replace($good, ['recipients' => 'member:ana']), 'recipients: a list of participant identifiers.'];
        yield 'recipients a map' => [array_replace($good, ['recipients' => ['a' => 'member:ana']]), 'recipients: a list of participant identifiers.'];
        yield 'recipient not a text' => [array_replace($good, ['recipients' => ['member:ana', 7]]), 'recipients: a list of participant identifiers.'];
        yield 'instant not in UTC' => [array_replace($good, ['awarded_at' => '2027-05-01T10:00:00.000000+02:00']), 'awarded_at: an instant in UTC, as 2027-05-01T10:00:00.000000Z.'];
        yield 'instant after other text' => [array_replace($good, ['awarded_at' => 'x2027-05-01T10:00:00.000000Z']), 'awarded_at: an instant in UTC'];
        yield 'instant with a line after' => [array_replace($good, ['awarded_at' => "2027-05-01T10:00:00.000000Z\n"]), 'awarded_at: an instant in UTC'];
        yield 'instant out of the calendar' => [array_replace($good, ['awarded_at' => '2027-13-45T10:00:00.000000Z']), 'awarded_at: an instant in UTC'];
        yield 'points out of bounds' => [array_replace($good, ['points' => 0]), 'award: An award gives 1 to 10000 points.'];
    }

    /**
     * @param array<mixed> $stored
     */
    #[DataProvider('badForms')]
    public function testAFormAnAwardDoesNotWriteIsRefused(array $stored, string $message): void
    {
        $this->expectException(InvalidLarpCheckin::class);
        $this->expectExceptionMessageIsOrContains($message);

        ExperienceAward::fromArray($stored);
    }
}
