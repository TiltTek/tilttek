<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit;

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
use Tilttek\GameNight\Choice\GameChooser;
use Tilttek\GameNight\Contract\NightObserver;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Contract\ShelfReader;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\NightPlays;
use Tilttek\GameNightBundle\Application\Candidates;
use Tilttek\GameNightBundle\Application\CatalogGames;
use Tilttek\GameNightBundle\Application\ConfiguredVenues;
use Tilttek\GameNightBundle\Application\Contract\ClubLibrary;
use Tilttek\GameNightBundle\Application\Contract\GameIndex;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\Contract\VenueDirectory;
use Tilttek\GameNightBundle\Application\DispatchedEvents;
use Tilttek\GameNightBundle\Application\NightForgetter;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Application\NoClubLibrary;
use Tilttek\GameNightBundle\Application\NoMemberDirectory;
use Tilttek\GameNightBundle\Application\NoNightAccess;
use Tilttek\GameNightBundle\Application\NoShelves;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Infrastructure\DependencyInjection\GameNightServices;
use Tilttek\GameNightBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\DbalNightStore;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameNightBundle\Infrastructure\Form\PlayedType;
use Tilttek\GameNightBundle\Infrastructure\Http\GamesController;
use Tilttek\GameNightBundle\Infrastructure\Http\NightLines;
use Tilttek\GameNightBundle\Infrastructure\Http\NightsController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlanningController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlaysController;
use Tilttek\GameNightBundle\Infrastructure\Http\Screens;
use Tilttek\GameNightBundle\Infrastructure\Http\SignUpController;
use Tilttek\GameNightBundle\Infrastructure\Http\TablesController;
use Tilttek\GameNightBundle\Infrastructure\Privacy\GameNightPrivacy;
use Tilttek\GameNightBundle\Infrastructure\Twig\GameNightExtension;
use Tilttek\GameNightBundle\Infrastructure\Twig\KitComponents;
use Tilttek\GameNightBundle\TilttekGameNightBundle;

