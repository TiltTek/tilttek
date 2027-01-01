<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\DependencyInjection;

use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use LogicException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Webhook\Messenger\SendWebhookMessage;
use Symfony\Component\Yaml\Yaml;
use Tilttek\Activity\Contract\OutOfPlay;
use Tilttek\Activity\Contract\ProjectionLock;
use Tilttek\Activity\Journal;
use Tilttek\Activity\JournalObserver;
use Tilttek\Activity\Log\ActivityLog;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\OutOfPlayMembers;
use Tilttek\Activity\Projection\Checkpoints;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\NoProjectionLock;
use Tilttek\Activity\Projection\Projection;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Console\CatchUpCommand;
use Tilttek\ActivityBundle\Infrastructure\Console\ExportConfigurationCommand;
use Tilttek\ActivityBundle\Infrastructure\Console\ImportConfigurationCommand;
use Tilttek\ActivityBundle\Infrastructure\Console\RebuildCommand;
use Tilttek\ActivityBundle\Infrastructure\Console\StatusCommand;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivitySchemaListener;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalCheckpoints;
use Tilttek\ActivityBundle\Infrastructure\Lock\SymfonyProjectionLock;
use Tilttek\ActivityBundle\Infrastructure\Messenger\CatchUpProjection;
use Tilttek\ActivityBundle\Infrastructure\Messenger\CatchUpProjectionHandler;
use Tilttek\ActivityBundle\Infrastructure\Messenger\MessengerProjections;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhookEvents;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhooks;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhookHandler;
use Tilttek\ActivityBundle\Infrastructure\Webhook\NoWebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;

/**
 * The bundle's services: the journal and the checkpoints on Doctrine DBAL or in memory, the declared verbs and their
 * rules, the members out of play, the projections and observers found by their tags, the projector, the `Journal`, the observer that keeps the projections
 * up to date — in the request or through Messenger —, the webhook subscriptions, and — when their components are
 * installed — the schema listener and the commands.
 */
final class ActivityServices
{
    public const string PROJECTION_TAG = 'tilttek_activity.projection';

    public const string OBSERVER_TAG = 'tilttek_activity.observer';

    public const string OUT_OF_PLAY_TAG = 'tilttek_activity.out_of_play';

    /**
     * Each new entry catches up the projections that read it, in the same request.
     */
    public const string LIVE = 'live';

    /**
     * Each new entry sends the projections that read it a `CatchUpProjection` message.
     */
    public const string MESSENGER = 'messenger';

    /**
     * Only `tilttek:activity:catch-up` catches the projections up.
     */
    public const string MANUAL = 'manual';

    /**
     * The service of the `Journal`, for the privacy module the bundle class registers.
     */
    public const string JOURNAL = Journal::class;

    private function __construct()
    {
    }

