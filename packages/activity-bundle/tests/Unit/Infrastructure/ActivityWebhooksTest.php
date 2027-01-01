<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit\Infrastructure;

use ArrayObject;
use DateTimeImmutable;
use InvalidArgumentException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Component\Webhook\Server\TransportInterface;
use Symfony\Component\Webhook\Subscriber;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\OutOfPlayMembers;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhookEvents;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhooks;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook;
use Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhookHandler;
use Tilttek\ActivityBundle\Infrastructure\Webhook\NoWebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;
use Tilttek\ActivityBundle\Tests\Unit\Fixture\Clock;

#[CoversClass(ActivityWebhooks::class)]
#[CoversClass(ActivityWebhookEvents::class)]
#[CoversClass(DeliverActivityWebhook::class)]
#[CoversClass(DeliverActivityWebhookHandler::class)]
#[CoversClass(WebhookSubscription::class)]
#[CoversClass(NoWebhookConsent::class)]
final class ActivityWebhooksTest extends TestCase
{
    private InMemoryActivityLog $log;

    /**
     * @var ArrayObject<int, DeliverActivityWebhook>
     */
    private ArrayObject $queued;

    /**
     * @var ArrayObject<int, array{Subscriber, RemoteEvent}>
     */
    private ArrayObject $sent;

    #[Override]
    protected function setUp(): void
    {
        $this->log = new InMemoryActivityLog();
        $this->queued = new ArrayObject();
        $this->sent = new ArrayObject();
    }

