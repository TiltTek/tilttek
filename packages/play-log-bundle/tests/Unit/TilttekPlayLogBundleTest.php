<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\GameCatalog\Catalog;
use Tilttek\PlayLog\Contract\PlayObserver;
use Tilttek\PlayLog\Contract\PlayStore;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayStatistics;
use Tilttek\PlayLogBundle\Application\CatalogGames;
use Tilttek\PlayLogBundle\Application\Contract\GameIndex;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;
use Tilttek\PlayLogBundle\Application\DispatchedEvents;
use Tilttek\PlayLogBundle\Application\NoPlayerAccess;
use Tilttek\PlayLogBundle\Application\NoPlayerDirectory;
use Tilttek\PlayLogBundle\Application\PlayReader;
use Tilttek\PlayLogBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\PlayLogBundle\Infrastructure\DependencyInjection\PlayLogServices;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\PlayLogBundle\Infrastructure\Form\SeatType;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlayExport;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlayLines;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlaysController;
use Tilttek\PlayLogBundle\Infrastructure\Http\Screens;
use Tilttek\PlayLogBundle\Infrastructure\Http\SeatsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\StatisticsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\WritingController;
use Tilttek\PlayLogBundle\Infrastructure\Privacy\PlayLogPrivacy;
use Tilttek\PlayLogBundle\Infrastructure\Twig\KitComponents;
use Tilttek\PlayLogBundle\Infrastructure\Twig\PlayLogExtension;
use Tilttek\PlayLogBundle\TilttekPlayLogBundle;

