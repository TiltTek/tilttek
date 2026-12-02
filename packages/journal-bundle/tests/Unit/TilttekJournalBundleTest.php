<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Export\MarkdownExport;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Store\InMemoryJournalStore;
use Tilttek\JournalBundle\Infrastructure\DependencyInjection\JournalServices;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalSchemaListener;
use Tilttek\JournalBundle\Infrastructure\Event\DispatchingObserver;
use Tilttek\JournalBundle\Infrastructure\Privacy\JournalPrivacy;
use Tilttek\JournalBundle\TilttekJournalBundle;
use Tilttek\PlayerKnowledge\Knowledge;

#[CoversClass(TilttekJournalBundle::class)]
#[CoversClass(JournalServices::class)]
final class TilttekJournalBundleTest extends TestCase
{
    public function testTheServicesByDefault(): void
    {
        $container = $this->load([]);
        $connection = new Reference('doctrine.dbal.default_connection');

        self::assertSame('tilttek_journal', $this->extension()->getAlias());
        self::assertSame([
            'service_container',
            DbalJournalStore::class,
            JournalSchemaListener::class,
            DispatchingObserver::class,
            Journal::class,
            MarkdownExport::class,
            JournalPrivacy::class,
        ], array_keys($container->getDefinitions()));

        foreach ([JournalStoreInterface::class => DbalJournalStore::class, JournalObserverInterface::class => DispatchingObserver::class] as $port => $service) {
            self::assertSame([$service, true], [(string) $container->getAlias($port), $container->getAlias($port)->isPublic()]);
            self::assertFalse($container->getDefinition($service)->isPublic());
        }

        self::assertEquals([$connection], $container->getDefinition(DbalJournalStore::class)->getArguments());
        self::assertEquals([$connection], $container->getDefinition(JournalSchemaListener::class)->getArguments());
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'default']]], $container->getDefinition(JournalSchemaListener::class)->getTags());
        self::assertEquals([new Reference(EventDispatcherInterface::class, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)], $container->getDefinition(DispatchingObserver::class)->getArguments());
        self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $this->reference($container->getDefinition(DispatchingObserver::class)->getArgument(0))->getInvalidBehavior());
        self::assertEquals([
            new Reference(JournalStoreInterface::class),
            new Reference(Knowledge::class),
            null,
            null,
            new Reference(JournalObserverInterface::class),
        ], $container->getDefinition(Journal::class)->getArguments());
        self::assertSame(ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE, $this->reference($container->getDefinition(Journal::class)->getArgument(1))->getInvalidBehavior(), 'Without a store of secrets, the application defines Knowledge.');
        self::assertTrue($container->getDefinition(Journal::class)->isPublic());
        self::assertSame(['%s.md'], $container->getDefinition(MarkdownExport::class)->getArguments());
        self::assertTrue($container->getDefinition(MarkdownExport::class)->isPublic());
        self::assertEquals([new Reference(DbalJournalStore::class), 'member', false, new Reference(JournalObserverInterface::class)], $container->getDefinition(JournalPrivacy::class)->getArguments());
        self::assertSame(['phil_privacy.exporter' => [[]], 'phil_privacy.eraser' => [[]]], $container->getDefinition(JournalPrivacy::class)->getTags());
    }

    public function testEveryOptionGiven(): void
    {
        $container = $this->load([
            'store' => 'doctrine',
            'connection' => 'journal',
            'knowledge_store' => 'app.knowledge_store',
            'pages_service' => 'app.pages',
            'session_events_service' => 'app.session_events',
            'markdown' => ['page_link' => '/wiki/%s'],
            'privacy' => ['member_kind' => 'user', 'session_summaries' => 'keep'],
        ]);
        $connection = new Reference('doctrine.dbal.journal_connection');

        self::assertEquals([$connection], $container->getDefinition(DbalJournalStore::class)->getArguments());
        self::assertEquals([$connection], $container->getDefinition(JournalSchemaListener::class)->getArguments());
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'journal']]], $container->getDefinition(JournalSchemaListener::class)->getTags());
        self::assertEquals([new Reference('app.knowledge_store')], $container->getDefinition(Knowledge::class)->getArguments());
        self::assertTrue($container->getDefinition(Knowledge::class)->isPublic());
        self::assertEquals([
            new Reference(JournalStoreInterface::class),
            new Reference(Knowledge::class),
            new Reference('app.pages'),
            new Reference('app.session_events'),
            new Reference(JournalObserverInterface::class),
        ], $container->getDefinition(Journal::class)->getArguments());
        self::assertSame(['/wiki/%s'], $container->getDefinition(MarkdownExport::class)->getArguments());
        self::assertEquals([new Reference(DbalJournalStore::class), 'user', true, new Reference(JournalObserverInterface::class)], $container->getDefinition(JournalPrivacy::class)->getArguments());
    }

    public function testInMemoryNeitherTheTablesNorThePrivacyModule(): void
    {
        $container = $this->load(['store' => 'memory']);

        self::assertSame([
            'service_container',
            InMemoryJournalStore::class,
            DispatchingObserver::class,
            Journal::class,
            MarkdownExport::class,
        ], array_keys($container->getDefinitions()));
        self::assertSame([InMemoryJournalStore::class, true], [(string) $container->getAlias(JournalStoreInterface::class), $container->getAlias(JournalStoreInterface::class)->isPublic()]);
        self::assertSame([], $container->getDefinition(InMemoryJournalStore::class)->getArguments());
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refusedConfigurations')]
    public function testAConfigurationThatWouldFailLaterIsRefusedAtCompileTime(array $config, string $message): void
    {
        try {
            $this->load($config);
            self::fail('The configuration is refused.');
        } catch (InvalidConfigurationException $invalidConfigurationException) {
            self::assertStringContainsString($message, $invalidConfigurationException->getMessage());
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedConfigurations(): iterable
    {
        yield 'a link without its page' => [['markdown' => ['page_link' => '/wiki/']], '"markdown.page_link": The link of a page holds "%s" once'];
        yield 'a link with another %' => [['markdown' => ['page_link' => '/wiki/%s?a=%d']], '"markdown.page_link"'];
        yield 'an unknown store' => [['store' => 'files'], 'store'];
        yield 'an unknown fate of the summaries' => [['privacy' => ['session_summaries' => 'archive']], 'session_summaries'];
        yield 'a member kind with a colon' => [['privacy' => ['member_kind' => 'member:x']], '"privacy.member_kind" is 1 to 64 lowercase letters'];
        yield 'a member kind in capitals' => [['privacy' => ['member_kind' => 'Member']], '"privacy.member_kind"'];
        yield 'a member kind starting with a digit' => [['privacy' => ['member_kind' => '1member']], '"privacy.member_kind"'];
        yield 'a member kind ending with a line break' => [['privacy' => ['member_kind' => "member\n"]], '"privacy.member_kind"'];
        yield 'a member kind too long' => [['privacy' => ['member_kind' => str_repeat('m', 65)]], '"privacy.member_kind"'];
        yield 'an empty connection' => [['connection' => ''], 'connection'];
    }

    public function testDeletingTheSummariesCanBeSaidOutright(): void
    {
        $privacy = $this->load(['privacy' => ['session_summaries' => 'delete']])->getDefinition(JournalPrivacy::class);

        self::assertFalse($privacy->getArgument(2));
    }

    public function testTheLongestMemberKindIsTaken(): void
    {
        $kind = 'm'.str_repeat('a_-9', 15).'abc';
        self::assertSame(64, \strlen($kind));

        self::assertSame($kind, $this->load(['privacy' => ['member_kind' => $kind]])->getDefinition(JournalPrivacy::class)->getArgument(1));
    }

    public function testTheRefusalOfALinkKeepsTheLibrarysReason(): void
    {
        try {
            $this->load(['markdown' => ['page_link' => 'none']]);
            self::fail('The link is refused.');
        } catch (InvalidConfigurationException $invalidConfigurationException) {
            self::assertInstanceOf(InvalidJournal::class, $invalidConfigurationException->getPrevious());
            self::assertSame(0, $invalidConfigurationException->getCode());
        }
    }

    private function reference(mixed $argument): Reference
    {
        self::assertInstanceOf(Reference::class, $argument);

        return $argument;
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
        $extension = new TilttekJournalBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
