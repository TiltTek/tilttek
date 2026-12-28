<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Contract\CatalogStore;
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
use Tilttek\PlayLogBundle\TilttekPlayLogBundle;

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
            DispatchedEvents::class => [new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            PlayLog::class => [$store, new Reference(Catalog::class), new Reference(PlayObserver::class), null],
            PlayStatistics::class => [$store],
            PlayReader::class => [$log, $catalog, $access],
            SeatType::class => [$translator],
            PlayLines::class => [$games, $directory, $access, $translator],
            PlayExport::class => [$reader, $lines],
            Screens::class => [$access, $reader, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig'],
            PlayLogPrivacy::class => [$log, $catalog, $access],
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
        ]);

        self::assertEquals([new Reference('doctrine.orm.games_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_play_log.connection')->getFactory());
        self::assertSame(['app.access', 'app.players', 'app.search'], [(string) $container->getAlias(PlayerAccess::class), (string) $container->getAlias(PlayerDirectory::class), (string) $container->getAlias(GameIndex::class)]);
        self::assertFalse($container->hasDefinition(NoPlayerAccess::class));
        self::assertEquals([[new Reference('app.games'), new Reference('clock')], true], [$container->getDefinition(Catalog::class)->getArguments(), $container->getDefinition(Catalog::class)->isPublic()]);
        self::assertEquals(new Reference('app.friends'), $container->getDefinition(PlayLog::class)->getArgument(3));
        self::assertSame('app.html.twig', $container->getDefinition(Screens::class)->getArgument(6));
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

    /**
     * Symfony Flex shows this text alone, and the container does not build before it is followed.
     */
    public function testTheRecipeAsksForTheCatalogueFirst(): void
    {
        $manifest = json_decode((string) file_get_contents(\dirname(__DIR__, 2).'/recipe/0.1/manifest.json'), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($manifest);
        self::assertArrayHasKey('post-install-output', $manifest);
        self::assertIsArray($manifest['post-install-output']);
        $first = $manifest['post-install-output'][0] ?? null;
        self::assertIsString($first);

        foreach (['Before anything else', 'catalog_store', 'tilttek_play_log.yaml', CatalogStore::class, Catalog::class.'<'] as $named) {
            self::assertStringContainsString($named, $first);
        }
    }
}
