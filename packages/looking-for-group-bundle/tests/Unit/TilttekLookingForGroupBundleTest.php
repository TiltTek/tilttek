<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit;

use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\Contract\PartnerListings;
use Phil\MatchmakingBundle\Domain\Event\IntroductionEnded;
use Phil\MatchmakingBundle\Domain\Event\ResponseDeclined;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\Contract\UnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Console\PurgeCommand;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupSchemaListener;
use Tilttek\LookingForGroupBundle\Infrastructure\EventListener\EndedApplicationListener;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Privacy\LookingForGroupPrivacy;
use Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle;
use Tilttek\RpgSystems\Systems;

#[CoversClass(TilttekLookingForGroupBundle::class)]
final class TilttekLookingForGroupBundleTest extends TestCase
{
    public function testTheServiceStoreIsWiredToTheApplicationsStores(): void
    {
        $container = $this->load([['store' => 'service']]);

        self::assertTrue($container->getParameter('tilttek_looking_for_group.enabled'));
        self::assertTrue($container->getDefinition(LookingForGroup::class)->isPublic());
        self::assertEquals(
            [new Reference(Matchmaking::class), new Reference(TableDetailsStore::class), new Reference(ApplicationMessages::class), new Reference(Systems::class), new Reference(ClockInterface::class), SafetyToolPolicy::Recommended, new Reference(PostRecords::class), new Reference(UnitOfWork::class, ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            $container->getDefinition(LookingForGroup::class)->getArguments(),
        );
        self::assertFalse($container->hasAlias(TableDetailsStore::class), 'The application gives the stores.');
        self::assertFalse($container->hasAlias(ApplicationMessages::class));
        self::assertFalse($container->hasDefinition(LookingForGroupSchemaListener::class));
    }

    public function testTheBundleCanBeDisabled(): void
    {
        $container = $this->load([['enabled' => false, 'store' => 'memory']]);

        self::assertFalse($container->getParameter('tilttek_looking_for_group.enabled'));
        self::assertFalse($container->hasDefinition(LookingForGroup::class));
        self::assertFalse($container->hasAlias(TableDetailsStore::class));
    }

    #[TestWith(['optional', SafetyToolPolicy::Optional])]
    #[TestWith(['required', SafetyToolPolicy::Required])]
    public function testTheSafetyToolPolicyIsConfigured(string $value, SafetyToolPolicy $policy): void
    {
        self::assertSame($policy, $this->load([['safety_tool_policy' => $value]])->getDefinition(LookingForGroup::class)->getArgument(5));
    }

    public function testTheMemoryStoreIsResetWithTheKernel(): void
    {
        $container = $this->load([['store' => 'memory']]);

        self::assertSame(InMemoryTableDetails::class, (string) $container->getAlias(TableDetailsStore::class));
        self::assertSame(InMemoryApplicationMessages::class, (string) $container->getAlias(ApplicationMessages::class));
        self::assertTrue($container->getAlias(TableDetailsStore::class)->isPublic());
        self::assertTrue($container->getAlias(ApplicationMessages::class)->isPublic());
        self::assertSame([['method' => 'reset']], $container->getDefinition(InMemoryTableDetails::class)->getTag('kernel.reset'));
        self::assertSame([['method' => 'reset']], $container->getDefinition(InMemoryApplicationMessages::class)->getTag('kernel.reset'));
        self::assertSame(InMemoryLedger::class, (string) $container->getAlias(RecordLedger::class));
        self::assertTrue($container->getAlias(RecordLedger::class)->isPublic());
        self::assertSame([['method' => 'reset']], $container->getDefinition(InMemoryLedger::class)->getTag('kernel.reset'));
        self::assertFalse($container->has(UnitOfWork::class));
    }

    public function testTheDoctrineStoreUsesItsConnectionAndPrefix(): void
    {
        $container = $this->load([['store' => 'doctrine', 'connection' => 'games', 'table_prefix' => 'app_lfg_']]);
        $connection = new Reference('doctrine.dbal.games_connection');

        self::assertSame(DbalTableDetails::class, (string) $container->getAlias(TableDetailsStore::class));
        self::assertSame(DbalApplicationMessages::class, (string) $container->getAlias(ApplicationMessages::class));
        self::assertTrue($container->getAlias(TableDetailsStore::class)->isPublic());
        self::assertTrue($container->getAlias(ApplicationMessages::class)->isPublic());
        self::assertEquals([$connection, 'app_lfg_'], $container->getDefinition(DbalTableDetails::class)->getArguments());
        self::assertEquals([$connection, 'app_lfg_'], $container->getDefinition(DbalApplicationMessages::class)->getArguments());
        self::assertEquals([$connection, 'app_lfg_'], $container->getDefinition(LookingForGroupSchemaListener::class)->getArguments());
        self::assertSame(DbalRecordLedger::class, (string) $container->getAlias(RecordLedger::class));
        self::assertTrue($container->getAlias(RecordLedger::class)->isPublic());
        self::assertEquals([$connection, 'app_lfg_'], $container->getDefinition(DbalRecordLedger::class)->getArguments());
        self::assertSame(DbalUnitOfWork::class, (string) $container->getAlias(UnitOfWork::class));
        self::assertEquals([$connection], $container->getDefinition(DbalUnitOfWork::class)->getArguments());
        self::assertSame('app_lfg_', $container->getDefinition(LookingForGroupPrivacy::class)->getArgument(1));
        self::assertSame([['event' => 'postGenerateSchema', 'connection' => 'games']], $container->getDefinition(LookingForGroupSchemaListener::class)->getTag('doctrine.event_listener'));
    }

    public function testTheDoctrineStoreDefaults(): void
    {
        $container = $this->load([]);

        self::assertSame(DbalTableDetails::class, (string) $container->getAlias(TableDetailsStore::class));
        self::assertEquals([new Reference('doctrine.dbal.default_connection'), 'tilttek_lfg_'], $container->getDefinition(DbalTableDetails::class)->getArguments());
    }

    public function testTheRecordsTheirPurgeAndTheirListenersAreWired(): void
    {
        $container = $this->load([['store' => 'service']]);
        $records = [new Reference(PostRecords::class)];

        self::assertTrue($container->getDefinition(PostRecords::class)->isPublic());
        self::assertEquals(
            [new Reference(TableDetailsStore::class), new Reference(ApplicationMessages::class), new Reference(RecordLedger::class), new Reference(PartnerListings::class), new Reference(ClockInterface::class), 180],
            $container->getDefinition(PostRecords::class)->getArguments(),
        );
        self::assertEquals($records, $container->getDefinition(EndedApplicationListener::class)->getArguments());
        self::assertSame(
            [['event' => ResponseDeclined::class, 'method' => 'onDeclined'], ['event' => IntroductionEnded::class, 'method' => 'onIntroductionEnded']],
            $container->getDefinition(EndedApplicationListener::class)->getTag('kernel.event_listener'),
        );
        self::assertEquals($records, $container->getDefinition(PurgeCommand::class)->getArguments());
        self::assertSame(
            [['command' => 'tilttek:looking-for-group:purge', 'description' => 'Deletes the details of deleted posts and the application messages past their retention']],
            $container->getDefinition(PurgeCommand::class)->getTag('console.command'),
        );
        self::assertEquals([...$records, 'tilttek_lfg_'], $container->getDefinition(LookingForGroupPrivacy::class)->getArguments());
        self::assertSame([[]], $container->getDefinition(LookingForGroupPrivacy::class)->getTag(PhilPrivacyBundle::EXPORTER_TAG));
        self::assertSame([[]], $container->getDefinition(LookingForGroupPrivacy::class)->getTag(PhilPrivacyBundle::ERASER_TAG));
    }

    #[TestWith([30])]
    #[TestWith([3_650])]
    public function testTheRetentionIsConfiguredWithinItsBounds(int $days): void
    {
        self::assertSame($days, $this->load([['message_retention_days' => $days]])->getDefinition(PostRecords::class)->getArgument(5));
    }

    /**
     * @param array<string, mixed> $config
     */
    #[TestWith([['store' => 'redis']])]
    #[TestWith([['connection' => '']])]
    #[TestWith([['table_prefix' => 'App_']])]
    #[TestWith([['table_prefix' => 7]])]
    #[TestWith([['safety_tool_policy' => 'always']])]
    #[TestWith([['message_retention_days' => 29]])]
    #[TestWith([['message_retention_days' => 3_651]])]
    public function testAnInvalidConfigurationIsRefused(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([$config]);
    }

    public function testThePrefixMessageNamesTheRule(): void
    {
        $this->expectExceptionMessageMatches('/A table prefix is a lowercase letter then up to 39 lowercase letters, digits or "_"; "App_" is not\./');

        $this->load([['table_prefix' => 'App_']]);
    }

    public function testTheAlias(): void
    {
        self::assertSame('tilttek_looking_for_group', $this->extension()->getAlias());
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $this->extension()->load($configs, $container);

        return $container;
    }

    private function extension(): ExtensionInterface
    {
        $extension = new TilttekLookingForGroupBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