    /**
     * @param array{store: string, connection: string, verbs: list<string>, rules: array<array-key, array{source: string, min: int, max: int, measure: bool, max_step: ?int}>, out_of_play: list<string>, webhooks: array{bus: string, subscriptions: array<array-key, array{url: string, secret: string, verbs: list<string>, consent: bool}>}, gap_wait: string, batch_size: int, lock_factory: ?string, projections: string, projection_bus: string, dates: array{past: ?string, ahead: string}, privacy: array{member_kind: string}} $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        // Each refuses an invalid value when the container is compiled rather than at the first gesture.
        Verbs::of($config['verbs'], $config['rules']);
        OutOfPlayMembers::of($config['out_of_play']);

        if ('memory' === $config['store']) {
            $container->register(InMemoryActivityLog::class, InMemoryActivityLog::class)->addTag('kernel.reset', ['method' => 'reset']);
            $container->setAlias(ActivityLog::class, InMemoryActivityLog::class)->setPublic(true);
            $container->register(InMemoryCheckpoints::class, InMemoryCheckpoints::class)->addTag('kernel.reset', ['method' => 'reset']);
            $container->setAlias(Checkpoints::class, InMemoryCheckpoints::class)->setPublic(true);
        } else {
            $connection = new Reference(\sprintf('doctrine.dbal.%s_connection', $config['connection']));
            $container->register(DbalActivityLog::class, DbalActivityLog::class)->setArguments([$connection, new Reference('clock'), new Definition(DateInterval::class, [$config['gap_wait']])]);
            $container->setAlias(ActivityLog::class, DbalActivityLog::class)->setPublic(true);
            $container->register(DbalCheckpoints::class, DbalCheckpoints::class)->setArguments([$connection, new Reference('clock')]);
            $container->setAlias(Checkpoints::class, DbalCheckpoints::class)->setPublic(true);

            if (class_exists(GenerateSchemaEventArgs::class)) {
                $container->register(ActivitySchemaListener::class, ActivitySchemaListener::class)
                    ->setArguments([$connection])
                    ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $config['connection']]);
            }
        }

        $container->registerForAutoconfiguration(Projection::class)->addTag(self::PROJECTION_TAG);
        $container->registerForAutoconfiguration(JournalObserver::class)->addTag(self::OBSERVER_TAG);

        $container->registerForAutoconfiguration(OutOfPlay::class)->addTag(self::OUT_OF_PLAY_TAG);

        $container->register(Verbs::class, Verbs::class)->setFactory([Verbs::class, 'of'])->setArguments([$config['verbs'], $config['rules']]);
        $container->register(OutOfPlayMembers::class, OutOfPlayMembers::class)
            ->setFactory([OutOfPlayMembers::class, 'of'])
            ->setArguments([$config['out_of_play'], new TaggedIteratorArgument(self::OUT_OF_PLAY_TAG)])
            ->setAutoconfigured(false);
        $container->setAlias(OutOfPlay::class, OutOfPlayMembers::class)->setPublic(true);
        $container->register(Projections::class, Projections::class)->setArguments([new TaggedIteratorArgument(self::PROJECTION_TAG)])->setPublic(true);

        // The journal in memory is the process's own: no other one runs its projections.
        if (null === $config['lock_factory'] || 'memory' === $config['store']) {
            $container->register(NoProjectionLock::class, NoProjectionLock::class);
            $container->setAlias(ProjectionLock::class, NoProjectionLock::class);
        } else {
            $container->register(SymfonyProjectionLock::class, SymfonyProjectionLock::class)->setArguments([new Reference($config['lock_factory'])]);
            $container->setAlias(ProjectionLock::class, SymfonyProjectionLock::class);
        }

        $container->register(Projector::class, Projector::class)
            ->setArguments([new Reference(ActivityLog::class), new Reference(Checkpoints::class), $config['batch_size'], new Reference(OutOfPlay::class), new Reference(ProjectionLock::class)])
            ->setPublic(true);
        $container->register(Journal::class, Journal::class)
            ->setArguments([new Reference(ActivityLog::class), new Reference('clock'), new Reference(Verbs::class), new TaggedIteratorArgument(self::OBSERVER_TAG),
                null === $config['dates']['past'] ? null : new Definition(DateInterval::class, [$config['dates']['past']]),
                new Definition(DateInterval::class, [$config['dates']['ahead']]),
                new Reference(OutOfPlay::class),
            ])
            ->setPublic(true);

        if (self::LIVE === $config['projections']) {
            $container->register(LiveProjections::class, LiveProjections::class)
                ->setArguments([new Reference(Projector::class), new Reference(Projections::class)])
                ->addTag(self::OBSERVER_TAG);
        }

        if (self::MESSENGER === $config['projections']) {
            if (!interface_exists(MessageBusInterface::class)) {
                throw new LogicException('Projections that follow the journal through Messenger need it: composer require symfony/messenger.');
            }

            $container->register(MessengerProjections::class, MessengerProjections::class)
                ->setArguments([new Reference($config['projection_bus']), new Reference(Projections::class), new Reference(Projector::class)])
                ->addTag(self::OBSERVER_TAG);
            $container->register(CatchUpProjectionHandler::class, CatchUpProjectionHandler::class)
                ->setArguments([new Reference(Projector::class), new Reference(Projections::class), new Reference(Checkpoints::class)])
                ->addTag('messenger.message_handler', ['handles' => CatchUpProjection::class, 'bus' => $config['projection_bus']])
                ->setPublic(true);
        }

        $subscriptions = self::webhooks($container, $config['webhooks'], $config['privacy']['member_kind'], $config['gap_wait']);

        if (class_exists(Command::class)) {
            foreach ([CatchUpCommand::class, RebuildCommand::class, StatusCommand::class] as $command) {
                $container->register($command, $command)
                    ->setArguments([new Reference(Projector::class), new Reference(Projections::class)])
                    ->addTag('console.command');
            }

            $container->register(ExportConfigurationCommand::class, ExportConfigurationCommand::class)
                ->setArguments([new Reference(Verbs::class), $subscriptions])
                ->addTag('console.command');

            if (class_exists(Yaml::class)) {
                $container->register(ImportConfigurationCommand::class, ImportConfigurationCommand::class)
                    ->setArguments([new Reference(Verbs::class), $subscriptions])
                    ->addTag('console.command');
            }
        }
    }

    /**
     * The subscriptions, and the observer that sends them the new entries when there is one.
     *
     * @param array{bus: string, subscriptions: array<array-key, array{url: string, secret: string, verbs: list<string>, consent: bool}>} $webhooks
     *
     * @return list<Definition> the subscriptions, built when the services that read them are
     */
    private static function webhooks(ContainerBuilder $container, array $webhooks, string $memberKind, string $gapWait): array
    {
        $subscriptions = [];

        foreach ($webhooks['subscriptions'] as $name => $subscription) {
            $name = (string) $name;
            // The name and the verbs are checked now; the address and the secret may come from the environment.
            new WebhookSubscription($name, 'https://receiver.invalid/', 'secret', $subscription['verbs'], $subscription['consent']);
            $subscriptions[] = new Definition(WebhookSubscription::class, [$name, $subscription['url'], $subscription['secret'], $subscription['verbs'], $subscription['consent']]);
        }

        $container->register(NoWebhookConsent::class, NoWebhookConsent::class);
        $container->setAlias(WebhookConsent::class, NoWebhookConsent::class);

        if ([] === $subscriptions) {
            return [];
        }

        // The Webhook component requires Messenger.
        if (!class_exists(SendWebhookMessage::class)) {
            throw new LogicException('Webhook subscriptions are sent by the Webhook component through Messenger: composer require symfony/webhook.');
        }

        $container->register(ActivityWebhookEvents::class, ActivityWebhookEvents::class)
            ->setArguments([new Reference(WebhookConsent::class), $memberKind, new Reference(OutOfPlay::class)]);
        $container->register(ActivityWebhooks::class, ActivityWebhooks::class)
            ->setArguments([new Reference($webhooks['bus']), $subscriptions, new Reference(ActivityWebhookEvents::class)])
            ->addTag(self::OBSERVER_TAG);
        // The transport phil/standard-webhooks-bundle decorates, when it signs the deliveries.
        $container->register(DeliverActivityWebhookHandler::class, DeliverActivityWebhookHandler::class)
            ->setArguments([new Reference(ActivityLog::class), $subscriptions, new Reference(ActivityWebhookEvents::class), new Reference('webhook.transport'), self::milliseconds($gapWait)])
            ->addTag('messenger.message_handler', ['handles' => DeliverActivityWebhook::class, 'bus' => $webhooks['bus']]);

        return $subscriptions;
    }

    /**
     * The duration in milliseconds, kept between a second and a quarter of an hour: the delay before a retry.
     */
    private static function milliseconds(string $duration): int
    {
        $seconds = new DateTimeImmutable('@0')->add(new DateInterval($duration))->getTimestamp();

        return 1_000 * max(1, min(900, $seconds));
    }
}
