<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tilttek\SessionSchedulerBundle\Infrastructure\Console\RemindCommand;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(RemindCommand::class)]
final class RemindCommandTest extends TestCase
{
    public function testItSaysHowManyRemindersWent(): void
    {
        $site = Site::sqlite();
        $site->series();
        $site->plan();
        $site->at('2027-03-04 20:00 America/Toronto');

        $command = new CommandTester(new Command(null, new RemindCommand($site->reminders)));

        self::assertSame(Command::SUCCESS, $command->execute([]));
        self::assertStringContainsString('[OK] 3 reminder(s) handed over.', $command->getDisplay());
        self::assertSame(['ada', 'bob', 'gm'], $site->sender->members());

        $command->execute([]);
        self::assertStringContainsString('0 reminder(s)', $command->getDisplay());
        self::assertSame('tilttek:session-scheduler:remind', RemindCommand::NAME);
    }
}
