<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\DependencyInjection;

use Doctrine\DBAL\Connection;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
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

/**
 * The services of the bundle, from its configuration.
 *
 * @internal
 *
 * @phpstan-type PlayLogConfig array{
 *     entity_manager: string,
 *     catalog_store: string|null,
 *     player_access: string|null,
 *     player_directory: string|null,
 *     game_index: string|null,
 *     player_consent: string|null,
 *     layout: string,
 *     kit_subdirectory: string|null,
 * }
 */
final class PlayLogServices
{
    private const string CONNECTION = 'tilttek_play_log.connection';

    private function __construct()
    {
    }

    /**
     * @param PlayLogConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        self::store($container, $config['entity_manager']);
        self::port($container, PlayerAccess::class, $config['player_access'], NoPlayerAccess::class);
        self::port($container, PlayerDirectory::class, $config['player_directory'], NoPlayerDirectory::class);
        self::port($container, GameIndex::class, $config['game_index'], CatalogGames::class, [new Reference(Catalog::class)]);
        self::application($container, $config['catalog_store'], $config['player_consent']);
        self::screens($container, $config['layout'], $config['kit_subdirectory']);

        // The privacy module, when `phil/privacy-bundle` is installed.
        if (interface_exists(PersonalDataEraser::class)) {
            $container->register(PlayLogPrivacy::class, PlayLogPrivacy::class)
                ->setArguments([new Reference(PlayLog::class), new Reference(PlayCatalog::class)])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function store(ContainerBuilder $container, string $manager): void
    {
        // The connection of the entity manager that maps the tables, so that the two never differ.
        $container->register(self::CONNECTION, Connection::class)
            ->setFactory([new Reference(\sprintf('doctrine.orm.%s_entity_manager', $manager)), 'getConnection']);

        $container->register(DbalPlayStore::class, DbalPlayStore::class)->setArguments([new Reference(self::CONNECTION)]);
        $container->setAlias(PlayStore::class, DbalPlayStore::class)->setPublic(true);
        $container->setAlias(PlayCatalog::class, DbalPlayStore::class);
        $container->register(ExactIdentifiersListener::class, ExactIdentifiersListener::class)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
    }

    private static function application(ContainerBuilder $container, ?string $catalog, ?string $consent): void
    {
        if (null !== $catalog) {
            $container->register(Catalog::class, Catalog::class)->setArguments([new Reference($catalog), new Reference('clock')])->setPublic(true);
        }

        $store = new Reference(PlayStore::class);

        $container->register(DispatchedEvents::class, DispatchedEvents::class)->setArguments([new Reference('event_dispatcher')]);
        $container->setAlias(PlayObserver::class, DispatchedEvents::class);
        $container->register(PlayLog::class, PlayLog::class)
            ->setArguments([$store, new Reference(Catalog::class), new Reference(PlayObserver::class), null === $consent ? null : new Reference($consent)])
            ->setPublic(true);
        $container->register(PlayStatistics::class, PlayStatistics::class)->setArguments([$store])->setPublic(true);
        $container->register(PlayReader::class, PlayReader::class)
            ->setArguments([new Reference(PlayLog::class), new Reference(PlayCatalog::class), new Reference(PlayerAccess::class)])
            ->setPublic(true);
    }

    private static function screens(ContainerBuilder $container, string $layout, ?string $kit): void
    {
        $access = new Reference(PlayerAccess::class);
        $directory = new Reference(PlayerDirectory::class);
        $games = new Reference(GameIndex::class);
        $log = new Reference(PlayLog::class);
        $reader = new Reference(PlayReader::class);
        $translator = new Reference('translator');
        $screens = new Reference(Screens::class);
        $lines = new Reference(PlayLines::class);

        $container->register(KitComponents::class, KitComponents::class)->setArguments([$kit]);
        $container->register(PlayLogExtension::class, PlayLogExtension::class)
            ->setArguments([new Reference(KitComponents::class)])
            ->addTag('twig.attribute_extension')
            ->addTag('twig.runtime');
        $container->register(SeatType::class, SeatType::class)->setArguments([$translator])->addTag('form.type');
        $container->register(PlayLines::class, PlayLines::class)->setArguments([$games, $directory, $access, $translator]);
        $container->register(PlayExport::class, PlayExport::class)->setArguments([$reader, $lines]);
        $container->register(Screens::class, Screens::class)->setArguments([
            $access,
            $reader,
            new Reference('twig'),
            new Reference('security.csrf.token_manager'),
            new Reference('router'),
            $translator,
            $layout,
        ]);

        self::controller($container, PlaysController::class, [$screens, $reader, $lines, new Reference(PlayExport::class), $access]);
        self::controller($container, SeatsController::class, [$screens, $log, $reader, $lines]);
        self::controller($container, StatisticsController::class, [$screens, new Reference(PlayStatistics::class), $lines, $access]);
        self::controller($container, WritingController::class, [$screens, $log, $reader, $lines, new Reference(Catalog::class), $games, $directory, $access, new Reference('form.factory'), $translator]);
    }

    /**
     * The service of the application, or the default class of the bundle.
     *
     * @param class-string    $contract
     * @param class-string    $default
     * @param list<Reference> $arguments those of the default class
     */
    private static function port(ContainerBuilder $container, string $contract, ?string $service, string $default, array $arguments = []): void
    {
        if (null === $service) {
            $container->register($default, $default)->setArguments($arguments);
        }

        $container->setAlias($contract, $service ?? $default);
    }

    /**
     * @param class-string    $class
     * @param list<Reference> $arguments
     */
    private static function controller(ContainerBuilder $container, string $class, array $arguments): void
    {
        $container->register($class, $class)->setArguments($arguments)->addTag('controller.service_arguments')->setPublic(true);
    }
}
