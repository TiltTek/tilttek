<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit;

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
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameShelf\Contract\ShelfObserver;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelfBundle\Application\CatalogGames;
use Tilttek\GameShelfBundle\Application\CollectionImports;
use Tilttek\GameShelfBundle\Application\Contract\GameIndex;
use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Application\DispatchedEvents;
use Tilttek\GameShelfBundle\Application\NightGames;
use Tilttek\GameShelfBundle\Application\NoMemberDirectory;
use Tilttek\GameShelfBundle\Application\NoShelfAccess;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Application\Sharing;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;
use Tilttek\GameShelfBundle\Application\WishOrder;
use Tilttek\GameShelfBundle\Infrastructure\DependencyInjection\GameShelfServices;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameShelfBundle\Infrastructure\Http\CopiesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\FilesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\GamesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\MembersController;
use Tilttek\GameShelfBundle\Infrastructure\Http\NotesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\Screens;
use Tilttek\GameShelfBundle\Infrastructure\Http\SharingController;
use Tilttek\GameShelfBundle\Infrastructure\Http\ShelfLines;
use Tilttek\GameShelfBundle\Infrastructure\Http\WishesController;
use Tilttek\GameShelfBundle\Infrastructure\Night\MemberShelves;
use Tilttek\GameShelfBundle\Infrastructure\Privacy\GameShelfPrivacy;
use Tilttek\GameShelfBundle\TilttekGameShelfBundle;

