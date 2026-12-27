<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\DependencyInjection;

use Doctrine\DBAL\Connection;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameNight\Contract\ShelfReader;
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

/**
 * The services of the bundle, from its configuration.
 *
 * @internal
 *
 * @phpstan-type GameShelfConfig array{
 *     entity_manager: string,
 *     catalog_store: string|null,
 *     shelf_access: string|null,
 *     member_directory: string|null,
 *     game_index: string|null,
 *     import_kinds: list<string>,
 *     layout: string,
 * }
 */
final class GameShelfServices
{
    private const string CONNECTION = 'tilttek_game_shelf.connection';

    private function __construct()
    {
    }

    /**
     * @param GameShelfConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        self::store($container, $config['entity_manager']);
        self::port($container, ShelfAccess::class, $config['shelf_access'], new Definition(NoShelfAccess::class));
        self::port($container, MemberDirectory::class, $config['member_directory'], new Definition(NoMemberDirectory::class));
        self::port($container, GameIndex::class, $config['game_index'], new Definition(CatalogGames::class, [new Reference(Catalog::class), new Reference(OpenGames::class)]));
        self::application($container, $config['catalog_store'], array_map(GameKind::from(...), $config['import_kinds']));
        self::screens($container, $config['layout'], null !== $config['catalog_store']);

        // The adapter of the game nights, when `tilttek/game-night` is installed.
        if (interface_exists(ShelfReader::class)) {
            $container->register(MemberShelves::class, MemberShelves::class)->setArguments([new Reference(NightGames::class)]);
        }

        // The privacy module, when `phil/privacy-bundle` is installed.
        if (interface_exists(PersonalDataEraser::class)) {
            $container->register(GameShelfPrivacy::class, GameShelfPrivacy::class)
                ->setArguments([new Reference(ShelfStore::class), new Reference(ShelfRegistry::class), new Reference(ShelfForgetter::class)])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function store(ContainerBuilder $container, string $manager): void
    {
        // The connection of the entity manager that maps the tables, so that the two never differ.
        $container->register(self::CONNECTION, Connection::class)
            ->setFactory([new Reference(\sprintf('doctrine.orm.%s_entity_manager', $manager)), 'getConnection']);

        $container->register(DbalShelfStore::class, DbalShelfStore::class)->setArguments([new Reference(self::CONNECTION)]);
        $container->setAlias(ShelfStore::class, DbalShelfStore::class)->setPublic(true);
        $container->setAlias(ShelfRegistry::class, DbalShelfStore::class)->setPublic(true);
        $container->register(ExactIdentifiersListener::class, ExactIdentifiersListener::class)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
    }

    /**
     * @param list<GameKind> $kinds
     */
    private static function application(ContainerBuilder $container, ?string $catalogStore, array $kinds): void
    {
        $catalog = new Reference(Catalog::class);
        $shelves = new Reference(GameShelves::class);
        $registry = new Reference(ShelfRegistry::class);
        $observer = new Reference(ShelfObserver::class);

        // The import finds the games in the store itself, which `Catalog` does not give.
        if (null !== $catalogStore) {
            $container->register(Catalog::class, Catalog::class)->setArguments([new Reference($catalogStore), new Reference('clock')])->setPublic(true);
            $container->register(CollectionImporter::class, CollectionImporter::class)->setArguments([new Reference($catalogStore)]);
            $container->register(CollectionImports::class, CollectionImports::class)
                ->setArguments([$shelves, new Reference(CollectionImporter::class), $kinds])
                ->setPublic(true);
        }

        $container->register(DispatchedEvents::class, DispatchedEvents::class)
            ->setArguments([new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)]);
        $container->setAlias(ShelfObserver::class, DispatchedEvents::class);
        $container->register(GameShelves::class, GameShelves::class)
            ->setArguments([new Reference(ShelfStore::class), $catalog, $observer])
            ->setPublic(true);
        $container->register(OpenGames::class, OpenGames::class)->setArguments([$catalog]);
        $container->register(WishOrder::class, WishOrder::class)->setArguments([$shelves]);
        $container->register(Sharing::class, Sharing::class)->setArguments([$shelves, $registry])->setPublic(true);
        $container->register(NightGames::class, NightGames::class)->setArguments([$registry])->setPublic(true);
        $container->register(ShelfForgetter::class, ShelfForgetter::class)
            ->setArguments([new Reference(ShelfStore::class), $registry, $observer])
            ->setPublic(true);
    }

    private static function screens(ContainerBuilder $container, string $layout, bool $imports): void
    {
        $access = new Reference(ShelfAccess::class);
        $index = new Reference(GameIndex::class);
        $shelves = new Reference(GameShelves::class);
        $games = new Reference(OpenGames::class);
        $forms = new Reference('form.factory');
        $translator = new Reference('translator');
        $screens = new Reference(Screens::class);
        $lines = new Reference(ShelfLines::class);
        $container->register(ShelfLines::class, ShelfLines::class)->setArguments([$index, $games, new Reference(MemberDirectory::class), $translator]);
        $container->register(Screens::class, Screens::class)->setArguments([
            $access,
            new Reference('twig'),
            new Reference('security.csrf.token_manager'),
            new Reference('router'),
            $translator,
            $layout,
            $imports,
        ]);

        self::controller($container, CopiesController::class, [$screens, $shelves, $lines, $games, $forms]);
        self::controller($container, WishesController::class, [$screens, $shelves, new Reference(WishOrder::class), $lines, $games, $forms]);
        self::controller($container, NotesController::class, [$screens, $shelves, $lines, $games, $forms]);
        self::controller($container, GamesController::class, [$screens, $index]);
        self::controller($container, SharingController::class, [$screens, $shelves, new Reference(ShelfRegistry::class), new Reference(Sharing::class), $forms]);
        self::controller($container, FilesController::class, [$screens, $shelves, $lines, $forms, $imports ? new Reference(CollectionImports::class) : null]);
        self::controller($container, MembersController::class, [$screens, $access, $shelves, $lines]);
    }

    /**
     * @param class-string $contract
     */
    private static function port(ContainerBuilder $container, string $contract, ?string $service, Definition $default): void
    {
        if (null === $service) {
            $service = (string) $default->getClass();
            $container->setDefinition($service, $default);
        }

        $container->setAlias($contract, $service);
    }

    /**
     * @param class-string         $class
     * @param list<Reference|null> $arguments
     */
    private static function controller(ContainerBuilder $container, string $class, array $arguments): void
    {
        $container->register($class, $class)->setArguments($arguments)->addTag('controller.service_arguments')->setPublic(true);
    }
}
