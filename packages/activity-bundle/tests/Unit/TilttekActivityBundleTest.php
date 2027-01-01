<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit;

use DateInterval;
use InvalidArgumentException;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\Resource\InvalidResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Throwable;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Contract\OutOfPlay;
use Tilttek\Activity\Contract\ProjectionLock;
use Tilttek\Activity\Exception\InvalidActivity;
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
use Tilttek\ActivityBundle\Infrastructure\DependencyInjection\ActivityServices;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivitySchemaListener;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalCheckpoints;
use Tilttek\ActivityBundle\Infrastructure\Lock\SymfonyProjectionLock;
use Tilttek\ActivityBundle\Infrastructure\Messenger\CatchUpProjection;
use Tilttek\ActivityBundle\Infrastructure\Messenger\CatchUpProjectionHandler;
use Tilttek\ActivityBundle\Infrastructure\Messenger\MessengerProjections;
use Tilttek\ActivityBundle\Infrastructure\Privacy\ActivityPrivacy;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhookEvents;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhooks;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhookHandler;
use Tilttek\ActivityBundle\Infrastructure\Webhook\NoWebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;
use Tilttek\ActivityBundle\TilttekActivityBundle;

#[CoversClass(TilttekActivityBundle::class)]
#[CoversClass(ActivityServices::class)]
final class TilttekActivityBundleTest extends TestCase
{
    public function testTheServices(): void
    {
        $container = $this->load([]);
        $connection = new Reference('doctrine.dbal.default_connection');

        self::assertSame('tilttek_activity', $this->extension()->getAlias());
        self::assertSame(['service_container', DbalActivityLog::class, DbalCheckpoints::class, ActivitySchemaListener::class, Verbs::class, OutOfPlayMembers::class, Projections::class, SymfonyProjectionLock::class, Projector::class, Journal::class, LiveProjections::class, NoWebhookConsent::class, CatchUpCommand::class, RebuildCommand::class, StatusCommand::class, ExportConfigurationCommand::class, ImportConfigurationCommand::class, ...$this->privacy()], array_keys($container->getDefinitions()));
        self::assertEquals([$connection, new Reference('clock'), new Definition(DateInterval::class, ['PT10S'])], $container->getDefinition(DbalActivityLog::class)->getArguments());
        self::assertSame([DbalActivityLog::class, true], [(string) $container->getAlias(ActivityLog::class), $container->getAlias(ActivityLog::class)->isPublic()]);
        self::assertEquals([$connection, new Reference('clock')], $container->getDefinition(DbalCheckpoints::class)->getArguments());
        self::assertSame([DbalCheckpoints::class, true], [(string) $container->getAlias(Checkpoints::class), $container->getAlias(Checkpoints::class)->isPublic()]);
        self::assertEquals([$connection], $container->getDefinition(ActivitySchemaListener::class)->getArguments());
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'default']]], $container->getDefinition(ActivitySchemaListener::class)->getTags());
        self::assertSame(['tilttek_activity.projection' => [[]]], $container->getAutoconfiguredInstanceof()[Projection::class]->getTags());
        self::assertSame(['tilttek_activity.observer' => [[]]], $container->getAutoconfiguredInstanceof()[JournalObserver::class]->getTags());
        self::assertSame([Verbs::class, 'of'], $container->getDefinition(Verbs::class)->getFactory());
        self::assertSame([[], []], $container->getDefinition(Verbs::class)->getArguments());
        self::assertSame(['tilttek_activity.out_of_play' => [[]]], $container->getAutoconfiguredInstanceof()[OutOfPlay::class]->getTags());
        self::assertSame([OutOfPlayMembers::class, 'of'], $container->getDefinition(OutOfPlayMembers::class)->getFactory());
        self::assertEquals([[], new TaggedIteratorArgument('tilttek_activity.out_of_play')], $container->getDefinition(OutOfPlayMembers::class)->getArguments());
        self::assertFalse($container->getDefinition(OutOfPlayMembers::class)->isAutoconfigured());
        self::assertSame([OutOfPlayMembers::class, true], [(string) $container->getAlias(OutOfPlay::class), $container->getAlias(OutOfPlay::class)->isPublic()]);
        self::assertSame(NoWebhookConsent::class, (string) $container->getAlias(WebhookConsent::class));
        self::assertFalse($container->hasDefinition(ActivityWebhooks::class));
        self::assertEquals([new TaggedIteratorArgument('tilttek_activity.projection')], $container->getDefinition(Projections::class)->getArguments());
        self::assertTrue($container->getDefinition(Projections::class)->isPublic());
        self::assertEquals([new Reference(ActivityLog::class), new Reference(Checkpoints::class), 500, new Reference(OutOfPlay::class), new Reference(ProjectionLock::class)], $container->getDefinition(Projector::class)->getArguments());
        self::assertTrue($container->getDefinition(Projector::class)->isPublic());
        self::assertEquals([new Reference(ActivityLog::class), new Reference('clock'), new Reference(Verbs::class), new TaggedIteratorArgument('tilttek_activity.observer'), new Definition(DateInterval::class, ['P30D']), new Definition(DateInterval::class, ['PT5M']), new Reference(OutOfPlay::class)], $container->getDefinition(Journal::class)->getArguments());
        self::assertTrue($container->getDefinition(Journal::class)->isPublic());
        self::assertEquals([new Reference(Projector::class), new Reference(Projections::class)], $container->getDefinition(LiveProjections::class)->getArguments());
        self::assertSame(['tilttek_activity.observer' => [[]]], $container->getDefinition(LiveProjections::class)->getTags());

        foreach ([CatchUpCommand::class, RebuildCommand::class, StatusCommand::class] as $command) {
            self::assertEquals([new Reference(Projector::class), new Reference(Projections::class)], $container->getDefinition($command)->getArguments());
            self::assertSame(['console.command' => [[]]], $container->getDefinition($command)->getTags());
        }

        foreach ([ExportConfigurationCommand::class, ImportConfigurationCommand::class] as $command) {
            self::assertEquals([new Reference(Verbs::class), []], $container->getDefinition($command)->getArguments());
            self::assertSame(['console.command' => [[]]], $container->getDefinition($command)->getTags());
        }

        self::assertFalse($container->getDefinition(Verbs::class)->isPublic());
        self::assertFalse($container->getDefinition(DbalActivityLog::class)->isPublic());
    }

    public function testThePrivacyModuleWhenPhilPrivacyBundleIsInstalled(): void
    {
        if (!interface_exists(PersonalDataEraser::class)) {
            self::markTestSkipped('phil/privacy-bundle is not installed: the export and erasure of a member are an optional integration.');
        }

        $container = $this->load([]);
        self::assertEquals([new Reference(Journal::class), 'member', 500, new Reference(ActivityLog::class)], $container->getDefinition(ActivityPrivacy::class)->getArguments());
        self::assertSame(['phil_privacy.exporter' => [[]], 'phil_privacy.eraser' => [[]]], $container->getDefinition(ActivityPrivacy::class)->getTags());
        self::assertEquals([new Reference(Journal::class), 'user', 50, new Reference(ActivityLog::class)], $this->load(['batch_size' => 50, 'privacy' => ['member_kind' => 'user']])->getDefinition(ActivityPrivacy::class)->getArguments());
    }

    public function testNoPrivacyModuleWithoutPhilPrivacyBundle(): void
    {
        if (interface_exists(PersonalDataEraser::class)) {
            self::markTestSkipped('phil/privacy-bundle is installed: its absence is checked where it is missing.');
        }

        self::assertFalse($this->load([])->hasDefinition(ActivityPrivacy::class));
    }

    public function testTheConfigurationReachesTheServices(): void
    {
        $container = $this->load(['store' => 'memory', 'verbs' => ['game.*', 'news.commented'], 'batch_size' => 50, 'projections' => 'manual']);

        self::assertSame(['service_container', InMemoryActivityLog::class, InMemoryCheckpoints::class, Verbs::class, OutOfPlayMembers::class, Projections::class, NoProjectionLock::class, Projector::class, Journal::class, NoWebhookConsent::class, CatchUpCommand::class, RebuildCommand::class, StatusCommand::class, ExportConfigurationCommand::class, ImportConfigurationCommand::class, ...$this->privacy()], array_keys($container->getDefinitions()));
        self::assertSame([InMemoryActivityLog::class, true], [(string) $container->getAlias(ActivityLog::class), $container->getAlias(ActivityLog::class)->isPublic()]);
        self::assertSame(['kernel.reset' => [['method' => 'reset']]], $container->getDefinition(InMemoryActivityLog::class)->getTags());
        self::assertSame(['kernel.reset' => [['method' => 'reset']]], $container->getDefinition(InMemoryCheckpoints::class)->getTags());
        self::assertSame([InMemoryCheckpoints::class, true], [(string) $container->getAlias(Checkpoints::class), $container->getAlias(Checkpoints::class)->isPublic()]);
        self::assertSame([['game.*', 'news.commented'], []], $container->getDefinition(Verbs::class)->getArguments());
        self::assertSame(50, $container->getDefinition(Projector::class)->getArgument(2));

        self::assertSame(1, $this->load(['batch_size' => 1])->getDefinition(Projector::class)->getArgument(2));

        $dated = $this->load(['dates' => ['past' => 'P1Y', 'ahead' => 'PT1H']])->getDefinition(Journal::class);
        self::assertEquals([new Definition(DateInterval::class, ['P1Y']), new Definition(DateInterval::class, ['PT1H'])], [$dated->getArgument(4), $dated->getArgument(5)]);
        self::assertNull($this->load(['dates' => ['past' => null]])->getDefinition(Journal::class)->getArgument(4));
        self::assertTrue($this->load(['store' => 'doctrine'])->hasDefinition(DbalActivityLog::class));

        $other = $this->load(['connection' => 'activity']);
        self::assertEquals([new Reference('doctrine.dbal.activity_connection'), new Reference('clock'), new Definition(DateInterval::class, ['PT10S'])], $other->getDefinition(DbalActivityLog::class)->getArguments());
        self::assertEquals(new Definition(DateInterval::class, ['PT2S']), $this->load(['gap_wait' => 'PT2S'])->getDefinition(DbalActivityLog::class)->getArgument(2));
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'activity']]], $other->getDefinition(ActivitySchemaListener::class)->getTags());
    }

    public function testTheProjectionsFollowTheJournalThroughMessenger(): void
    {
        $container = $this->load(['projections' => 'messenger']);

        self::assertFalse($container->hasDefinition(LiveProjections::class));
        self::assertEquals([new Reference('messenger.bus.default'), new Reference(Projections::class), new Reference(Projector::class)], $container->getDefinition(MessengerProjections::class)->getArguments());
        self::assertSame(['tilttek_activity.observer' => [[]]], $container->getDefinition(MessengerProjections::class)->getTags());
        self::assertEquals([new Reference(Projector::class), new Reference(Projections::class), new Reference(Checkpoints::class)], $container->getDefinition(CatchUpProjectionHandler::class)->getArguments());
        self::assertSame(['messenger.message_handler' => [['handles' => CatchUpProjection::class, 'bus' => 'messenger.bus.default']]], $container->getDefinition(CatchUpProjectionHandler::class)->getTags());
        self::assertTrue($container->getDefinition(CatchUpProjectionHandler::class)->isPublic());

        $other = $this->load(['projections' => 'messenger', 'projection_bus' => 'projections.bus']);

        self::assertEquals(new Reference('projections.bus'), $other->getDefinition(MessengerProjections::class)->getArgument(0));
        self::assertSame([['handles' => CatchUpProjection::class, 'bus' => 'projections.bus']], $other->getDefinition(CatchUpProjectionHandler::class)->getTag('messenger.message_handler'));
        self::assertFalse($this->load([])->hasDefinition(MessengerProjections::class));
        self::assertFalse($this->load(['projections' => 'live'])->hasDefinition(CatchUpProjectionHandler::class));
        self::assertTrue($this->load(['projections' => 'live'])->hasDefinition(LiveProjections::class));
    }

    public function testTheRulesAndTheMembersOutOfPlayReachTheServices(): void
    {
        $container = $this->load([
            'verbs' => ['news.*'],
            'rules' => ['game.scored' => ['source' => 'client', 'max' => 100], 'level.reached' => ['measure' => true, 'max_step' => 2, 'source' => 'server']],
            'out_of_play' => ['member:staff', 'member:robot'],
        ]);

        self::assertSame([['news.*'], [
            'game.scored' => ['source' => 'client', 'max' => 100, 'min' => 1, 'measure' => false, 'max_step' => null],
            'level.reached' => ['measure' => true, 'max_step' => 2, 'source' => 'server', 'min' => 1, 'max' => Activity::MAX_QUANTITY],
        ]], $container->getDefinition(Verbs::class)->getArguments());
        self::assertSame(['member:staff', 'member:robot'], $container->getDefinition(OutOfPlayMembers::class)->getArgument(0));
    }

    public function testAWrongRuleFailsWhenTheContainerIsBuilt(): void
    {
        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains('A maximal step bounds the rise of a measure');

        $this->load(['rules' => ['game.scored' => ['max_step' => 2]]]);
    }

    public function testARuleTakesAKnownSource(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['rules' => ['game.scored' => ['source' => 'browser']]]);
    }

    public function testAMemberOutOfPlayIsAReference(): void
    {
        $this->expectException(InvalidResource::class);

        $this->load(['out_of_play' => ['staff']]);
    }

    public function testTheLockOfTheProjections(): void
    {
        $container = $this->load([]);
        self::assertSame(SymfonyProjectionLock::class, (string) $container->getAlias(ProjectionLock::class));
        self::assertEquals([new Reference('lock.factory')], $container->getDefinition(SymfonyProjectionLock::class)->getArguments());

        self::assertEquals([new Reference('lock.projections.factory')], $this->load(['lock_factory' => 'lock.projections.factory'])->getDefinition(SymfonyProjectionLock::class)->getArguments());

        foreach ([['lock_factory' => null], ['store' => 'memory'], ['store' => 'memory', 'lock_factory' => 'lock.factory']] as $configuration) {
            $container = $this->load($configuration);
            self::assertSame(NoProjectionLock::class, (string) $container->getAlias(ProjectionLock::class));
            self::assertFalse($container->hasDefinition(SymfonyProjectionLock::class));
        }

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"" is not the identifier of a service, nor null.');
        $this->load(['lock_factory' => '']);
    }

    #[DataProvider('gapWaits')]
    public function testADeliveryNotReadableYetIsRetriedAfterTheGapWait(string $gapWait, int $delay): void
    {
        $container = $this->load(['gap_wait' => $gapWait, 'webhooks' => ['subscriptions' => ['a' => ['url' => 'https://a.example/', 'secret' => 's', 'verbs' => ['*']]]]]);

        self::assertSame($delay, $container->getDefinition(DeliverActivityWebhookHandler::class)->getArgument(4));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function gapWaits(): iterable
    {
        yield 'none' => ['PT0S', 1_000];
        yield 'a second' => ['PT1S', 1_000];
        yield 'two seconds' => ['PT2S', 2_000];
        yield 'a minute' => ['PT1M', 60_000];
        yield 'a quarter of an hour' => ['PT15M', 900_000];
        yield 'an hour' => ['PT1H', 900_000];
    }

    public function testTheWebhookSubscriptionsReachTheirObserver(): void
    {
        $container = $this->load(['privacy' => ['member_kind' => 'user'], 'webhooks' => ['bus' => 'webhooks.bus', 'subscriptions' => [
            'discord' => ['url' => '%env(DISCORD_URL)%', 'secret' => '%env(DISCORD_SECRET)%', 'verbs' => ['game.*']],
            'stats-2' => ['url' => 'https://stats.example/hooks', 'secret' => 's3cret', 'verbs' => ['game.won', 'quest.*'], 'consent' => false],
        ]]]);
        $subscriptions = [
            new Definition(WebhookSubscription::class, ['discord', '%env(DISCORD_URL)%', '%env(DISCORD_SECRET)%', ['game.*'], true]),
            new Definition(WebhookSubscription::class, ['stats-2', 'https://stats.example/hooks', 's3cret', ['game.won', 'quest.*'], false]),
        ];

        self::assertEquals([new Reference(WebhookConsent::class), 'user', new Reference(OutOfPlay::class)], $container->getDefinition(ActivityWebhookEvents::class)->getArguments());
        self::assertEquals([new Reference('webhooks.bus'), $subscriptions, new Reference(ActivityWebhookEvents::class)], $container->getDefinition(ActivityWebhooks::class)->getArguments());
        self::assertSame(['tilttek_activity.observer' => [[]]], $container->getDefinition(ActivityWebhooks::class)->getTags());
        self::assertEquals([new Reference(ActivityLog::class), $subscriptions, new Reference(ActivityWebhookEvents::class), new Reference('webhook.transport'), 10_000], $container->getDefinition(DeliverActivityWebhookHandler::class)->getArguments());
        self::assertSame(['messenger.message_handler' => [['handles' => DeliverActivityWebhook::class, 'bus' => 'webhooks.bus']]], $container->getDefinition(DeliverActivityWebhookHandler::class)->getTags());
        self::assertEquals([new Reference(Verbs::class), $subscriptions], $container->getDefinition(ExportConfigurationCommand::class)->getArguments());
        self::assertEquals([new Reference(Verbs::class), $subscriptions], $container->getDefinition(ImportConfigurationCommand::class)->getArguments());
        self::assertEquals(new Reference('messenger.bus.default'), $this->load(['webhooks' => ['subscriptions' => ['a' => ['url' => 'https://a.example/', 'secret' => 's', 'verbs' => ['*']]]]])->getDefinition(ActivityWebhooks::class)->getArgument(0));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, class-string<Throwable>}>
     */
    public static function wrongSubscriptions(): iterable
    {
        yield 'no verb' => [['url' => 'https://a.example/', 'secret' => 's', 'verbs' => []], InvalidConfigurationException::class];
        yield 'no url' => [['secret' => 's', 'verbs' => ['*']], InvalidConfigurationException::class];
        yield 'no secret' => [['url' => 'https://a.example/', 'verbs' => ['*']], InvalidConfigurationException::class];
        yield 'wrong verb' => [['url' => 'https://a.example/', 'secret' => 's', 'verbs' => ['Game']], InvalidActivity::class];
    }

    /**
     * @param array<string, mixed>    $subscription
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('wrongSubscriptions')]
    public function testAWrongSubscriptionFailsWhenTheContainerIsBuilt(array $subscription, string $exception): void
    {
        $this->expectException($exception);

        $this->load(['webhooks' => ['subscriptions' => ['a' => $subscription]]]);
    }

    public function testASubscriptionNameIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('"Discord" is not a subscription name');

        $this->load(['webhooks' => ['subscriptions' => ['Discord' => ['url' => 'https://a.example/', 'secret' => 's', 'verbs' => ['*']]]]]);
    }

    public function testASubscriptionNamedByANumberIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('"1" is not a subscription name');

        $this->load(['webhooks' => ['subscriptions' => [1 => ['url' => 'https://a.example/', 'secret' => 's', 'verbs' => ['*']]]]]);
    }

    public function testTheProjectionsFollowTheJournalOneWayOfThree(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['projections' => 'cron']);
    }

    public function testTheBusOfTheProjectionsIsNamed(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['projection_bus' => '']);
    }

    public function testAWrongVerbPatternFailsWhenTheContainerIsBuilt(): void
    {
        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains('"Game" is not a verb');

        $this->load(['verbs' => ['Game']]);
    }

    public function testTheBatchSizeIsAtLeastOne(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['batch_size' => 0]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function wrongDates(): iterable
    {
        yield 'past' => [['past' => '30 days']];
        yield 'empty past' => [['past' => '']];
        yield 'ahead' => [['ahead' => 'P']];
        yield 'no ahead' => [['ahead' => null]];
    }

    /**
     * @param array<string, mixed> $dates
     */
    #[DataProvider('wrongDates')]
    public function testTheDatesAreIso8601Durations(array $dates): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['dates' => $dates]);
    }

    public function testTheGapWaitIsAnIso8601Duration(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['gap_wait' => '10 seconds']);
    }

    public function testTheStoreIsDoctrineOrMemory(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['store' => 'redis']);
    }

    /**
     * The privacy module, registered when phil/privacy-bundle is installed.
     *
     * @return list<class-string>
     */
    private function privacy(): array
    {
        return interface_exists(PersonalDataEraser::class) ? [ActivityPrivacy::class] : [];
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
        $extension = new TilttekActivityBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
