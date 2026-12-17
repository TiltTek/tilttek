<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tilttek\Progression\Streak\Excuse;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Tracks;
use Tilttek\ProgressionBundle\Infrastructure\Console\ExcuseCommand;
use Tilttek\ProgressionBundle\Infrastructure\Console\RemindCommand;
use Tilttek\ProgressionBundle\Infrastructure\Console\ShowCommand;
use Tilttek\ProgressionBundle\Infrastructure\Console\SweepCommand;
use Tilttek\ProgressionBundle\Tests\Unit\Fixture\Kit;

#[CoversClass(SweepCommand::class)]
#[CoversClass(ShowCommand::class)]
#[CoversClass(RemindCommand::class)]
#[CoversClass(ExcuseCommand::class)]
final class CommandsTest extends TestCase
{
    public function testTheBrokenStreaksAreSwept(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->record('k2', 'member:2', 'game.played', '2026-11-02 10:00');
        $kit->clock->set('2026-11-04 10:00:00 UTC');

        $tester = $this->tester($kit, 'tilttek:progression:sweep');

        self::assertSame(0, $tester->execute([]));
        self::assertSame('2 streaks broke.', trim($tester->getDisplay()));
        self::assertSame(0, $tester->execute([]));
        self::assertSame('0 streaks broke.', trim($tester->getDisplay()));
    }