#[CoversClass(GameShelfServices::class)]
#[CoversClass(TilttekGameShelfBundle::class)]
final class TilttekGameShelfBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);
        [$store, $registry, $shelves, $access, $directory, $index, $games, $catalog, $translator, $forms, $screens, $lines, $observer] = array_map(static fn (string $id): Reference => new Reference($id), [
            ShelfStore::class, ShelfRegistry::class, GameShelves::class, ShelfAccess::class, MemberDirectory::class, GameIndex::class, OpenGames::class, Catalog::class,
            'translator', 'form.factory', Screens::class, ShelfLines::class, ShelfObserver::class,
        ]);

        self::assertSame('tilttek_game_shelf', $this->extension()->getAlias());
        self::assertEquals([new Reference('doctrine.orm.default_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_game_shelf.connection')->getFactory());

        foreach ([ShelfStore::class, ShelfRegistry::class] as $contract) {
            self::assertSame([DbalShelfStore::class, true], [(string) $container->getAlias($contract), $container->getAlias($contract)->isPublic()]);
        }

        self::assertSame(DispatchedEvents::class, (string) $container->getAlias(ShelfObserver::class));
        self::assertSame(['doctrine.event_listener' => [['event' => 'loadClassMetadata']]], $container->getDefinition(ExactIdentifiersListener::class)->getTags());

        foreach ([Catalog::class, CollectionImporter::class, CollectionImports::class] as $service) {
            self::assertFalse($container->hasDefinition($service), $service);
        }

        foreach ([ShelfAccess::class => NoShelfAccess::class, MemberDirectory::class => NoMemberDirectory::class, GameIndex::class => CatalogGames::class] as $contract => $class) {
            self::assertSame([$class, $class], [(string) $container->getAlias($contract), $container->getDefinition($class)->getClass()]);
        }

        foreach ([
            DbalShelfStore::class => [new Reference('tilttek_game_shelf.connection')],
            CatalogGames::class => [$catalog, $games],
            DispatchedEvents::class => [new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            GameShelves::class => [$store, $catalog, $observer],
            OpenGames::class => [$catalog],
            WishOrder::class => [$shelves],
            Sharing::class => [$shelves, $registry],
            NightGames::class => [$registry],
            ShelfForgetter::class => [$store, $registry, $observer],
            MemberShelves::class => [new Reference(NightGames::class)],
            GameShelfPrivacy::class => [$store, $registry, new Reference(ShelfForgetter::class)],
            ShelfLines::class => [$index, $games, $directory, $translator],
            Screens::class => [$access, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig', false],
        ] as $class => $arguments) {
            self::assertEquals($arguments, $container->getDefinition($class)->getArguments(), $class);
        }

        foreach ([GameShelves::class, Sharing::class, NightGames::class, ShelfForgetter::class] as $service) {
            self::assertTrue($container->getDefinition($service)->isPublic(), $service);
        }

        foreach ([
            CopiesController::class => [$screens, $shelves, $lines, $games, $forms],
            WishesController::class => [$screens, $shelves, new Reference(WishOrder::class), $lines, $games, $forms],
            NotesController::class => [$screens, $shelves, $lines, $games, $forms],
            GamesController::class => [$screens, $index],
            SharingController::class => [$screens, $shelves, $registry, new Reference(Sharing::class), $forms],
            FilesController::class => [$screens, $shelves, $lines, $forms, null],
            MembersController::class => [$screens, $access, $shelves, $lines],
        ] as $class => $arguments) {
            $controller = $container->getDefinition($class);
            self::assertEquals($arguments, $controller->getArguments(), $class);
            self::assertSame([['controller.service_arguments' => [[]]], true], [$controller->getTags(), $controller->isPublic()], $class);
        }

        self::assertSame(['phil_privacy.exporter', 'phil_privacy.eraser'], array_keys($container->getDefinition(GameShelfPrivacy::class)->getTags()));
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'entity_manager' => 'games',
            'catalog_store' => 'app.games',
            'shelf_access' => 'app.access',
            'member_directory' => 'app.members',
            'game_index' => 'app.search',
            'import_kinds' => ['board', 'role-playing'],
            'layout' => 'app.html.twig',
        ]);

        self::assertEquals([new Reference('doctrine.orm.games_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_game_shelf.connection')->getFactory());
        self::assertSame(['app.access', 'app.members', 'app.search'], array_map(static fn (string $contract): string => (string) $container->getAlias($contract), [ShelfAccess::class, MemberDirectory::class, GameIndex::class]));
        self::assertFalse($container->hasDefinition(NoShelfAccess::class));
        self::assertEquals([[new Reference('app.games'), new Reference('clock')], true], [$container->getDefinition(Catalog::class)->getArguments(), $container->getDefinition(Catalog::class)->isPublic()]);
        self::assertEquals([new Reference('app.games')], $container->getDefinition(CollectionImporter::class)->getArguments());
        self::assertEquals([[new Reference(GameShelves::class), new Reference(CollectionImporter::class), [GameKind::Board, GameKind::RolePlaying]], true], [$container->getDefinition(CollectionImports::class)->getArguments(), $container->getDefinition(CollectionImports::class)->isPublic()]);
        self::assertEquals(['app.html.twig', true, new Reference(CollectionImports::class)], [$container->getDefinition(Screens::class)->getArgument(5), $container->getDefinition(Screens::class)->getArgument(6), $container->getDefinition(FilesController::class)->getArgument(4)]);
        self::assertSame(GameKind::cases(), $this->load(['catalog_store' => 'app.games'])->getDefinition(CollectionImports::class)->getArgument(2));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no entity manager' => [['entity_manager' => ''], 'entity_manager'];
        yield 'no layout' => [['layout' => ''], 'layout'];
        yield 'no kind of game' => [['import_kinds' => []], 'import_kinds'];
        yield 'an unknown kind of game' => [['import_kinds' => ['video']], 'import_kinds.0'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refused')]
    public function testAnOptionOutOfItsBoundsIsRefused(array $config, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"tilttek_game_shelf.'.$option.'"');

        $this->load($config);
    }

    public function testTheTablesAreMappedOnTheEntityManagerNamed(): void
    {
        $mapping = ['type' => 'attribute', 'is_bundle' => false, 'dir' => \dirname(__DIR__, 2).'/src/Domain/Model', 'prefix' => 'Tilttek\GameShelfBundle\Domain\Model'];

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
                $container->loadFromExtension('tilttek_game_shelf', $config);
            }

            $extension = $this->extension();
            self::assertInstanceOf(PrependExtensionInterface::class, $extension);
            $extension->prepend($container);
            self::assertSame([['orm' => ['entity_managers' => [$manager => ['mappings' => ['TilttekGameShelf' => $mapping]]]]]], $container->getExtensionConfig('doctrine'));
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
        return new TilttekGameShelfBundle()->getContainerExtension() ?? self::fail('The bundle has an extension.');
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

        foreach (['Before anything else', 'catalog_store', 'tilttek_game_shelf.yaml', CatalogStore::class, Catalog::class.'<'] as $named) {
            self::assertStringContainsString($named, $first);
        }
    }
}
