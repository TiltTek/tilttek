<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit\Infrastructure;

use ArrayObject;
use DateTimeImmutable;
use InvalidArgumentException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Webhook\Messenger\SendWebhookMessage;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\OutOfPlayMembers;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Webhook\ActivityWebhooks;
use Tilttek\ActivityBundle\Infrastructure\Webhook\NoWebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;
use Tilttek\ActivityBundle\Tests\Unit\Fixture\Clock;

#[CoversClass(ActivityWebhooks::class)]
#[CoversClass(WebhookSubscription::class)]
#[CoversClass(NoWebhookConsent::class)]
final class ActivityWebhooksTest extends TestCase
{
    /**
     * @var ArrayObject<int, object>
     */
    private ArrayObject $sent;

    #[Override]
    protected function setUp(): void
    {
        $this->sent = new ArrayObject();
    }

    public function testEachNewEntryIsSentToTheSubscriptionsOfItsVerbWithIdentifiersOnly(): void
    {
        $journal = $this->journal([
            new WebhookSubscription('quests', 'https://quests.example/hooks', 'other', ['quest.*'], consent: false),
            new WebhookSubscription('stats', 'https://stats.example/hooks', 's3cret', ['game.*'], consent: false),
        ]);

        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:9', 3, ['system' => 'pf2e']));
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:9', 3, ['system' => 'pf2e']));
        $journal->record(Activity::of('k2', 'member:1', 'news.read', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->cancel('k1');

        self::assertCount(2, $this->sent);
        [$recorded, $cancelled] = $this->sent->getArrayCopy();
        self::assertInstanceOf(SendWebhookMessage::class, $recorded);
        self::assertSame('https://stats.example/hooks', $recorded->getSubscriber()->getUrl());
        self::assertSame('s3cret', $recorded->getSubscriber()->getSecret());
        self::assertSame('activity.recorded', $recorded->getEvent()->getName());
        self::assertSame('activity-1', $recorded->getEvent()->getId());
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
        ], $recorded->getEvent()->getPayload());
        self::assertInstanceOf(SendWebhookMessage::class, $cancelled);
        self::assertSame('activity.cancelled', $cancelled->getEvent()->getName());
        self::assertSame('activity-3', $cancelled->getEvent()->getId());
        self::assertSame(['type' => 'activity.cancelled', 'kind' => 'cancelled', 'key' => 'k1'], ['type' => $cancelled->getEvent()->getPayload()['type'], 'kind' => $this->data($cancelled)['kind'], 'key' => $this->data($cancelled)['key']]);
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
        $journal = $this->journal([new WebhookSubscription('discord', 'https://discord.example/', 's', ['kudos.*'])], $consent);

        $journal->record(Activity::of('k1', 'member:2', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:1'));
        $journal->record(Activity::of('k2', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:2'));
        $journal->record(Activity::of('k3', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:3'));
        $journal->record(Activity::of('k4', 'member:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'game:2'));

        self::assertSame([['k2', null], ['k3', 'member:3'], ['k4', 'game:2']], array_map(fn (object $message): array => [$this->data($message)['key'], $this->data($message)['object']], $this->sent->getArrayCopy()));
        self::assertSame(['discord:member:2', 'discord:member:1', 'discord:member:2', 'discord:member:1', 'discord:member:3', 'discord:member:1'], $consent->asked);
    }

    public function testWithoutAnAnswerOfTheApplicationNoMemberAgreed(): void
    {
        $journal = $this->journal([new WebhookSubscription('discord', 'https://discord.example/', 's', ['*'])]);
        $journal->record(Activity::of('k1', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));

        self::assertSame([], $this->sent->getArrayCopy());
    }

    public function testTheObjectOfAnotherKindOfMemberIsTheMemberKindConfigured(): void
    {
        $journal = new Journal(new InMemoryActivityLog(), new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [
            new ActivityWebhooks($this->bus(), [new WebhookSubscription('a', 'https://a.example/', 's', ['*'])], $this->only('user:1'), 'user'),
        ]);

        $journal->record(Activity::of('k1', 'user:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'user:2'));
        $journal->record(Activity::of('k2', 'user:1', 'kudos.given', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), 'member:2'));

        self::assertSame([null, 'member:2'], array_map(fn (object $message): mixed => $this->data($message)['object'], $this->sent->getArrayCopy()));
    }

    public function testTheMembersOutOfPlayAreNeverSent(): void
    {
        $journal = new Journal(new InMemoryActivityLog(), new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [
            new ActivityWebhooks($this->bus(), [new WebhookSubscription('a', 'https://a.example/', 's', ['*'], consent: false)], new NoWebhookConsent()),
        ], outOfPlay: OutOfPlayMembers::of(['member:staff']));

        $journal->record(Activity::of('k1', 'member:staff', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));
        $journal->record(Activity::of('k2', 'member:1', 'game.won', new DateTimeImmutable('2026-11-07 10:00:00 UTC')));

        self::assertSame(['k2'], array_map(fn (object $message): mixed => $this->data($message)['key'], $this->sent->getArrayCopy()));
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
        return new Journal(new InMemoryActivityLog(), new Clock('2026-11-07 12:00:00 UTC'), new Verbs(), [new ActivityWebhooks($this->bus(), $subscriptions, $consent)]);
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
     * @return array<array-key, mixed>
     */
    private function data(object $message): array
    {
        self::assertInstanceOf(SendWebhookMessage::class, $message);
        $data = $message->getEvent()->getPayload()['data'] ?? null;
        self::assertIsArray($data);

        return $data;
    }

    private function bus(): MessageBusInterface
    {
        return new readonly class($this->sent) implements MessageBusInterface {
            /**
             * @param ArrayObject<int, object> $sent
             */
            public function __construct(
                private ArrayObject $sent,
            ) {
            }

            #[Override]
            public function dispatch(object $message, array $stamps = []): Envelope
            {
                $this->sent->append($message);

                return new Envelope($message, $stamps);
            }
        };
    }
}