#[CoversClass(KitSubdirectoryPass::class)]
#[CoversClass(PlayLogServices::class)]
#[CoversClass(TilttekPlayLogBundle::class)]
final class TilttekPlayLogBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);
        [$store, $catalog, $log, $reader, $access, $directory, $games, $translator, $screens, $lines] = array_map(static fn (string $id): Reference => new Reference($id), [PlayStore::class, PlayCatalog::class, PlayLog::class, PlayReader::class, PlayerAccess::class, PlayerDirectory::class, GameIndex::class, 'translator', Screens::class, PlayLines::class]);

        self::assertSame('tilttek_play_log', $this->extension()->getAlias());
        self::assertEquals([new Reference('doctrine.orm.default_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_play_log.connection')->getFactory());
        self::assertSame([DbalPlayStore::class, true, DbalPlayStore::class], [(string) $container->getAlias(PlayStore::class), $container->getAlias(PlayStore::class)->isPublic(), (string) $container->getAlias(PlayCatalog::class)]);
        self::assertSame(DispatchedEvents::class, (string) $container->getAlias(PlayObserver::class));
        self::assertSame(['doctrine.event_listener' => [['event' => 'loadClassMetadata']]], $container->getDefinition(ExactIdentifiersListener::class)->getTags());
        self::assertFalse($container->hasDefinition(Catalog::class));

        foreach ([PlayerAccess::class => NoPlayerAccess::class, PlayerDirectory::class => NoPlayerDirectory::class, GameIndex::class => CatalogGames::class] as $contract => $class) {
            self::assertSame([$class, $class], [(string) $container->getAlias($contract), $container->getDefinition($class)->getClass()]);
        }

        foreach ([
            DbalPlayStore::class => [new Reference('tilttek_play_log.connection')],
            CatalogGames::class => [new Reference(Catalog::class)],
            DispatchedEvents::class => [new Reference('event_dispatcher')],
            PlayLog::class => [$store, new Reference(Catalog::class), new Reference(PlayObserver::class), null],
            PlayStatistics::class => [$store],
            PlayReader::class => [$log, $catalog, $access],
            KitComponents::class => [null],
            PlayLogExtension::class => [new Reference(KitComponents::class)],
            SeatType::class => [$translator],
            PlayLines::class => [$games, $directory, $access, $translator],
            PlayExport::class => [$reader, $lines],
            Screens::class => [$access, $reader, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig'],
            PlayLogPrivacy::class => [$log, $catalog],
        ] as $class => $arguments) {
            self::assertEquals($arguments, $container->getDefinition($class)->getArguments(), $class);
        }

        foreach ([PlayLog::class, PlayStatistics::class, PlayReader::class] as $service) {
            self::assertTrue($container->getDefinition($service)->isPublic(), $service);
        }

        foreach ([
            PlaysController::class => [$screens, $reader, $lines, new Reference(PlayExport::class), $access],
            SeatsController::class => [$screens, $log, $reader, $lines],
            StatisticsController::class => [$screens, new Reference(PlayStatistics::class), $lines, $access],
            WritingController::class => [$screens, $log, $reader, $lines, new Reference(Catalog::class), $games, $directory, $access, new Reference('form.factory'), $translator],
        ] as $class => $arguments) {
            $controller = $container->getDefinition($class);
            self::assertEquals($arguments, $controller->getArguments(), $class);
            self::assertSame([['controller.service_arguments' => [[]]], true], [$controller->getTags(), $controller->isPublic()], $class);
        }

        self::assertSame(['phil_privacy.exporter', 'phil_privacy.eraser'], array_keys($container->getDefinition(PlayLogPrivacy::class)->getTags()));
        self::assertSame(['twig.attribute_extension', 'twig.runtime'], array_keys($container->getDefinition(PlayLogExtension::class)->getTags()));
        self::assertSame(['form.type'], array_keys($container->getDefinition(SeatType::class)->getTags()));
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'entity_manager' => 'games',
            'catalog_store' => 'app.games',
            'player_access' => 'app.access',
            'player_directory' => 'app.players',
            'game_index' => 'app.search',
            'player_consent' => 'app.friends',
            'layout' => 'app.html.twig',
            'kit_subdirectory' => 'kit',
        ]);

        self::assertEquals([new Reference('doctrine.orm.games_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_play_log.connection')->getFactory());
        self::assertSame(['app.access', 'app.players', 'app.search'], [(string) $container->getAlias(PlayerAccess::class), (string) $container->getAlias(PlayerDirectory::class), (string) $container->getAlias(GameIndex::class)]);
        self::assertFalse($container->hasDefinition(NoPlayerAccess::class));
        self::assertEquals([[new Reference('app.games'), new Reference('clock')], true], [$container->getDefinition(Catalog::class)->getArguments(), $container->getDefinition(Catalog::class)->isPublic()]);
        self::assertEquals(new Reference('app.friends'), $container->getDefinition(PlayLog::class)->getArgument(3));
        self::assertSame(['app.html.twig', 'kit'], [$container->getDefinition(Screens::class)->getArgument(6), $container->getDefinition(KitComponents::class)->getArgument(0)]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no entity manager' => [['entity_manager' => ''], 'entity_manager'];
        yield 'no layout' => [['layout' => ''], 'layout'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refused')]
    public function testAnOptionOutOfItsBoundsIsRefused(array $config, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"tilttek_play_log.'.$option.'"');

        $this->load($config);
    }

    public function testTheTablesAreMappedOnTheEntityManagerNamed(): void
    {
        $mapping = ['type' => 'attribute', 'is_bundle' => false, 'dir' => \dirname(__DIR__, 2).'/src/Domain/Model', 'prefix' => 'Tilttek\PlayLogBundle\Domain\Model'];

        foreach ([
            [[], 'default'],
            [[['entity_manager' => 'games']], 'games'],
            [[['entity_manager' => 'games'], ['layout' => 'app.html.twig']], 'games'],
            [[['entity_manager' => 'games'], ['entity_manager' => 'tables']], 'tables'],
            [[['entity_manager' => '%manager%']], 'games'],
        ] as [$configs, $manager]) {
            $container = new ContainerBuilder();
            $container->setParameter('manager', 'games');
            $container->registerExtension($this->doctrine());

            $container->registerExtension($this->extension());

            foreach ($configs as $config) {
                $container->loadFromExtension('tilttek_play_log', $config);
            }

            $extension = $this->extension();
            self::assertInstanceOf(PrependExtensionInterface::class, $extension);
            $extension->prepend($container);
            self::assertSame([['orm' => ['entity_managers' => [$manager => ['mappings' => ['TilttekPlayLog' => $mapping]]]]]], $container->getExtensionConfig('doctrine'));
        }

        $without = new ContainerBuilder();
        $extension = $this->extension();
        self::assertInstanceOf(PrependExtensionInterface::class, $extension);
        $extension->prepend($without);
        self::assertSame([], $without->getExtensionConfig('doctrine'));
    }

    public function testTheKitIsNamedAfterTheToolkit(): void
    {
        /** @param array<string, mixed> $config */
        $directory = function (array $config, mixed $toolkit): mixed {
            $container = $this->load($config);

            if (null !== $toolkit) {
                $container->setParameter(KitSubdirectoryPass::TOOLKIT_SUBDIRECTORY, \is_string($toolkit) ? $toolkit : []);
            }

            new KitSubdirectoryPass()->process($container);

            return $container->getDefinition(KitComponents::class)->getArgument(0);
        };

        self::assertSame(['ui', '', '', 'kit', ''], [$directory([], 'ui'), $directory([], null), $directory([], []), $directory(['kit_subdirectory' => 'kit'], 'ui'), $directory(['kit_subdirectory' => ''], 'ui')]);

        $empty = new ContainerBuilder();
        new KitSubdirectoryPass()->process($empty);
        self::assertFalse($empty->hasDefinition(KitComponents::class));

        $container = new ContainerBuilder();
        new TilttekPlayLogBundle()->build($container);
        self::assertContains(KitSubdirectoryPass::class, array_map(get_class(...), $container->getCompilerPassConfig()->getBeforeOptimizationPasses()));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $this->extension()->load([$config], $container);

        return $container;
    }

    private function extension(): ExtensionInterface
    {
        return new TilttekPlayLogBundle()->getContainerExtension() ?? self::fail('The bundle has an extension.');
    }

    private function doctrine(): ExtensionInterface
    {
        return new class extends Extension {
            #[Override]
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            #[Override]
            public function getAlias(): string
            {
                return 'doctrine';
            }
        };
    }
}
