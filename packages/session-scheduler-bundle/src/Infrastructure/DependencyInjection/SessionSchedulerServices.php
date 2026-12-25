<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\DependencyInjection;

use Doctrine\DBAL\Connection;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\SessionScheduler\Contract\SessionObserver;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;
use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;
use Tilttek\SessionSchedulerBundle\Application\Contract\FeedStore;
use Tilttek\SessionSchedulerBundle\Application\Contract\MemberDirectory;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderLedger;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;
use Tilttek\SessionSchedulerBundle\Application\Contract\UnitOfWork;
use Tilttek\SessionSchedulerBundle\Application\DispatchedEvents;
use Tilttek\SessionSchedulerBundle\Application\MemberForgetter;
use Tilttek\SessionSchedulerBundle\Application\NoCampaigns;
use Tilttek\SessionSchedulerBundle\Application\NoMemberDirectory;
use Tilttek\SessionSchedulerBundle\Application\NoSessionAccess;
use Tilttek\SessionSchedulerBundle\Application\Reminders;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Infrastructure\Console\RemindCommand;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\CalendarController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\ScheduleLines;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\Screens;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesPlanController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionChangeController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionsController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Privacy\SessionSchedulerPrivacy;
use Tilttek\SessionSchedulerBundle\Infrastructure\Twig\KitComponents;
use Tilttek\SessionSchedulerBundle\Infrastructure\Twig\SessionSchedulerExtension;

/**
 * The services of the bundle, from its configuration.
 *
 * @internal
 *
 * @phpstan-type SessionSchedulerConfig array{
 *     entity_manager: string,
 *     session_access: string|null,
 *     campaign_directory: string|null,
 *     member_directory: string|null,
 *     date_proposer: string|null,
 *     reminder_sender: string|null,
 *     reminder_frequency: string|null,
 *     max_coming: int|null,
 *     layout: string,
 *     kit_subdirectory: string|null,
 * }
 */
final class SessionSchedulerServices
{
    /** The name of the schedule, whose transport is `scheduler_tilttek_session_scheduler`. */
    public const string SCHEDULE = 'tilttek_session_scheduler';

    private const string CONNECTION = 'tilttek_session_scheduler.connection';

    private function __construct()
    {
    }

