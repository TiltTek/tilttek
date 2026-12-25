<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\Listings\ListingId;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\DeclineReason;
use Phil\PrivacyBundle\Application\SubjectErasure;
use Phil\PrivacyBundle\Application\SubjectExport;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Tests\Functional\App\TestKernel;
use Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle;

/**
 * The bundle in an application, beside the matchmaking and privacy bundles, without a line of configuration.
 */
#[CoversClass(TilttekLookingForGroupBundle::class)]
final class LookingForGroupBundleTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel();
        $entityManager = $this->service('doctrine.orm.entity_manager', EntityManagerInterface::class);
        $schema = new SchemaTool($entityManager)->getSchemaFromMetadata([]);

        foreach ([LookingForGroupTables::details(), LookingForGroupTables::messages(), LookingForGroupTables::ledger()] as $table) {
            self::assertTrue($schema->hasTable($table), $table);
        }

        foreach ($schema->toSql($entityManager->getConnection()->getDatabasePlatform()) as $sql) {
            /** @var literal-string $sql the DDL DBAL generates from the schema */
            $entityManager->getConnection()->executeStatement($sql);
        }
    }

    public function testAnApplicationDeclinedLosesItsMessageThroughTheEventsOfTheApplication(): void
    {
        $this->publish('C-1');
        $lookingForGroup = $this->service(LookingForGroup::class, LookingForGroup::class);
        $response = $lookingForGroup->apply(ListingId::of('C-1'), ResponseId::of('R-1'), MemberId::of('pl'), ApplicationMessage::of('Hello'));

        self::assertSame('Hello', $lookingForGroup->applicationMessage(ResponseId::of('R-1'))?->text);

        $this->service(Matchmaking::class, Matchmaking::class)->decline(ListingId::of('C-1'), $response, DeclineReason::cases()[0]);

        self::assertNull($lookingForGroup->applicationMessage(ResponseId::of('R-1')));
    }

    public function testThePurgeIsACommandOfTheApplication(): void
    {
        $this->publish('C-1');
        $this->service(LookingForGroup::class, LookingForGroup::class)->apply(ListingId::of('C-1'), ResponseId::of('R-1'), MemberId::of('pl'), ApplicationMessage::of('Hello'));
        $this->service('clock', MockClock::class)->modify('+181 days');
        self::assertNotNull(self::$kernel);
        $tester = new CommandTester(new Application(self::$kernel)->find('tilttek:looking-for-group:purge'));

        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('0 deleted posts and 1 messages purged.', $tester->getDisplay());
    }

    public function testTheModuleJoinsTheExportAndTheErasureOfAMember(): void
    {
        $this->publish('C-1');
        $subject = DataSubject::fromString('gm');
        $export = $this->service(SubjectExport::class, SubjectExport::class);

        self::assertStringContainsString('tilttek_looking_for_group', json_encode($export->export($subject), \JSON_THROW_ON_ERROR));
        self::assertStringContainsString('srd-5.2', json_encode($export->export($subject), \JSON_THROW_ON_ERROR));

        $modules = array_map(static fn (ErasureReport $report): string => $report->module->value, $this->service(SubjectErasure::class, SubjectErasure::class)->erase($subject));

        self::assertContains('tilttek_looking_for_group', $modules);
        self::assertStringNotContainsString('srd-5.2', json_encode($export->export($subject), \JSON_THROW_ON_ERROR));
    }

    private function publish(string $id): void
    {
        $this->service(LookingForGroup::class, LookingForGroup::class)->post(ListingId::of($id), MemberId::of('gm'), Title::of('A campaign'), new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), format: GameFormat::Campaign), Location::online());
        $this->service(Matchmaking::class, Matchmaking::class)->submit(ListingId::of($id));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    private function service(string $id, string $type): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
