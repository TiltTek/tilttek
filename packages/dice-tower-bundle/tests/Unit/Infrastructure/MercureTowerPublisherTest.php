<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Symfony\Component\Mercure\Exception\RuntimeException;
use Symfony\Component\Mercure\Update;
use Tilttek\DiceTowerBundle\Application\TowerEntry;
use Tilttek\DiceTowerBundle\Application\TowerTopics;
use Tilttek\DiceTowerBundle\Infrastructure\Memory\InMemoryTowerDropRepository;
use Tilttek\DiceTowerBundle\Infrastructure\Mercure\MercureTowerPublisher;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\RecordingLogger;

#[CoversClass(MercureTowerPublisher::class)]
#[CoversClass(TowerTopics::class)]
final class MercureTowerPublisherTest extends TestCase
{
    public function testAnEntryIsPushedPrivatelyToTheTopicOfItsTable(): void
    {
        $hub = new RecordingHub();
        $entry = $this->entry();

        new MercureTowerPublisher($hub, new TowerTopics())->publish($entry);

        self::assertCount(1, $hub->updates);
        self::assertSame(['urn:tilttek:dice-tower:table%3Agrand%20hall'], $hub->updates[0]->getTopics());
        self::assertTrue($hub->updates[0]->isPrivate());
        self::assertSame(json_encode($entry->toArray(), \JSON_THROW_ON_ERROR), $hub->updates[0]->getData());
    }

    public function testTheTopicsHaveTheConfiguredPrefix(): void
    {
        $hub = new RecordingHub();
        new MercureTowerPublisher($hub, new TowerTopics('https://example.com/towers/'))->publish($this->entry());

        self::assertSame(['https://example.com/towers/table%3Agrand%20hall'], $hub->updates[0]->getTopics());
    }

    public function testAfterARenewalEntriesGoToTheNewTopicAndTheFormerOneIsToldOnce(): void
    {
        $hub = new RecordingHub();
        $drops = new InMemoryTowerDropRepository();
        $publisher = new MercureTowerPublisher($hub, new TowerTopics(drops: $drops));
        $table = ResourceReference::fromString('table:grand hall');

        $publisher->renewed($table, $drops->renew($table) - 1);
        $publisher->publish($this->entry());
        $publisher->renewed($table, $drops->renew($table) - 1);

        self::assertSame(
            [['urn:tilttek:dice-tower:table%3Agrand%20hall'], ['urn:tilttek:dice-tower:table%3Agrand%20hall/1'], ['urn:tilttek:dice-tower:table%3Agrand%20hall/1']],
            array_map(static fn (Update $update): array => $update->getTopics(), $hub->updates),
        );
        self::assertSame([MercureTowerPublisher::RENEWED, true], [$hub->updates[0]->getData(), $hub->updates[0]->isPrivate()]);
        self::assertSame(['renewed' => true], json_decode($hub->updates[2]->getData(), true, 512, \JSON_THROW_ON_ERROR));
        self::assertTrue($hub->updates[2]->isPrivate());
    }

    public function testARenewalTheHubCannotReceiveIsLoggedAndWithoutHubNothingIsPushed(): void
    {
        $logger = new RecordingLogger();
        new MercureTowerPublisher(new RecordingHub(failing: true), new TowerTopics(), $logger)->renewed(ResourceReference::fromString('table:7'), 0);
        new MercureTowerPublisher(new RecordingHub(failing: true), new TowerTopics())->renewed(ResourceReference::fromString('table:7'), 0);
        new MercureTowerPublisher(null, new TowerTopics(), $logger)->renewed(ResourceReference::fromString('table:7'), 0);

        self::assertCount(1, $logger->records);
        self::assertSame(LogLevel::WARNING, $logger->records[0][0]);
        self::assertSame('The renewal of the topic of the tower of "table:7" could not be pushed to Mercure: The hub is down.', $logger->records[0][1]);
        self::assertInstanceOf(RuntimeException::class, $logger->records[0][2]['exception']);
        self::assertSame(['table:7', 'The hub is down.'], [$logger->records[0][2]['table'], $logger->records[0][2]['message']]);
    }

    public function testAHubThatCannotBeReachedIsLogged(): void
    {
        $logger = new RecordingLogger();
        new MercureTowerPublisher(new RecordingHub(failing: true), new TowerTopics(), $logger)->publish($this->entry());

        self::assertCount(1, $logger->records);
        self::assertSame(LogLevel::WARNING, $logger->records[0][0]);
        self::assertSame('The entry 3 of the tower of "table:grand hall" could not be pushed to Mercure: The hub is down.', $logger->records[0][1]);
        self::assertInstanceOf(RuntimeException::class, $logger->records[0][2]['exception']);
        self::assertSame('The hub is down.', $logger->records[0][2]['message']);

        new MercureTowerPublisher(new RecordingHub(failing: true), new TowerTopics())->publish($this->entry());
    }

    public function testWithoutHubNothingIsPushed(): void
    {
        $logger = new RecordingLogger();
        new MercureTowerPublisher(null, new TowerTopics(), $logger)->publish($this->entry());

        self::assertSame([], $logger->records);
    }

    private function entry(): TowerEntry
    {
        return new TowerEntry(3, 'table:grand hall', 'abc', 'member:1', new DateTimeImmutable('2026-11-12 20:00:00 UTC'), []);
    }
}
