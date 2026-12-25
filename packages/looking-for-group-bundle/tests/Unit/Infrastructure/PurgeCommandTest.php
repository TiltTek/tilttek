<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Tilttek\LookingForGroupBundle\Infrastructure\Console\PurgeCommand;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;

#[CoversClass(PurgeCommand::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class PurgeCommandTest extends TestCase
{
    public function testThePurgeWritesCountsOnly(): void
    {
        $site = Site::onDoctrine();
        $site->campaign('C-1');
        $site->apply('C-1', 'R-1', 'one');
        $site->apply('C-1', 'R-2', 'two');
        $site->clock->modify('+181 days');
        $site->connection()->executeStatement('DELETE FROM phil_matchmaking_listing');
        $tester = new CommandTester(new PurgeCommand($site->records));

        self::assertSame(0, $tester->execute([]));
        self::assertSame('1 deleted posts and 2 messages purged.', trim($tester->getDisplay()));

        $tester->execute([]);

        self::assertSame('0 deleted posts and 0 messages purged.', trim($tester->getDisplay()));
    }
}
