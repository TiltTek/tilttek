<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Infrastructure\DependencyInjection;

use DateInvalidTimeZoneException;
use DateTimeZone;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Phil\Almanac\Almanac;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Quests\Catalog;
use Tilttek\Quests\Contract\TeamMembership;
use Tilttek\Quests\Draw\DailyDraw;
use Tilttek\Quests\Duel\Duels;
use Tilttek\Quests\Evaluator;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\InMemoryCatalog;
use Tilttek\Quests\NoTeamMembership;
use Tilttek\Quests\QuestProjection;
use Tilttek\Quests\QuestReader;
use Tilttek\Quests\Quests;
use Tilttek\Quests\Schedule\Rollover;
use Tilttek\Quests\Store\CompletionStore;
use Tilttek\Quests\Store\ContributionStore;
use Tilttek\Quests\Store\DuelStore;
use Tilttek\Quests\Store\EnrolmentStore;
use Tilttek\Quests\Store\InMemoryCompletionStore;
use Tilttek\Quests\Store\InMemoryContributionStore;
use Tilttek\Quests\Store\InMemoryDuelStore;
use Tilttek\Quests\Store\InMemoryEnrolmentStore;
use Tilttek\Quests\Store\InMemoryInvitationStore;
use Tilttek\Quests\Store\InvitationStore;
use Tilttek\Quests\WritableCatalog;
use Tilttek\QuestsBundle\Infrastructure\Almanac\AlmanacScheduleReader;
use Tilttek\QuestsBundle\Infrastructure\Console\ExpireCommand;
use Tilttek\QuestsBundle\Infrastructure\Console\ListCommand;
use Tilttek\QuestsBundle\Infrastructure\Console\ShowCommand;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCatalog;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalContributionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalDuelStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalEnrolmentStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalInvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsSchemaListener;
use Tilttek\QuestsBundle\Infrastructure\Event\DispatchingObserver;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Projection\SkippingObserver;
use Tilttek\QuestsBundle\Infrastructure\Twig\QuestsExtension;
use Twig\Attribute\AsTwigFunction;

/**
 * The bundle's services: the five stores on Doctrine DBAL or in memory, the reader of the quests — with the dates
 * `phil/almanac` computes when it is installed —, the catalog from the configuration — checked when the container is
 * compiled — or from the database, the draw of the quests of the day when a pool is configured, the membership of the
 * teams — none until the application aliases `TeamMembership` to its own service —, `Quests` and `Duels`, the
 * projection tagged for `tilttek/activity-bundle` and telling the event dispatcher, and — when their components are
 * installed — the schema listener, the commands and the Twig functions.
 */
final class QuestsServices
{
    /**
     * The tag under which `tilttek/activity-bundle` finds its projections.
     */
    public const string PROJECTION_TAG = 'tilttek_activity.projection';

    /**
     * The name the projection's checkpoint is kept under, unless the configuration names another.
     */
    public const string DEFAULT_PROJECTION = QuestProjection::NAME;

    /**
     * The service of `Quests`, for the privacy module the bundle class registers.
     */
    public const string QUESTS = Quests::class;

    private const array STORES = [
        ContributionStore::class => [InMemoryContributionStore::class, DbalContributionStore::class],
        EnrolmentStore::class => [InMemoryEnrolmentStore::class, DbalEnrolmentStore::class],
        CompletionStore::class => [InMemoryCompletionStore::class, DbalCompletionStore::class],
        DuelStore::class => [InMemoryDuelStore::class, DbalDuelStore::class],
        InvitationStore::class => [InMemoryInvitationStore::class, DbalInvitationStore::class],
    ];

    private function __construct()
    {
    }

    /**
     * The draw of the quests of the day, when the configuration names a pool, in the quests' timezone unless it names
     * another: its pools and its rollover are checked when the container is compiled.
     *
     * @param array{pools: array<string, int>, at: string, timezone: ?string, salt: string} $draw
     */
    private static function draw(ContainerBuilder $container, array $draw, string $questsTimezone): ?Reference
    {
        if ([] === $draw['pools']) {
            return null;
        }

        $timezone = $draw['timezone'] ?? $questsTimezone;

        try {
            new DailyDraw(Rollover::at($draw['at'], new DateTimeZone($timezone)), $draw['salt'], $draw['pools']);
        } catch (DateInvalidTimeZoneException) {
            throw InvalidQuest::because(\sprintf('The quests of the day are drawn in a timezone; "%s" is not one.', $timezone));
        }

        $container->register(Rollover::class, Rollover::class)
            ->setFactory([Rollover::class, 'at'])
            ->setArguments([$draw['at'], new Definition(DateTimeZone::class, [$timezone])]);
        $container->register(DailyDraw::class, DailyDraw::class)
            ->setArguments([new Reference(Rollover::class), $draw['salt'], $draw['pools']]);

        return new Reference(DailyDraw::class);
    }