    public function testEachNewEntryIsSentToTheSubscriptionsOfItsVerbWithIdentifiersOnly(): void
    {
        $subscriptions = [
            new WebhookSubscription('quests', 'https://quests.example/hooks', 'other', ['quest.*'], consent: false),
            new WebhookSubscription('stats', 'https://stats.example/hooks', 's3cret', ['game.*'], consent: false),
        ];
        $journal = $this->journal($subscriptions);

        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:9', 3, ['system' => 'pf2e']));
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:9', 3, ['system' => 'pf2e']));
        $journal->record(Activity::of('k2', 'member:1', 'news.read', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->cancel('k1');

        self::assertEquals([new DeliverActivityWebhook('stats', 1), new DeliverActivityWebhook('stats', 3)], $this->queued->getArrayCopy());
        $this->deliver($subscriptions);
        self::assertCount(2, $this->sent);
        [[$subscriber, $recorded], [, $cancelled]] = $this->sent->getArrayCopy();
        self::assertSame(['https://stats.example/hooks', 's3cret'], [$subscriber->getUrl(), $subscriber->getSecret()]);
        self::assertSame('activity.recorded', $recorded->getName());
        self::assertSame('activity-1', $recorded->getId());
        self::assertSame([
            'type' => 'activity.recorded',
            'timestamp' => '2026-11-07T12:00:00+00:00',
            'data' => [
                'position' => 1,
                'kind' => 'recorded',
                'key' => 'k1',
                'member' => 'member:1',
                'verb' => 'game.won',
                'object' => 'game:9',
                'quantity' => 3,
                'occurred_at' => '2026-11-07T10:00:00+00:00',
            ],
        ], $recorded->getPayload());
        self::assertSame('activity.cancelled', $cancelled->getName());
        self::assertSame('activity-3', $cancelled->getId());
        self::assertSame(['type' => 'activity.cancelled', 'kind' => 'cancelled', 'key' => 'k1'], ['type' => $cancelled->getPayload()['type'], 'kind' => $this->data($cancelled)['kind'], 'key' => $this->data($cancelled)['key']]);
    }

    public function testASubscriptionThatAsksForConsentReceivesOnlyTheMembersWhoAgreed(): void
    {
        $consent = new class implements WebhookConsent {
            /**
             * @var list<string>
             */
            public array $asked = [];

            #[Override]
            public function allows(ResourceReference $member, string $subscription): bool
            {
                $this->asked[] = $subscription.':'.$member->toString();

                return \in_array($member->toString(), ['member:1', 'member:3'], true);
            }
        };
        $subscriptions = [new WebhookSubscription('discord', 'https://discord.example/', 's', ['kudos.*'])];
        $journal = $this->journal($subscriptions, $consent);

        $journal->record(Activity::of('k1', 'member:2', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:1'));
        $journal->record(Activity::of('k2', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:2'));
        $journal->record(Activity::of('k3', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:3'));
        $journal->record(Activity::of('k4', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:2'));
        $this->deliver($subscriptions, new ActivityWebhookEvents($consent));

        self::assertSame([['k2', null], ['k3', 'member:3'], ['k4', 'game:2']], $this->sentObjects());
        // Asked when the entries are written, then again when their deliveries are sent.
        self::assertSame(['discord:member:2', 'discord:member:1', 'discord:member:2', 'discord:member:1', 'discord:member:3', 'discord:member:1', 'discord:member:1', 'discord:member:2', 'discord:member:1', 'discord:member:3', 'discord:member:1'], $consent->asked);
    }

    public function testAConsentWithdrawnWhileTheDeliveryWaitsIsHeeded(): void
    {
        $consent = new class implements WebhookConsent {
            /**
             * @var list<string>
             */
            public array $agreed = ['member:1', 'member:2'];

            #[Override]
            public function allows(ResourceReference $member, string $subscription): bool
            {
                return \in_array($member->toString(), $this->agreed, true);
            }
        };
        $subscriptions = [new WebhookSubscription('discord', 'https://discord.example/', 's', ['*'])];
        $journal = $this->journal($subscriptions, $consent);
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k2', 'member:2', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:1'));
        self::assertCount(2, $this->queued);

        $consent->agreed = ['member:2'];
        $this->deliver($subscriptions, new ActivityWebhookEvents($consent));

        self::assertSame([['k2', null]], $this->sentObjects());
    }

    public function testAMemberTakenOutOfPlayOrErasedWhileTheDeliveryWaitsIsNotSent(): void
    {
        $subscriptions = [new WebhookSubscription('stats', 'https://stats.example/', 's', ['*'], consent: false)];
        $journal = $this->journal($subscriptions);
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k2', 'member:2', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:1'));
        $journal->record(Activity::of('k3', 'member:3', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k4', 'member:4', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->erase(ResourceReference::of('member', '3'));

        $this->deliver($subscriptions, new ActivityWebhookEvents(new NoWebhookConsent(), outOfPlay: OutOfPlayMembers::of(['member:1'])));

        self::assertSame([['k2', null], ['k4', null]], $this->sentObjects());
    }

    public function testADeliveryOfASubscriptionNoLongerConfiguredOrOfNoEntryIsDropped(): void
    {
        $subscriptions = [new WebhookSubscription('stats', 'https://stats.example/', 's', ['*'], consent: false)];
        $this->journal($subscriptions)->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $this->queued->exchangeArray([new DeliverActivityWebhook('gone', 1), new DeliverActivityWebhook('stats', 0), new DeliverActivityWebhook('stats', -1)]);

        $this->deliver($subscriptions);

        self::assertSame([], $this->sent->getArrayCopy());
    }

    public function testADeliveryOfAnEntryNotReadableYetFailsToBeRetried(): void
    {
        $subscriptions = [new WebhookSubscription('stats', 'https://stats.example/', 's', ['*'], consent: false)];
        $journal = $this->journal($subscriptions);
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k2', 'member:2', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        // Erased at the end of the journal, the entry looks like one not written yet.
        $journal->erase(ResourceReference::of('member', '2'));

        $this->queued->exchangeArray([new DeliverActivityWebhook('stats', 1), new DeliverActivityWebhook('stats', 2)]);

        try {
            $this->deliver($subscriptions);
            self::fail('The delivery was dropped.');
        } catch (RecoverableMessageHandlingException $recoverableMessageHandlingException) {
            self::assertSame('The entry at position 2 cannot be read yet.', $recoverableMessageHandlingException->getMessage());
            self::assertFalse($recoverableMessageHandlingException->forceRetry(), 'The max_retries of the transport ends the retries.');
            self::assertSame(10_000, $recoverableMessageHandlingException->getRetryDelay());
        }

        self::assertCount(1, $this->sent);

        // What the entry waited for is there: the retry sends it, once.
        $journal->record(Activity::of('k3', 'member:3', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $this->queued->exchangeArray([new DeliverActivityWebhook('stats', 3)]);
        $this->deliver($subscriptions);
        self::assertCount(2, $this->sent);
    }

    public function testADeliveryWaitsTheDelayGivenBeforeItsRetry(): void
    {
        $handler = new DeliverActivityWebhookHandler($this->log, [new WebhookSubscription('stats', 'https://stats.example/', 's', ['*'], consent: false)], new ActivityWebhookEvents(new NoWebhookConsent()), self::createStub(TransportInterface::class), 60_000);

        try {
            $handler(new DeliverActivityWebhook('stats', 1));
            self::fail('The delivery was dropped.');
        } catch (RecoverableMessageHandlingException $recoverableMessageHandlingException) {
            self::assertSame(60_000, $recoverableMessageHandlingException->getRetryDelay());
        }
    }

    public function testWithoutAnAnswerOfTheApplicationNoMemberAgreed(): void
    {
        $journal = $this->journal([new WebhookSubscription('discord', 'https://discord.example/', 's', ['*'])]);
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));

        self::assertSame([], $this->queued->getArrayCopy());
    }

    public function testTheObjectOfAnotherKindOfMemberIsTheMemberKindConfigured(): void
    {
        $subscriptions = [new WebhookSubscription('a', 'https://a.example/', 's', ['*'])];
        $events = new ActivityWebhookEvents($this->only('user:1'), 'user');
        $journal = new Journal($this->log, new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [new ActivityWebhooks($this->bus(), $subscriptions, $events)]);

        $journal->record(Activity::of('k1', 'user:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'user:2'));
        $journal->record(Activity::of('k2', 'user:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:2'));
        $this->deliver($subscriptions, $events);

        self::assertSame([['k1', null], ['k2', 'member:2']], $this->sentObjects());
    }

    public function testTheMembersOutOfPlayAreNeverSent(): void
    {
        $subscriptions = [new WebhookSubscription('a', 'https://a.example/', 's', ['*'], consent: false)];
        $outOfPlay = OutOfPlayMembers::of(['member:staff']);
        $events = new ActivityWebhookEvents(new NoWebhookConsent(), outOfPlay: $outOfPlay);
        $journal = new Journal($this->log, new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [new ActivityWebhooks($this->bus(), $subscriptions, $events)], outOfPlay: $outOfPlay);

        $journal->record(Activity::of('k1', 'member:staff', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k2', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k3', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:staff'));
        $journal->record(Activity::of('k4', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:2'));
        $this->deliver($subscriptions, $events);

        self::assertSame([['k2', null], ['k3', null], ['k4', 'member:2']], $this->sentObjects());
    }

    /**
     * @return iterable<string, array{string, string, string, list<string>, string}>
     */
    public static function wrongSubscriptions(): iterable
    {
        yield 'name' => ['Discord', 'https://a.example/', 's', ['*'], '"Discord" is not a subscription name: 1 to 64 lower-case letters, digits, "_" or "-", starting with a letter.'];
        yield 'name and a new line' => ["a\n", 'https://a.example/', 's', ['*'], 'is not a subscription name'];
        yield 'long name' => [str_repeat('a', 65), 'https://a.example/', 's', ['*'], 'is not a subscription name'];
        yield 'http' => ['a', 'http://a.example/', 's', ['*'], 'The subscription "a" is sent to an https URL to a host name.'];
        yield 'not a url' => ['a', 'https://', 's', ['*'], 'The subscription "a" is sent to an https URL to a host name.'];
        yield 'an ip address' => ['a', 'https://169.254.169.254/latest', 's', ['*'], 'is sent to an https URL to a host name.'];
        yield 'a single name' => ['a', 'https://metadata/', 's', ['*'], 'is sent to an https URL to a host name.'];
        yield 'secret' => ['a', 'https://a.example/', '', ['*'], 'The subscription "a" needs a secret to sign its deliveries.'];
        yield 'verbs' => ['a', 'https://a.example/', 's', [], 'The subscription "a" names the verbs it receives.'];
    }

    /**
     * @param list<string> $verbs
     */
    #[DataProvider('wrongSubscriptions')]
    public function testAWrongSubscriptionIsRefused(string $name, string $url, string $secret, array $verbs, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains($message);

        new WebhookSubscription($name, $url, $secret, $verbs);
    }

    public function testASubscriptionNameMayHoldDigitsDashesAndUnderscores(): void
    {
        $subscription = new WebhookSubscription('a'.str_repeat('-_9', 21), 'https://a.example/', 's', ['game.*', 'news.read']);

        self::assertSame(['game.*', 'news.read'], $subscription->verbs->toArray()['verbs']);
        self::assertTrue($subscription->consent);
    }

    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    private function journal(array $subscriptions, WebhookConsent $consent = new NoWebhookConsent()): Journal
    {
        return new Journal($this->log, new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [new ActivityWebhooks($this->bus(), $subscriptions, new ActivityWebhookEvents($consent))]);
    }

    /**
     * Handles the deliveries queued, as a Messenger worker would.
     *
     * @param list<WebhookSubscription> $subscriptions
     */
    private function deliver(array $subscriptions, ActivityWebhookEvents $events = new ActivityWebhookEvents(new NoWebhookConsent())): void
    {
        $handler = $this->handler($subscriptions, $events);

        foreach ($this->queued as $delivery) {
            $handler($delivery);
        }
    }

    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    private function handler(array $subscriptions, ActivityWebhookEvents $events): DeliverActivityWebhookHandler
    {
        $transport = new readonly class($this->sent) implements TransportInterface {
            /**
             * @param ArrayObject<int, array{Subscriber, RemoteEvent}> $sent
             */
            public function __construct(
                private ArrayObject $sent,
            ) {
            }

            #[Override]
            public function send(Subscriber $subscriber, RemoteEvent $event): void
            {
                $this->sent->append([$subscriber, $event]);
            }
        };

        return new DeliverActivityWebhookHandler($this->log, $subscriptions, $events, $transport);
    }

    private function only(string $member): WebhookConsent
    {
        return new readonly class($member) implements WebhookConsent {
            public function __construct(
                private string $member,
            ) {
            }

            #[Override]
            public function allows(ResourceReference $member, string $subscription): bool
            {
                return $this->member === $member->toString();
            }
        };
    }

    /**
     * @return list<array{mixed, mixed}> the key and the object of each delivery sent
     */
    private function sentObjects(): array
    {
        return array_map(fn (array $delivery): array => [$this->data($delivery[1])['key'], $this->data($delivery[1])['object']], array_values($this->sent->getArrayCopy()));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function data(RemoteEvent $event): array
    {
        $data = $event->getPayload()['data'] ?? null;
        self::assertIsArray($data);

        return $data;
    }

    private function bus(): MessageBusInterface
    {
        return new readonly class($this->queued) implements MessageBusInterface {
            /**
             * @param ArrayObject<int, DeliverActivityWebhook> $queued
             */
            public function __construct(
                private ArrayObject $queued,
            ) {
            }

            #[Override]
            public function dispatch(object $message, array $stamps = []): Envelope
            {
                Assert::assertInstanceOf(DeliverActivityWebhook::class, $message);
                $this->queued->append($message);

                return new Envelope($message, $stamps);
            }
        };
    }
}