    public function testASubjectIsShown(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-06 10:00', quantity: 3);
        $kit->record('k2', 'member:1', 'game.played', '2026-11-07 10:00');

        $tester = $this->tester($kit, 'tilttek:progression:show');

        self::assertSame(0, $tester->execute(['subject' => 'member:1']));
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $tester->getDisplay())), static fn (string $line): bool => 1 === preg_match('/^(Track|Streak|player|monthly|daily)\b/', $line)));
        self::assertSame([
            'Track     Season    Level   Experience   Next level at   Lifetime',
            'monthly   2026-11   1       40           100             40',
            'player    —         3       200          —               200',
            'Streak   Current   Best   Grace left',
            'daily    2         2      0',
        ], $lines);
        self::assertSame(1, $tester->execute(['subject' => 'nobody']));
        self::assertStringContainsString('[ERROR]', $tester->getDisplay());
    }

    public function testTheMembersInDangerAreReminded(): void
    {
        $kit = $this->kit();
        $kit->record('k1', 'member:1', 'game.played', '2026-11-02 10:00');
        $kit->progression->remindAt(ResourceReference::fromString('member:1'), 'daily', '20:00');
        $kit->clock->set('2026-11-03 20:00:00 UTC');

        $tester = $this->tester($kit, 'tilttek:progression:remind');

        self::assertSame(0, $tester->execute([]));
        self::assertSame('1 members were reminded.', trim($tester->getDisplay()));
        self::assertSame(0, $tester->execute([]));
        self::assertSame('0 members were reminded.', trim($tester->getDisplay()));
    }

    public function testAnOutageIsExcusedAndLifted(): void
    {
        $kit = $this->kit();
        $tester = $this->tester($kit, 'tilttek:progression:excuse');

        self::assertSame(0, $tester->execute(['key' => 'outage', 'from' => '2026-12-12 22:00', 'until' => '2026-12-13 03:00 America/Toronto', '--streak' => ['daily']]));
        self::assertSame('The excuse "outage" is kept.', trim($tester->getDisplay()));
        self::assertEquals([new Excuse('outage', new DateTimeImmutable('2026-12-12 22:00 UTC'), new DateTimeImmutable('2026-12-13 08:00 UTC'), ['daily'])], $kit->progression->excuses());
        self::assertSame(1, $tester->execute(['key' => 'outage', 'from' => '2026-12-14 22:00', 'until' => '2026-12-15 03:00']));
        self::assertStringContainsString('An excuse "outage" is already kept.', $tester->getDisplay());
        self::assertSame(0, $tester->execute(['key' => 'closure', 'from' => '2026-12-24', 'until' => '2026-12-26']));

        self::assertSame(0, $tester->execute([]));
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $tester->getDisplay())), static fn (string $line): bool => 1 === preg_match('/^(Key|outage|closure)\b/', $line)));
        self::assertSame([
            'Key       From (UTC)         Until (UTC)        Streaks   Members',
            'outage    2026-12-12 22:00   2026-12-13 08:00   daily     *',
            'closure   2026-12-24 00:00   2026-12-26 00:00   *         *',
        ], $lines);

        self::assertSame(0, $tester->execute(['key' => 'outage', '--lift' => true]));
        self::assertSame('The excuse "outage" is lifted.', trim($tester->getDisplay()));
        self::assertSame(1, $tester->execute(['key' => 'outage', '--lift' => true]));
        self::assertSame('There is no excuse "outage".', trim($tester->getDisplay()));
    }

    public function testAnExcuseOfSomeMembers(): void
    {
        $kit = $this->kit();
        $tester = $this->tester($kit, 'tilttek:progression:excuse');

        self::assertSame(0, $tester->execute(['key' => 'tournament', 'from' => '2026-12-12', 'until' => '2026-12-14', '--member' => ['member:1', 'member:2']]));
        self::assertEquals([new Excuse('tournament', new DateTimeImmutable('2026-12-12 UTC'), new DateTimeImmutable('2026-12-14 UTC'), [], [ResourceReference::fromString('member:1'), ResourceReference::fromString('member:2')])], $kit->progression->excuses());

        // Listed, an excuse tells how many members it names, not who they are.
        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('tournament   2026-12-12 00:00   2026-12-14 00:00   *         2', $tester->getDisplay());
        self::assertStringNotContainsString('member:1', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function wrongExcuses(): iterable
    {
        yield 'no moments' => [['key' => 'outage'], 'An excuse needs when it starts and when it ends.'];
        yield 'no end' => [['key' => 'outage', 'from' => '2026-12-12 22:00'], 'An excuse needs when it starts and when it ends.'];
        yield 'a blank end' => [['key' => 'outage', 'from' => '2026-12-12 22:00', 'until' => ' '], 'An excuse needs when it starts and when it ends.'];
        yield 'no moment' => [['key' => 'outage', 'from' => 'soon', 'until' => '2026-12-13'], 'soon'];
        yield 'backwards' => [['key' => 'outage', 'from' => '2026-12-13', 'until' => '2026-12-12'], 'An excuse ends after it starts'];
        yield 'a wrong streak' => [['key' => 'outage', 'from' => '2026-12-12', 'until' => '2026-12-13', '--streak' => ['Daily']], '"Daily" is not a streak name'];
        yield 'a wrong member' => [['key' => 'outage', 'from' => '2026-12-12', 'until' => '2026-12-13', '--member' => ['42']], '"42" is not a resource reference'];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('wrongExcuses')]
    public function testAWrongExcuseIsRefused(array $input, string $message): void
    {
        $kit = $this->kit();
        $tester = $this->tester($kit, 'tilttek:progression:excuse');

        self::assertSame(1, $tester->execute($input));
        self::assertStringContainsString('[ERROR]', $tester->getDisplay());
        self::assertStringContainsString($message, preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
        self::assertSame([], $kit->progression->excuses());
    }

    private function tester(Kit $kit, string $name): CommandTester
    {
        $application = new Application();
        $application->addCommand(new SweepCommand($kit->progression));
        $application->addCommand(new ShowCommand($kit->progression));
        $application->addCommand(new RemindCommand($kit->progression));
        $application->addCommand(new ExcuseCommand($kit->progression));

        return new CommandTester($application->find($name));
    }

    private function kit(): Kit
    {
        return new Kit(Tracks::fromArray([
            'player' => ['curve' => ['type' => 'table', 'thresholds' => [100, 200]], 'rules' => ['games' => ['verbs' => ['game.played'], 'experience' => 50]]],
            'monthly' => ['curve' => ['type' => 'linear', 'step' => 100], 'seasons' => ['length' => 'month'], 'rules' => ['games' => ['verbs' => ['game.played'], 'experience' => 10]]],
        ]), StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]]));
    }
}