    /**
     * @param array{store: string, connection: string, timezone: string, catalog: string, quests: array<string, array<array-key, mixed>>, duels: array{offer_lifetime: string}, draw: array{pools: array<string, int>, at: string, timezone: ?string, salt: string}, projection: string, translation_domain: string, privacy: array{member_kind: string}} $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        $almanac = class_exists(Almanac::class);
        InMemoryCatalog::fromArray($config['quests'], new QuestReader($config['timezone'], $almanac ? [new AlmanacScheduleReader()] : []));
        $connection = new Reference(\sprintf('doctrine.dbal.%s_connection', $config['connection']));

        foreach (self::STORES as $port => [$memory, $dbal]) {
            $store = 'memory' === $config['store'] ? $memory : $dbal;
            $definition = $container->register($store, $store);

            if ('memory' === $config['store']) {
                $definition->addTag('kernel.reset', ['method' => 'reset']);
            } else {
                $definition->setArguments([$connection]);
            }

            $container->setAlias($port, $store)->setPublic(true);
        }

        if ('memory' !== $config['store'] && class_exists(GenerateSchemaEventArgs::class)) {
            $container->register(QuestsSchemaListener::class, QuestsSchemaListener::class)
                ->setArguments([$connection])
                ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $config['connection']]);
        }

        $container->register(QuestReader::class, QuestReader::class)
            ->setArguments([$config['timezone'], $almanac ? [new Reference(AlmanacScheduleReader::class)] : []]);

        if ($almanac) {
            $container->register(AlmanacScheduleReader::class, AlmanacScheduleReader::class);
        }

        if ('doctrine' === $config['catalog']) {
            $container->register(DbalCatalog::class, DbalCatalog::class)->setArguments([$connection, new Reference(QuestReader::class)]);
            $container->setAlias(Catalog::class, DbalCatalog::class)->setPublic(true);
            $container->setAlias(WritableCatalog::class, DbalCatalog::class)->setPublic(true);
        } else {
            $container->register(Catalog::class, InMemoryCatalog::class)
                ->setFactory([InMemoryCatalog::class, 'fromArray'])
                ->setArguments([$config['quests'], new Reference(QuestReader::class)])
                ->setPublic(true);
        }

        $container->register(DispatchingObserver::class, DispatchingObserver::class)
            ->setArguments([new Reference(EventDispatcherInterface::class)]);
        $evaluator = $container->register(Evaluator::class, Evaluator::class)
            ->setArguments([new Reference(Catalog::class), new Reference(ContributionStore::class), new Reference(EnrolmentStore::class), new Reference(CompletionStore::class), new Reference(DuelStore::class), self::draw($container, $config['draw'], $config['timezone']), new Reference(InvitationStore::class)]);
        $container->register(NoTeamMembership::class, NoTeamMembership::class);
        $container->setAlias(TeamMembership::class, NoTeamMembership::class);
        $container->register(Quests::class, Quests::class)
            ->setArguments([new Reference(Evaluator::class), new Reference('clock'), new Reference(TeamMembership::class)])
            ->setPublic(true);
        $container->register(Duels::class, Duels::class)
            ->setArguments([new Reference(Evaluator::class), new Reference('clock'), new Reference(DispatchingObserver::class), $config['duels']['offer_lifetime']])
            ->setPublic(true);
        $container->register(SkippingCompletionStore::class, SkippingCompletionStore::class)
            ->setArguments([new Reference(CompletionStore::class), $config['projection'], new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)]);
        $container->register(SkippingObserver::class, SkippingObserver::class)
            ->setArguments([new Reference(DispatchingObserver::class), new Reference(SkippingCompletionStore::class)]);
        $container->register(QuestProjection::class, QuestProjection::class)
            ->setArguments([(clone $evaluator)->replaceArgument(3, new Reference(SkippingCompletionStore::class)), new Reference(SkippingObserver::class), $config['projection']])
            ->addTag(self::PROJECTION_TAG)
            ->addTag('kernel.reset', ['method' => 'clearReplay'])
            ->setPublic(true);

        if (class_exists(Command::class)) {
            $container->register(ListCommand::class, ListCommand::class)->setArguments([new Reference(Catalog::class)])->addTag('console.command');
            $container->register(ShowCommand::class, ShowCommand::class)->setArguments([new Reference(Quests::class)])->addTag('console.command');
            $container->register(ExpireCommand::class, ExpireCommand::class)->setArguments([new Reference(Duels::class)])->addTag('console.command');
        }

        if (class_exists(AsTwigFunction::class)) {
            $container->register(QuestsExtension::class, QuestsExtension::class)
                ->setArguments([new Reference(Quests::class), new Reference(Duels::class), $config['translation_domain']])
                ->addTag('twig.attribute_extension')
                ->addTag('twig.runtime')
                ->setPublic(true);
        }
    }
}
