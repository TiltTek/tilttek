<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit;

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
use Tilttek\SessionSchedulerBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\SessionSchedulerBundle\Infrastructure\DependencyInjection\SessionSchedulerServices;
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
use Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle;

#[CoversClass(TilttekSessionSchedulerBundle::class)]
#[CoversClass(SessionSchedulerServices::class)]
#[CoversClass(KitSubdirectoryPass::class)]
final class TilttekSessionSchedulerBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);
        $connection = new Reference('tilttek_session_scheduler.connection');
        [$clock, $store, $catalog, $scheduler, $translator] = array_map(static fn (string $id): Reference => new Reference($id), ['clock', SessionStore::class, ScheduleCatalog::class, SessionScheduler::class, 'translator']);
        $logger = new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE);

        self::assertSame('tilttek_session_scheduler', $this->extension()->getAlias());
        self::assertEquals([new Reference('doctrine.orm.default_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_session_scheduler.connection')->getFactory());

        foreach ([SessionStore::class => DbalSessionStore::class, ScheduleCatalog::class => DbalSessionStore::class, UnitOfWork::class => DbalUnitOfWork::class, ReminderLedger::class => DbalReminderLedger::class, FeedStore::class => DbalFeedStore::class] as $contract => $class) {
            self::assertSame([$class, true], [(string) $container->getAlias($contract), $container->getAlias($contract)->isPublic()]);
            self::assertEquals([$connection], $container->getDefinition($class)->getArguments());
        }

        foreach ([SessionAccess::class => NoSessionAccess::class, CampaignDirectory::class => NoCampaigns::class, MemberDirectory::class => NoMemberDirectory::class] as $contract => $class) {
            self::assertSame($class, (string) $container->getAlias($contract));
            self::assertSame($class, $container->getDefinition($class)->getClass());
        }

        self::assertSame(DispatchedEvents::class, (string) $container->getAlias(SessionObserver::class));
        self::assertSame(['doctrine.event_listener' => [['event' => 'loadClassMetadata']]], $container->getDefinition(ExactIdentifiersListener::class)->getTags());

        foreach ([
            DispatchedEvents::class => [new Reference('event_dispatcher'), $logger],
            SessionScheduler::class => [$store, $clock, new Reference(SessionObserver::class), null, null],
            ScheduleChanges::class => [$scheduler, new Reference(UnitOfWork::class), new Reference(DispatchedEvents::class)],
            ScheduleReader::class => [$store, $catalog, $clock],
            CalendarFeeds::class => [new Reference(FeedStore::class), $clock],
            MemberForgetter::class => [new Reference(ScheduleChanges::class), $store, $catalog, new Reference(ReminderLedger::class), new Reference(FeedStore::class)],
            ScheduleLines::class => [new Reference(CampaignDirectory::class), new Reference(MemberDirectory::class), $clock, $translator],
            Screens::class => [new Reference(SessionAccess::class), new Reference(CampaignDirectory::class), new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig'],
            SessionSchedulerExtension::class => [new Reference(KitComponents::class), $translator],
            KitComponents::class => [null],
            SessionSchedulerPrivacy::class => [$catalog, new Reference(CalendarFeeds::class), new Reference(MemberForgetter::class)],
        ] as $class => $arguments) {
            self::assertEquals($arguments, $container->getDefinition($class)->getArguments(), $class);
        }

        foreach ([SessionScheduler::class, ScheduleChanges::class, ScheduleReader::class, CalendarFeeds::class, MemberForgetter::class] as $service) {
            self::assertTrue($container->getDefinition($service)->isPublic(), $service);
        }

        self::assertSame(['phil_privacy.exporter', 'phil_privacy.eraser'], array_keys($container->getDefinition(SessionSchedulerPrivacy::class)->getTags()));
        self::assertSame(['twig.attribute_extension', 'twig.runtime'], array_keys($container->getDefinition(SessionSchedulerExtension::class)->getTags()));
        self::assertFalse($container->hasDefinition(Reminders::class));
        self::assertFalse($container->hasDefinition(RemindCommand::class));
    }

    public function testTheControllers(): void
    {
        [$screens, $reader, $changes, $scheduler, $lines, $campaigns, $forms, $router, $feeds] = array_map(static fn (string $id): Reference => new Reference($id), [Screens::class, ScheduleReader::class, ScheduleChanges::class, SessionScheduler::class, ScheduleLines::class, CampaignDirectory::class, 'form.factory', 'router', CalendarFeeds::class]);

        foreach ([[[], false], [['date_proposer' => 'app.polls'], true]] as [$config, $proposes]) {
            $container = $this->load($config);

            foreach ([
                SessionsController::class => [$screens, $reader, $changes, $lines, $proposes],
                SeriesController::class => [$screens, $reader, $changes, $lines, $campaigns, $forms, $proposes],
                SeriesPlanController::class => [$screens, $reader, $changes, $scheduler, $lines, $forms, $proposes],
                SessionChangeController::class => [$screens, $reader, $changes, $scheduler, $lines, $campaigns, $forms, $proposes],
                CalendarController::class => [$screens, $feeds, $reader, $lines, $router],
            ] as $class => $arguments) {
                $controller = $container->getDefinition($class);
                self::assertEquals($arguments, $controller->getArguments(), $class);
                self::assertSame([['controller.service_arguments' => [[]]], true], [$controller->getTags(), $controller->isPublic()], $class);
            }
        }
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'entity_manager' => 'games',
            'session_access' => 'app.access',
            'campaign_directory' => 'app.campaigns',
            'member_directory' => 'app.members',
            'date_proposer' => 'app.polls',
            'reminder_sender' => 'app.reminders',
            'max_coming' => 5,
            'layout' => 'app.html.twig',
            'kit_subdirectory' => 'kit',
        ]);

        self::assertEquals([new Reference('doctrine.orm.games_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_session_scheduler.connection')->getFactory());
        self::assertSame(['app.access', 'app.campaigns', 'app.members'], [(string) $container->getAlias(SessionAccess::class), (string) $container->getAlias(CampaignDirectory::class), (string) $container->getAlias(MemberDirectory::class)]);
        self::assertFalse($container->hasDefinition(NoSessionAccess::class));
        self::assertEquals([new Reference('app.polls'), 5], [$container->getDefinition(SessionScheduler::class)->getArgument(3), $container->getDefinition(SessionScheduler::class)->getArgument(4)]);
        self::assertSame('app.html.twig', $container->getDefinition(Screens::class)->getArgument(6));
        self::assertSame('kit', $container->getDefinition(KitComponents::class)->getArgument(0));
        self::assertEquals([new Reference(SessionScheduler::class), new Reference(ReminderLedger::class), new Reference('app.reminders'), new Reference('clock'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)], $container->getDefinition(Reminders::class)->getArguments());
        self::assertTrue($container->getDefinition(Reminders::class)->isPublic());
        self::assertEquals([new Reference(Reminders::class)], $container->getDefinition(RemindCommand::class)->getArguments());
        self::assertSame(['console.command' => [[]], 'scheduler.task' => [['trigger' => 'every', 'frequency' => '5 minutes', 'schedule' => 'tilttek_session_scheduler']]], $container->getDefinition(RemindCommand::class)->getTags());
    }

    public function testTheRemindersOfACron(): void
    {
        self::assertSame(['console.command' => [[]]], $this->load(['reminder_sender' => 'app.reminders', 'reminder_frequency' => null])->getDefinition(RemindCommand::class)->getTags());
        self::assertSame([['trigger' => 'every', 'frequency' => '1 hour', 'schedule' => 'tilttek_session_scheduler']], $this->load(['reminder_sender' => 'app.reminders', 'reminder_frequency' => '1 hour'])->getDefinition(RemindCommand::class)->getTag('scheduler.task'));
    }

    public function testTheCapOfSessionsToCome(): void
    {
        foreach ([1, 100, null] as $cap) {
            self::assertSame($cap, $this->load(['max_coming' => $cap])->getDefinition(SessionScheduler::class)->getArgument(4));
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no session' => [['max_coming' => 0], 'max_coming'];
        yield 'more than a reader counts' => [['max_coming' => 101], 'max_coming'];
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
        $this->expectExceptionMessageIsOrContains('"tilttek_session_scheduler.'.$option.'"');

        $this->load($config);
    }

    public function testTheTablesAreMappedOnTheEntityManagerNamed(): void
    {
        $mapping = ['type' => 'attribute', 'is_bundle' => false, 'dir' => \dirname(__DIR__, 2).'/src/Domain/Model', 'prefix' => 'Tilttek\SessionSchedulerBundle\Domain\Model'];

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
                $container->loadFromExtension('tilttek_session_scheduler', $config);
            }

            $extension = $this->extension();
            self::assertInstanceOf(PrependExtensionInterface::class, $extension);
            $extension->prepend($container);
            self::assertSame([['orm' => ['entity_managers' => [$manager => ['mappings' => ['TilttekSessionScheduler' => $mapping]]]]]], $container->getExtensionConfig('doctrine'));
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
        new TilttekSessionSchedulerBundle()->build($container);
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
        return new TilttekSessionSchedulerBundle()->getContainerExtension() ?? self::fail('The bundle has an extension.');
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
