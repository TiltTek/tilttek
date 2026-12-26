<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\DependencyInjection;

use Doctrine\DBAL\Connection;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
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

/**
 * The services of the bundle, from its configuration.
 *
 * @internal
 *
 * @phpstan-type GameNightConfig array{
 *     entity_manager: string,
 *     catalog_store: string|null,
 *     night_access: string|null,
 *     member_directory: string|null,
 *     venues: array<string, string>,
 *     venue_directory: string|null,
 *     game_index: string|null,
 *     club_library: string|null,
 *     shelf_reader: string|null,
 *     play_journal: string|null,
 *     layout: string,
 *     kit_subdirectory: string|null,
 * }
 */
final class GameNightServices
{
    private const string CONNECTION = 'tilttek_game_night.connection';

    private function __construct()
    {
    }

    /**
     * @param GameNightConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        self::store($container, $config['entity_manager']);
        self::port($container, NightAccess::class, $config['night_access'], new Definition(NoNightAccess::class));
        self::port($container, MemberDirectory::class, $config['member_directory'], new Definition(NoMemberDirectory::class));
        self::port($container, VenueDirectory::class, $config['venue_directory'], new Definition(ConfiguredVenues::class, [$config['venues']]));
        self::port($container, GameIndex::class, $config['game_index'], new Definition(CatalogGames::class, [new Reference(Catalog::class), new Reference(OpenGames::class)]));
        self::port($container, ClubLibrary::class, $config['club_library'], new Definition(NoClubLibrary::class));
        self::port($container, ShelfReader::class, $config['shelf_reader'], new Definition(NoShelves::class));
        self::application($container, $config['catalog_store'], $config['play_journal']);
        self::screens($container, $config['layout'], $config['kit_subdirectory'], null !== $config['play_journal']);

        // The privacy module, when `phil/privacy-bundle` is installed.
        if (interface_exists(PersonalDataEraser::class)) {
            $container->register(GameNightPrivacy::class, GameNightPrivacy::class)
                ->setArguments([new Reference(NightCatalog::class), new Reference(NightForgetter::class)])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function store(ContainerBuilder $container, string $manager): void
    {
        // The connection of the entity manager that maps the tables, so that the two never differ.
        $container->register(self::CONNECTION, Connection::class)
            ->setFactory([new Reference(\sprintf('doctrine.orm.%s_entity_manager', $manager)), 'getConnection']);

        $container->register(DbalNightStore::class, DbalNightStore::class)->setArguments([new Reference(self::CONNECTION)]);
        $container->setAlias(NightStore::class, DbalNightStore::class)->setPublic(true);
        $container->setAlias(NightCatalog::class, DbalNightStore::class)->setPublic(true);
        $container->register(ExactIdentifiersListener::class, ExactIdentifiersListener::class)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
    }

    private static function application(ContainerBuilder $container, ?string $catalogStore, ?string $journal): void
    {
        $clock = new Reference('clock');
        $store = new Reference(NightStore::class);
        $nights = new Reference(NightCatalog::class);
        $catalog = new Reference(Catalog::class);

        if (null !== $catalogStore) {
            $container->register(Catalog::class, Catalog::class)->setArguments([new Reference($catalogStore), $clock])->setPublic(true);
        }

        $container->register(DispatchedEvents::class, DispatchedEvents::class)
            ->setArguments([new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)]);
        $container->setAlias(NightObserver::class, DispatchedEvents::class);
        $container->register(GameNights::class, GameNights::class)
            ->setArguments([$store, $clock, $catalog, new Reference(NightObserver::class)])
            ->setPublic(true);
        $container->register(GameChooser::class, GameChooser::class)->setArguments([$catalog, new Reference(ShelfReader::class)])->setPublic(true);

        if (null !== $journal) {
            $container->register(NightPlays::class, NightPlays::class)->setArguments([$store, $clock, $catalog, new Reference($journal)])->setPublic(true);
        }

        $container->register(Candidates::class, Candidates::class)->setArguments([$store, $clock, $catalog]);
        $container->register(OpenGames::class, OpenGames::class)->setArguments([$catalog]);
        $container->register(NightReader::class, NightReader::class)
            ->setArguments([$store, $nights, new Reference(NightAccess::class), $clock])
            ->setPublic(true);
        $container->register(NightForgetter::class, NightForgetter::class)
            ->setArguments([new Reference(GameNights::class), $store, $nights])
            ->setPublic(true);
    }

    private static function screens(ContainerBuilder $container, string $layout, ?string $kit, bool $journal): void
    {
        $access = new Reference(NightAccess::class);
        $directory = new Reference(MemberDirectory::class);
        $venues = new Reference(VenueDirectory::class);
        $index = new Reference(GameIndex::class);
        $nights = new Reference(GameNights::class);
        $reader = new Reference(NightReader::class);
        $games = new Reference(OpenGames::class);
        $clock = new Reference('clock');
        $forms = new Reference('form.factory');
        $translator = new Reference('translator');
        $screens = new Reference(Screens::class);
        $lines = new Reference(NightLines::class);

        $container->register(KitComponents::class, KitComponents::class)->setArguments([$kit]);
        $container->register(GameNightExtension::class, GameNightExtension::class)
            ->setArguments([new Reference(KitComponents::class)])
            ->addTag('twig.attribute_extension')
            ->addTag('twig.runtime');
        $container->register(PlayedType::class, PlayedType::class)->setArguments([$translator])->addTag('form.type');
        $container->register(NightLines::class, NightLines::class)->setArguments([$reader, $index, $directory, $venues, $clock, $translator]);
        $container->register(Screens::class, Screens::class)->setArguments([
            $access,
            new Reference('twig'),
            new Reference('security.csrf.token_manager'),
            new Reference('router'),
            $translator,
            $layout,
        ]);

        self::controller($container, NightsController::class, [$screens, $reader, $lines]);
        self::controller($container, SignUpController::class, [$screens, $nights, $reader]);
        self::controller($container, PlanningController::class, [$screens, $nights, $reader, new Reference(NightCatalog::class), $lines, $games, $access, $directory, $venues, $forms, $clock, $translator, $journal]);
        self::controller($container, TablesController::class, [$screens, $nights, $reader, $lines, $games, $directory, $forms]);
        self::controller($container, GamesController::class, [$screens, new Reference(Candidates::class), $reader, $lines, $index, new Reference(GameChooser::class), new Reference(ClubLibrary::class), $games, $journal]);
        self::controller($container, PlaysController::class, [$screens, $reader, $lines, $games, $forms, $clock, $journal ? new Reference(NightPlays::class) : null]);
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
     * @param class-string              $class
     * @param list<Reference|bool|null> $arguments
     */
    private static function controller(ContainerBuilder $container, string $class, array $arguments): void
    {
        $container->register($class, $class)->setArguments($arguments)->addTag('controller.service_arguments')->setPublic(true);
    }
}
