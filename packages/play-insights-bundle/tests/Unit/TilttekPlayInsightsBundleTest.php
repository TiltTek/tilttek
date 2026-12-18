<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit;

use DateTimeZone;
use Phil\ReportingBundle\Infrastructure\DependencyInjection\ReportingServices;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Application\PlayTallies;
use Tilttek\PlayInsightsBundle\Infrastructure\DependencyInjection\PlayInsightsServices;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\DbalTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\TalliesSchemaListener;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\BadgesByDaySeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\DiceRolledSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\LevelDropOffSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\QuestStepsSeries;
use Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle;
use Tilttek\Quests\QuestCompleted;

#[CoversClass(TilttekPlayInsightsBundle::class)]
#[CoversClass(PlayInsightsServices::class)]
final class TilttekPlayInsightsBundleTest extends TestCase
{
    public function testTheAlias(): void
    {
        self::assertSame('tilttek_play_insights', $this->extension()->getAlias());
    }

    public function testTheCountsAreOnTheDefaultDoctrineConnectionByDefault(): void
    {
        $container = $this->load([]);

        self::assertSame(DbalTallyStore::class, (string) $container->getAlias(TallyStore::class));
        self::assertTrue($container->getAlias(TallyStore::class)->isPublic());
        self::assertEquals([new Reference('doctrine.dbal.default_connection')], $container->getDefinition(DbalTallyStore::class)->getArguments());
        self::assertEquals([new Reference('doctrine.dbal.default_connection')], $container->getDefinition(TalliesSchemaListener::class)->getArguments());
        self::assertSame([['event' => 'postGenerateSchema', 'connection' => 'default']], $container->getDefinition(TalliesSchemaListener::class)->getTag('doctrine.event_listener'));
        self::assertFalse($container->hasDefinition(InMemoryTallyStore::class));
    }

    public function testAnotherConnection(): void
    {
        $container = $this->load([['store' => 'doctrine', 'connection' => 'analytics']]);

        self::assertEquals([new Reference('doctrine.dbal.analytics_connection')], $container->getDefinition(DbalTallyStore::class)->getArguments());
        self::assertSame([['event' => 'postGenerateSchema', 'connection' => 'analytics']], $container->getDefinition(TalliesSchemaListener::class)->getTag('doctrine.event_listener'));
    }

    public function testTheCountsInMemory(): void
    {
        $container = $this->load([['store' => 'memory']]);

        self::assertSame(InMemoryTallyStore::class, (string) $container->getAlias(TallyStore::class));
        self::assertSame(InMemoryTallyStore::class, $container->getDefinition(InMemoryTallyStore::class)->getClass());
        self::assertTrue($container->getAlias(TallyStore::class)->isPublic());
        self::assertFalse($container->hasDefinition(DbalTallyStore::class));
        self::assertFalse($container->hasDefinition(TalliesSchemaListener::class));
    }

    public function testTheRecorderAndTheAggregatesCountInTheTimeZone(): void
    {
        $container = $this->load([['time_zone' => 'America/Toronto']]);
        $zone = new Definition(DateTimeZone::class, ['America/Toronto']);

        self::assertEquals([new Reference(TallyStore::class), new Reference('clock'), $zone], $container->getDefinition(PlayRecorder::class)->getArguments());
        self::assertEquals([new Reference(TallyStore::class), $zone], $container->getDefinition(PlayInsights::class)->getArguments());
        self::assertTrue($container->getDefinition(PlayRecorder::class)->isPublic());
        self::assertTrue($container->getDefinition(PlayInsights::class)->isPublic());
        self::assertEquals([new Definition(DateTimeZone::class, ['UTC'])], \array_slice($this->load([])->getDefinition(PlayInsights::class)->getArguments(), 1));
    }

    public function testTheObserverListensToTheQuestsCompleted(): void
    {
        $definition = $this->load([])->getDefinition(PlayTallies::class);

        self::assertEquals([new Reference(PlayRecorder::class)], $definition->getArguments());
        self::assertSame([['event' => QuestCompleted::class, 'method' => 'completed']], $definition->getTag('kernel.event_listener'));
        self::assertTrue($definition->isPublic());
    }

    public function testTheFourSeriesAreSourcesOfTheReports(): void
    {
        $container = $this->load([]);

        foreach ([QuestStepsSeries::class, BadgesByDaySeries::class, LevelDropOffSeries::class, DiceRolledSeries::class] as $series) {
            self::assertEquals([new Reference(PlayInsights::class)], $container->getDefinition($series)->getArguments());
            self::assertSame([['key' => $series::key()]], $container->getDefinition($series)->getTag(ReportingServices::SERIES_SOURCE_TAG));
        }
    }

    public function testDisabledRegistersNothing(): void
    {
        $container = $this->load([['enabled' => false]]);

        self::assertFalse($container->hasAlias(TallyStore::class));
        self::assertFalse($container->hasDefinition(PlayRecorder::class));
    }

    public function testATimeZoneOutsideTheDatabaseIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"Mars\\/Olympus" is not a time zone of the IANA database.');

        $this->load([['time_zone' => 'Mars/Olympus']]);
    }

    public function testATimeZoneIsText(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('is not a time zone of the IANA database.');

        $this->load([['time_zone' => 5]]);
    }

    public function testAnotherStoreIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['store' => 'redis']]);
    }

    public function testAnEmptyConnectionIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['connection' => '']]);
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
        $extension = new TilttekPlayInsightsBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