#[CoversClass(KitSubdirectoryPass::class)]
#[CoversClass(GameNightServices::class)]
#[CoversClass(TilttekGameNightBundle::class)]
final class TilttekGameNightBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);
        [$store, $nights, $game, $reader, $forgetter, $access, $directory, $venues, $index, $games, $catalog, $clock, $translator, $forms, $screens, $lines] = array_map(static fn (string $id): Reference => new Reference($id), [
            NightStore::class, NightCatalog::class, GameNights::class, NightReader::class, NightForgetter::class, NightAccess::class, MemberDirectory::class, VenueDirectory::class,
            GameIndex::class, OpenGames::class, Catalog::class, 'clock', 'translator', 'form.factory', Screens::class, NightLines::class,
        ]);

        self::assertSame('tilttek_game_night', $this->extension()->getAlias());
        self::assertEquals([new Reference('doctrine.orm.default_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_game_night.connection')->getFactory());

        foreach ([NightStore::class, NightCatalog::class] as $contract) {
            self::assertSame([DbalNightStore::class, true], [(string) $container->getAlias($contract), $container->getAlias($contract)->isPublic()]);
        }

        self::assertSame(DispatchedEvents::class, (string) $container->getAlias(NightObserver::class));
        self::assertSame(['doctrine.event_listener' => [['event' => 'loadClassMetadata']]], $container->getDefinition(ExactIdentifiersListener::class)->getTags());
        self::assertFalse($container->hasDefinition(Catalog::class));
        self::assertFalse($container->hasDefinition(NightPlays::class));

        foreach ([
            NightAccess::class => NoNightAccess::class,
            MemberDirectory::class => NoMemberDirectory::class,
            VenueDirectory::class => ConfiguredVenues::class,
            GameIndex::class => CatalogGames::class,
            ClubLibrary::class => NoClubLibrary::class,
            ShelfReader::class => NoShelves::class,
        ] as $contract => $class) {
            self::assertSame([$class, $class], [(string) $container->getAlias($contract), $container->getDefinition($class)->getClass()]);
        }

        foreach ([
            DbalNightStore::class => [new Reference('tilttek_game_night.connection')],
            ConfiguredVenues::class => [[]],
            CatalogGames::class => [$catalog, $games],
            DispatchedEvents::class => [new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            GameNights::class => [$store, $clock, $catalog, new Reference(NightObserver::class)],
            GameChooser::class => [$catalog, new Reference(ShelfReader::class)],
            OpenGames::class => [$catalog],
            Candidates::class => [$store, $clock, $catalog],
            NightReader::class => [$store, $nights, $access, $clock],
            NightForgetter::class => [$game, $store, $nights],
            KitComponents::class => [null],
            GameNightExtension::class => [new Reference(KitComponents::class)],
            PlayedType::class => [$translator],
            NightLines::class => [$reader, $index, $directory, $venues, $clock, $translator],
            Screens::class => [$access, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig'],
            GameNightPrivacy::class => [$nights, $forgetter],
        ] as $class => $arguments) {
            self::assertEquals($arguments, $container->getDefinition($class)->getArguments(), $class);
        }

        foreach ([GameNights::class, GameChooser::class, NightReader::class, NightForgetter::class] as $service) {
            self::assertTrue($container->getDefinition($service)->isPublic(), $service);
        }

        foreach ([
            NightsController::class => [$screens, $reader, $lines],
            SignUpController::class => [$screens, $game, $reader],
            PlanningController::class => [$screens, $game, $reader, $nights, $lines, $games, $access, $directory, $venues, $forms, $clock, $translator, false],
            TablesController::class => [$screens, $game, $reader, $lines, $games, $directory, $forms],
            GamesController::class => [$screens, new Reference(Candidates::class), $reader, $lines, $index, new Reference(GameChooser::class), new Reference(ClubLibrary::class), $games, false],
            PlaysController::class => [$screens, $reader, $lines, $games, $forms, $clock, null],
        ] as $class => $arguments) {
            $controller = $container->getDefinition($class);
            self::assertEquals($arguments, $controller->getArguments(), $class);
            self::assertSame([['controller.service_arguments' => [[]]], true], [$controller->getTags(), $controller->isPublic()], $class);
        }

        self::assertSame(['phil_privacy.exporter', 'phil_privacy.eraser'], array_keys($container->getDefinition(GameNightPrivacy::class)->getTags()));
        self::assertSame(['twig.attribute_extension', 'twig.runtime'], array_keys($container->getDefinition(GameNightExtension::class)->getTags()));
        self::assertSame(['form.type'], array_keys($container->getDefinition(PlayedType::class)->getTags()));
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'entity_manager' => 'games',
            'catalog_store' => 'app.games',
            'night_access' => 'app.access',
            'member_directory' => 'app.members',
            'venue_directory' => 'app.venues',
            'game_index' => 'app.search',
            'club_library' => 'app.library',
            'shelf_reader' => 'app.shelves',
            'play_journal' => 'app.plays',
            'layout' => 'app.html.twig',
            'kit_subdirectory' => 'kit',
        ]);

        self::assertEquals([new Reference('doctrine.orm.games_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_game_night.connection')->getFactory());
        self::assertSame(
            ['app.access', 'app.members', 'app.venues', 'app.search', 'app.library', 'app.shelves'],
            array_map(static fn (string $contract): string => (string) $container->getAlias($contract), [NightAccess::class, MemberDirectory::class, VenueDirectory::class, GameIndex::class, ClubLibrary::class, ShelfReader::class]),
        );
        self::assertFalse($container->hasDefinition(NoNightAccess::class));
        self::assertEquals([[new Reference('app.games'), new Reference('clock')], true], [$container->getDefinition(Catalog::class)->getArguments(), $container->getDefinition(Catalog::class)->isPublic()]);
        self::assertEquals([[new Reference(NightStore::class), new Reference('clock'), new Reference(Catalog::class), new Reference('app.plays')], true], [$container->getDefinition(NightPlays::class)->getArguments(), $container->getDefinition(NightPlays::class)->isPublic()]);
        self::assertEquals([true, true, new Reference(NightPlays::class)], [$container->getDefinition(PlanningController::class)->getArgument(12), $container->getDefinition(GamesController::class)->getArgument(8), $container->getDefinition(PlaysController::class)->getArgument(6)]);
        self::assertSame(['app.html.twig', 'kit'], [$container->getDefinition(Screens::class)->getArgument(5), $container->getDefinition(KitComponents::class)->getArgument(0)]);
        self::assertSame([['club-1' => 'The club', 'A.b:c_d' => 'Elsewhere']], $this->load(['venues' => ['club-1' => 'The club', 'A.b:c_d' => 'Elsewhere']])->getDefinition(ConfiguredVenues::class)->getArguments());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no entity manager' => [['entity_manager' => ''], 'entity_manager'];
        yield 'no layout' => [['layout' => ''], 'layout'];
        yield 'a venue without a name' => [['venues' => ['club' => '']], 'venues.club'];
        yield 'venues in a list' => [['venues' => ['The club']], 'venues'];
        yield 'one of the venues' => [['venues' => ['club' => 'The club', 'my café' => 'The café']], 'venues'];
        yield 'an identifier too long' => [['venues' => [str_repeat('a', 129) => 'The club']], 'venues'];
        yield 'a line after it' => [['venues' => ["club\n" => 'The club']], 'venues'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refused')]
    public function testAnOptionOutOfItsBoundsIsRefused(array $config, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"tilttek_game_night.'.$option.'"');

        $this->load($config);
    }

    public function testTheTablesAreMappedOnTheEntityManagerNamed(): void
    {
        $mapping = ['type' => 'attribute', 'is_bundle' => false, 'dir' => \dirname(__DIR__, 2).'/src/Domain/Model', 'prefix' => 'Tilttek\GameNightBundle\Domain\Model'];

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
                $container->loadFromExtension('tilttek_game_night', $config);
            }

            $extension = $this->extension();
            self::assertInstanceOf(PrependExtensionInterface::class, $extension);
            $extension->prepend($container);
            self::assertSame([['orm' => ['entity_managers' => [$manager => ['mappings' => ['TilttekGameNight' => $mapping]]]]]], $container->getExtensionConfig('doctrine'));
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
        new TilttekGameNightBundle()->build($container);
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
        return new TilttekGameNightBundle()->getContainerExtension() ?? self::fail('The bundle has an extension.');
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
