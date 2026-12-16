<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Webhook\Messenger\SendWebhookMessage;
use Symfony\Component\Webhook\Server\TraceableTransport;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Exception\RefusedActivity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Source;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhookHandler;
use Tilttek\ActivityBundle\Tests\Functional\App\GamesPlayed;
use Tilttek\ActivityBundle\Tests\Functional\App\TestKernel;

/**
 * The rules, the members out of play and the webhooks in an application: a subscription's deliveries reach the
 * Messenger transport they are routed to and are sent through the Webhook component's transport, a member out of play
 * reaches neither the projection nor the receiver, and a client may record only the verbs its rule trusts it with.
 */
#[CoversNothing]
final class WebhooksTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel(['environment' => 'webhooks']);
        $entityManager = $this->service('doctrine.orm.entity_manager', EntityManagerInterface::class);

        foreach (new SchemaTool($entityManager)->getSchemaFromMetadata([])->toSql($entityManager->getConnection()->getDatabasePlatform()) as $sql) {
            $entityManager->getConnection()->executeStatement($sql);
        }
    }

    public function testTheGesturesOfTheMembersInPlayAreSentAndProjected(): void
    {
        $journal = $this->service(Journal::class, Journal::class);
        $games = $this->service(GamesPlayed::class, GamesPlayed::class);
        $transport = $this->service('messenger.transport.webhooks', InMemoryTransport::class);

        $journal->record(Activity::of('game:1:member:1', 'member:1', 'game.played', new DateTimeImmutable('2026-11-06 20:00:00 UTC'), 'game:1'));
        self::assertFalse($journal->record(Activity::of('game:1:member:staff', 'member:staff', 'game.played', new DateTimeImmutable('2026-11-06 20:00:00 UTC'), 'game:1'))->inPlay);
        $journal->record(Activity::of('game:1:score:1', 'member:1', 'game.scored', new DateTimeImmutable('2026-11-06 20:00:00 UTC'), 'game:1', 80), Source::Client);

        self::assertSame(['member:1' => 1], $games->games);
        $queued = array_map(static fn (Envelope $envelope): object => $envelope->getMessage(), $transport->getSent());
        self::assertEquals([new DeliverActivityWebhook('stats', 1), new DeliverActivityWebhook('stats', 3)], $queued);

        $deliver = $this->service(DeliverActivityWebhookHandler::class, DeliverActivityWebhookHandler::class);
        foreach ($queued as $delivery) {
            self::assertInstanceOf(DeliverActivityWebhook::class, $delivery);
            $deliver($delivery);
        }

        $sent = $this->service('webhook.transport', TraceableTransport::class)->getSentWebhooks();
        self::assertSame([['https://stats.example/hooks', 's3cret', 'activity-1'], ['https://stats.example/hooks', 's3cret', 'activity-3']], array_map(static fn (SendWebhookMessage $delivery): array => [$delivery->getSubscriber()->getUrl(), $delivery->getSubscriber()->getSecret(), $delivery->getEvent()->getId()], $sent));

        $this->expectException(RefusedActivity::class);
        $journal->record(Activity::of('game:2:member:1', 'member:1', 'game.played', new DateTimeImmutable('2026-11-06 20:00:00 UTC'), 'game:2'), Source::Client);
    }

    public function testTheConfigurationIsExported(): void
    {
        $kernel = self::$kernel;
        self::assertNotNull($kernel);
        $tester = new CommandTester(new Application($kernel)->find('tilttek:activity:export-configuration'));

        self::assertSame(0, $tester->execute([]));
        self::assertJsonStringEqualsJsonString('{"format": "tilttek/activity-configuration", "version": 1, "verbs": ["game.*"], "rules": {"game.scored": {"source": "client", "min": 1, "max": 100, "measure": false, "max_step": null}}, "webhooks": {"stats": {"verbs": ["game.*"], "consent": false}}}', $tester->getDisplay());
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $id, string $class): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
