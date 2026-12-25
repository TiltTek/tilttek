<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Rows;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\RivalConnection;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CalendarFeeds::class)]
#[CoversClass(DbalFeedStore::class)]
#[CoversClass(Rows::class)]
final class CalendarFeedsTest extends TestCase
{
    public function testTheLastSecretDrawnOpensAndTheOneBeforeNoLongerDoes(): void
    {
        $site = Site::sqlite();

        self::assertNull($site->feeds->givenAt('ada'));

        $first = $site->feeds->issue('ada');
        $other = $site->feeds->issue('bob');

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/D', $first);
        self::assertSame(['ada', 'bob'], [$site->feeds->memberOf($first), $site->feeds->memberOf($other)]);
        self::assertEquals($site->clock->now(), $site->feeds->givenAt('ada'));

        $site->clock->sleep(60);
        $second = $site->feeds->issue('ada');

        self::assertSame([null, 'ada', 'bob'], [$site->feeds->memberOf($first), $site->feeds->memberOf($second), $site->feeds->memberOf($other)]);
        self::assertEquals($site->clock->now(), $site->feeds->givenAt('ada'));

        $site->feeds->revoke('ada');

        self::assertSame([null, null, 'bob'], [$site->feeds->memberOf($second), $site->feeds->givenAt('ada'), $site->feeds->memberOf($other)]);
    }

    public function testTheDatabaseHoldsTheDigestOnly(): void
    {
        $site = Site::sqlite();
        $secret = $site->feeds->issue('ada');

        self::assertSame([hash('sha256', $secret)], $site->connection->fetchFirstColumn('SELECT digest FROM '.FeedRecord::TABLE));
    }

    public function testASecretOfAnotherShapeOpensNothing(): void
    {
        $site = Site::sqlite();
        $secret = $site->feeds->issue('ada');
        // Rows whose digest matches: only the shape refuses them.
        $member = 0;

        foreach ([substr($secret, 0, 42), $secret.'a', $secret."\n", '', str_repeat('.', 43), ' '.$secret] as $shaped) {
            $site->connection->insert(FeedRecord::TABLE, ['member' => 'm'.++$member, 'digest' => hash('sha256', $shaped), 'created_at' => '2027-03-01 00:00:00']);

            self::assertNull($site->feeds->memberOf($shaped));
        }
    }

    public function testTheSameMemberWhoAsksTwiceAtOnceKeepsTheLastSecret(): void
    {
        $connection = RivalConnection::sqlite();
        $connection->rival = static fn (): int|string => $connection->insert(FeedRecord::TABLE, ['member' => 'ada', 'digest' => 'rival', 'created_at' => '2027-01-01 00:00:00']);

        $site = new Site($connection);
        $connection->insert(FeedRecord::TABLE, ['member' => 'bob', 'digest' => 'kept', 'created_at' => '2027-01-01 00:00:00']);

        self::assertSame('ada', $site->feeds->memberOf($site->feeds->issue('ada')));
        self::assertSame('kept', $connection->fetchOne('SELECT digest FROM '.FeedRecord::TABLE.' WHERE member = ?', ['bob']));
        self::assertEquals($site->clock->now(), $site->feeds->givenAt('ada'));
    }

    public function testAnAddressRenewedLeavesThoseOfTheOthers(): void
    {
        $site = Site::sqlite();
        $ada = $site->feeds->issue('ada');
        $bob = $site->feeds->issue('bob');
        $renewed = $site->feeds->issue('ada');

        self::assertSame(['bob', 'ada', null], [$site->feeds->memberOf($bob), $site->feeds->memberOf($renewed), $site->feeds->memberOf($ada)]);
    }
}