    /**
     * @param SessionSchedulerConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        self::stores($container, $config['entity_manager']);
        self::port($container, SessionAccess::class, $config['session_access'], NoSessionAccess::class);
        self::port($container, CampaignDirectory::class, $config['campaign_directory'], NoCampaigns::class);
        self::port($container, MemberDirectory::class, $config['member_directory'], NoMemberDirectory::class);
        self::application($container, $config['date_proposer'], $config['max_coming']);
        self::screens($container, $config['layout'], $config['kit_subdirectory'], null !== $config['date_proposer']);

        if (null !== $config['reminder_sender']) {
            self::reminders($container, $config['reminder_sender'], $config['reminder_frequency']);
        }

        // The privacy module, when `phil/privacy-bundle` is installed.
        if (interface_exists(PersonalDataEraser::class)) {
            $container->register(SessionSchedulerPrivacy::class, SessionSchedulerPrivacy::class)
                ->setArguments([new Reference(ScheduleCatalog::class), new Reference(CalendarFeeds::class), new Reference(MemberForgetter::class)])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function stores(ContainerBuilder $container, string $manager): void
    {
        // The connection of the entity manager that maps the tables, so that the two never differ.
        $container->register(self::CONNECTION, Connection::class)
            ->setFactory([new Reference(\sprintf('doctrine.orm.%s_entity_manager', $manager)), 'getConnection']);
        $connection = new Reference(self::CONNECTION);

        foreach ([
            DbalSessionStore::class => [SessionStore::class, ScheduleCatalog::class],
            DbalUnitOfWork::class => [UnitOfWork::class],
            DbalReminderLedger::class => [ReminderLedger::class],
            DbalFeedStore::class => [FeedStore::class],
        ] as $class => $contracts) {
            $container->register($class, $class)->setArguments([$connection]);

            foreach ($contracts as $contract) {
                $container->setAlias($contract, $class)->setPublic(true);
            }
        }

        $container->register(ExactIdentifiersListener::class, ExactIdentifiersListener::class)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
    }

    private static function application(ContainerBuilder $container, ?string $proposer, ?int $maxComing): void
    {
        $clock = new Reference('clock');
        $store = new Reference(SessionStore::class);
        $catalog = new Reference(ScheduleCatalog::class);
        $scheduler = new Reference(SessionScheduler::class);

        $container->register(DispatchedEvents::class, DispatchedEvents::class)
            ->setArguments([new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)]);
        $container->setAlias(SessionObserver::class, DispatchedEvents::class);
        $container->register(SessionScheduler::class, SessionScheduler::class)
            ->setArguments([$store, $clock, new Reference(SessionObserver::class), null === $proposer ? null : new Reference($proposer), $maxComing])
            ->setPublic(true);
        $container->register(ScheduleChanges::class, ScheduleChanges::class)
            ->setArguments([$scheduler, new Reference(UnitOfWork::class), new Reference(DispatchedEvents::class)])
            ->setPublic(true);
        $container->register(ScheduleReader::class, ScheduleReader::class)->setArguments([$store, $catalog, $clock])->setPublic(true);
        $container->register(CalendarFeeds::class, CalendarFeeds::class)->setArguments([new Reference(FeedStore::class), $clock])->setPublic(true);
        $container->register(MemberForgetter::class, MemberForgetter::class)
            ->setArguments([new Reference(ScheduleChanges::class), $store, $catalog, new Reference(ReminderLedger::class), new Reference(FeedStore::class)])
            ->setPublic(true);
    }

    private static function reminders(ContainerBuilder $container, string $sender, ?string $frequency): void
    {
        $container->register(Reminders::class, Reminders::class)
            ->setArguments([
                new Reference(SessionScheduler::class),
                new Reference(ReminderLedger::class),
                new Reference($sender),
                new Reference('clock'),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ])
            ->setPublic(true);
        $command = $container->register(RemindCommand::class, RemindCommand::class)
            ->setArguments([new Reference(Reminders::class)])
            ->addTag('console.command');

        if (null !== $frequency) {
            // Read by the Scheduler when the application enables it, and by nothing otherwise.
            $command->addTag('scheduler.task', ['trigger' => 'every', 'frequency' => $frequency, 'schedule' => self::SCHEDULE]);
        }
    }

    private static function screens(ContainerBuilder $container, string $layout, ?string $kit, bool $proposes): void
    {
        $campaigns = new Reference(CampaignDirectory::class);
        $scheduler = new Reference(SessionScheduler::class);
        $changes = new Reference(ScheduleChanges::class);
        $reader = new Reference(ScheduleReader::class);
        $forms = new Reference('form.factory');
        $router = new Reference('router');
        $translator = new Reference('translator');
        $screens = new Reference(Screens::class);
        $lines = new Reference(ScheduleLines::class);

        $container->register(KitComponents::class, KitComponents::class)->setArguments([$kit]);
        $container->register(SessionSchedulerExtension::class, SessionSchedulerExtension::class)
            ->setArguments([new Reference(KitComponents::class), $translator])
            ->addTag('twig.attribute_extension')
            ->addTag('twig.runtime');
        $container->register(ScheduleLines::class, ScheduleLines::class)->setArguments([$campaigns, new Reference(MemberDirectory::class), new Reference('clock'), $translator]);
        $container->register(Screens::class, Screens::class)->setArguments([
            new Reference(SessionAccess::class),
            $campaigns,
            new Reference('twig'),
            new Reference('security.csrf.token_manager'),
            $router,
            $translator,
            $layout,
        ]);

        self::controller($container, SessionsController::class, [$screens, $reader, $changes, $lines, $proposes]);
        self::controller($container, SeriesController::class, [$screens, $reader, $changes, $lines, $campaigns, $forms, $proposes]);
        self::controller($container, SeriesPlanController::class, [$screens, $reader, $changes, $scheduler, $lines, $forms, $proposes]);
        self::controller($container, SessionChangeController::class, [$screens, $reader, $changes, $scheduler, $lines, $campaigns, $forms, $proposes]);
        self::controller($container, CalendarController::class, [$screens, new Reference(CalendarFeeds::class), $reader, $lines, $router]);
    }

    /**
     * @param class-string $contract
     * @param class-string $default
     */
    private static function port(ContainerBuilder $container, string $contract, ?string $service, string $default): void
    {
        if (null === $service) {
            $service = $default;
            $container->setDefinition($service, new Definition($default));
        }

        $container->setAlias($contract, $service);
    }

    /**
     * @param class-string         $class
     * @param list<Reference|bool> $arguments
     */
    private static function controller(ContainerBuilder $container, string $class, array $arguments): void
    {
        $container->register($class, $class)->setArguments($arguments)->addTag('controller.service_arguments')->setPublic(true);
    }
}
