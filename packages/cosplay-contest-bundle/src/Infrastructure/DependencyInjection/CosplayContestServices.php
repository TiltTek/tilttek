<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\DependencyInjection;

use Doctrine\DBAL\Connection;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\NoContestAccess;
use Tilttek\CosplayContestBundle\Application\NoContestantDirectory;
use Tilttek\CosplayContestBundle\Application\PublicPoll;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\DbalShowStore;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\CosplayContestBundle\Infrastructure\Http\AwardsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\ContestsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\DeskController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntriesController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntryExport;
use Tilttek\CosplayContestBundle\Infrastructure\Http\JuryController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\People;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;
use Tilttek\CosplayContestBundle\Infrastructure\Http\StageController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\VoteController;
use Tilttek\CosplayContestBundle\Infrastructure\Privacy\CosplayContestPrivacy;
use Tilttek\CosplayContestBundle\Infrastructure\Twig\CosplayContestExtension;
use Tilttek\CosplayContestBundle\Infrastructure\Twig\KitComponents;

/**
 * The services of the bundle, from its configuration.
 *
 * @internal
 *
 * @phpstan-type CosplayContestConfig array{
 *     entity_manager: string,
 *     contest_access: string|null,
 *     contestant_directory: string|null,
 *     badge_reader: string|null,
 *     music_library: string|null,
 *     vote_secret: string,
 *     layout: string,
 *     kit_subdirectory: string|null,
 * }
 */
final class CosplayContestServices
{
    private const string CONNECTION = 'tilttek_cosplay_contest.connection';

    private function __construct()
    {
    }

    /**
     * @param CosplayContestConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        // The connection of the entity manager that maps the tables, so that the two never differ.
        $container->register(self::CONNECTION, Connection::class)
            ->setFactory([new Reference(\sprintf('doctrine.orm.%s_entity_manager', $config['entity_manager'])), 'getConnection']);
        $container->register(DbalShowStore::class, DbalShowStore::class)->setArguments([new Reference(self::CONNECTION)]);
        $container->setAlias(ShowStore::class, DbalShowStore::class)->setPublic(true);
        $container->register(ExactIdentifiersListener::class, ExactIdentifiersListener::class)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);

        self::port($container, ContestAccess::class, $config['contest_access'], NoContestAccess::class);
        self::port($container, ContestantDirectory::class, $config['contestant_directory'], NoContestantDirectory::class);

        $music = null === $config['music_library'] ? null : new Reference($config['music_library']);
        self::application($container, $config['vote_secret'], null === $config['badge_reader'] ? null : new Reference($config['badge_reader']), $music);
        self::pages($container, $config['layout'], $config['kit_subdirectory'], $music);

        // The privacy module, when `phil/privacy-bundle` is installed.
        if (interface_exists(PersonalDataEraser::class)) {
            $container->register(CosplayContestPrivacy::class, CosplayContestPrivacy::class)
                ->setArguments([new Reference(ShowStore::class), new Reference(Registry::class)])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function application(ContainerBuilder $container, string $secret, ?Reference $badges, ?Reference $music): void
    {
        $shows = new Reference(ShowStore::class);
        $clock = new Reference('clock');
        $events = new Reference('event_dispatcher');

        $container->register(Registry::class, Registry::class)->setArguments([$shows, $clock, $events, $music])->setPublic(true);
        $container->register(Stage::class, Stage::class)->setArguments([$shows, $events])->setPublic(true);
        $container->register(JuryRoom::class, JuryRoom::class)->setArguments([$shows, $clock])->setPublic(true);
        $container->register(PublicPoll::class, PublicPoll::class)->setArguments([$shows, $clock, $secret, $badges])->setPublic(true);
        $container->register(Ceremony::class, Ceremony::class)
            ->setArguments([$shows, new Reference(JuryRoom::class), new Reference(PublicPoll::class), $clock, $events])
            ->setPublic(true);
    }

    private static function pages(ContainerBuilder $container, string $layout, ?string $kit, ?Reference $music): void
    {
        $access = new Reference(ContestAccess::class);
        $directory = new Reference(ContestantDirectory::class);
        $shows = new Reference(ShowStore::class);
        $registry = new Reference(Registry::class);
        $jury = new Reference(JuryRoom::class);
        $poll = new Reference(PublicPoll::class);
        $people = new Reference(People::class);
        $forms = new Reference('form.factory');
        $clock = new Reference('clock');
        $translator = new Reference('translator');

        $container->register(KitComponents::class, KitComponents::class)->setArguments([$kit]);
        $container->register(CosplayContestExtension::class, CosplayContestExtension::class)
            ->setArguments([new Reference(KitComponents::class)])
            ->addTag('twig.attribute_extension')
            ->addTag('twig.runtime');
        $container->register(People::class, People::class)->setArguments([$directory, $translator]);
        $container->register(EntryExport::class, EntryExport::class)->setArguments([$people]);
        $container->register(Screens::class, Screens::class)
            ->setArguments([$access, $shows, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, $layout]);

        self::controller($container, ContestsController::class, [$shows, $access, $poll, $people, $clock]);
        self::controller($container, EntriesController::class, [$registry, $people, $directory, $forms, $clock, $music]);
        self::controller($container, VoteController::class, [$poll]);
        self::controller($container, JuryController::class, [$jury, $people, $forms, $clock]);
        self::controller($container, DeskController::class, [$registry, $jury, $people, new Reference(EntryExport::class), $access, $directory, $forms]);
        self::controller($container, StageController::class, [new Reference(Stage::class)]);
        self::controller($container, AwardsController::class, [new Reference(Ceremony::class), $jury, $poll]);
    }

    /**
     * @param class-string $contract
     * @param class-string $default
     */
    private static function port(ContainerBuilder $container, string $contract, ?string $service, string $default): void
    {
        if (null === $service) {
            $container->register($default, $default);
        }

        $container->setAlias($contract, $service ?? $default);
    }

    /**
     * @param class-string         $class
     * @param list<Reference|null> $arguments those after the shared pages
     */
    private static function controller(ContainerBuilder $container, string $class, array $arguments): void
    {
        $container->register($class, $class)->setArguments([new Reference(Screens::class), ...$arguments])->addTag('controller.service_arguments')->setPublic(true);
    }
}
