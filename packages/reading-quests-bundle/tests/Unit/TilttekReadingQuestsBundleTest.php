<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit;

use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Activity\Journal;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\BookShelfInterface;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingGoals;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Application\ReaderGoals;
use Tilttek\ReadingQuestsBundle\Application\ReadingTracker;
use Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection\ReadingQuestsServices;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingSchemaListener;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Privacy\ReadingPrivacy;
use Tilttek\ReadingQuestsBundle\TilttekReadingQuestsBundle;

#[CoversClass(TilttekReadingQuestsBundle::class)]
#[CoversClass(ReadingQuestsServices::class)]
final class TilttekReadingQuestsBundleTest extends TestCase
{
    public function testTheServicesByDefault(): void
    {
        $container = $this->load([]);
        $connection = new Reference('doctrine.dbal.default_connection');

        self::assertSame('tilttek_reading_quests', $this->extension()->getAlias());
        self::assertSame([
            'service_container',
            DbalReadingRepository::class,
            DbalGoalRepository::class,
            ReadingSchemaListener::class,
            InMemoryBookShelf::class,
            ReadingMeasure::class,
            ReadingActivities::class,
            ReadingRecorder::class,
            ReadingGoals::class,
            ReadingTracker::class,
            ReaderGoals::class,
            ReadingPrivacy::class,
        ], array_keys($container->getDefinitions()));

        foreach ([ReadingRepository::class => DbalReadingRepository::class, GoalRepository::class => DbalGoalRepository::class, BookShelfInterface::class => InMemoryBookShelf::class] as $port => $service) {
            self::assertSame([$service, true], [(string) $container->getAlias($port), $container->getAlias($port)->isPublic()]);
            self::assertFalse($container->getDefinition($service)->isPublic());
        }

        self::assertEquals([$connection], $container->getDefinition(DbalReadingRepository::class)->getArguments());
        self::assertEquals([$connection], $container->getDefinition(DbalGoalRepository::class)->getArguments());
        self::assertEquals([$connection, false], $container->getDefinition(ReadingSchemaListener::class)->getArguments());
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'default']]], $container->getDefinition(ReadingSchemaListener::class)->getTags());
        self::assertSame([InMemoryBookShelf::class, 'fromArray'], $container->getDefinition(InMemoryBookShelf::class)->getFactory());
        self::assertSame([[]], $container->getDefinition(InMemoryBookShelf::class)->getArguments());
        self::assertSame([ReadingMeasure::class, 'pages'], $container->getDefinition(ReadingMeasure::class)->getFactory());
        self::assertSame([], $container->getDefinition(ReadingMeasure::class)->getArguments());
        self::assertEquals([new Reference(ReadingMeasure::class)], $container->getDefinition(ReadingActivities::class)->getArguments());
        self::assertEquals([new Reference(Journal::class), new Reference(BookShelfInterface::class), new Reference(ReadingActivities::class)], $container->getDefinition(ReadingRecorder::class)->getArguments());
        self::assertEquals([new Reference(Journal::class), new Reference('clock'), new Definition(DateTimeZone::class, ['UTC'])], $container->getDefinition(ReadingGoals::class)->getArguments());
        self::assertEquals([
            new Reference(ReadingRepository::class),
            new Reference(ReadingRecorder::class),
            new Reference('clock'),
            new Reference(EventDispatcherInterface::class, ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
            100,
        ], $container->getDefinition(ReadingTracker::class)->getArguments());
        $dispatcher = $container->getDefinition(ReadingTracker::class)->getArgument(3);
        self::assertInstanceOf(Reference::class, $dispatcher);
        self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $dispatcher->getInvalidBehavior());
        self::assertEquals([new Reference(GoalRepository::class), new Reference(ReadingGoals::class), ReadingUnit::Pages], $container->getDefinition(ReaderGoals::class)->getArguments());

        foreach ([ReadingRecorder::class, ReadingGoals::class, ReadingTracker::class, ReaderGoals::class] as $public) {
            self::assertTrue($container->getDefinition($public)->isPublic(), $public);
        }

        foreach ([ReadingMeasure::class, ReadingActivities::class, ReadingPrivacy::class] as $private) {
            self::assertFalse($container->getDefinition($private)->isPublic(), $private);
        }

        self::assertEquals([new Reference(DbalReadingRepository::class), new Reference(DbalGoalRepository::class), 'member'], $container->getDefinition(ReadingPrivacy::class)->getArguments());
        self::assertSame(['phil_privacy.exporter' => [[]], 'phil_privacy.eraser' => [[]]], $container->getDefinition(ReadingPrivacy::class)->getTags());
    }

    public function testEveryOptionGiven(): void
    {
        $container = $this->load([
            'connection' => 'reading',
            'measure' => ['unit' => 'minutes', 'characters_per_minute' => 1500],
            'completion_percent' => 90,
            'timezone' => 'America/Toronto',
            'shelf' => ['source' => 'doctrine'],
            'privacy' => ['member_kind' => 'user'],
        ]);
        $connection = new Reference('doctrine.dbal.reading_connection');

        self::assertEquals([$connection], $container->getDefinition(DbalReadingRepository::class)->getArguments());
        self::assertEquals([$connection, true], $container->getDefinition(ReadingSchemaListener::class)->getArguments());
        self::assertSame(['doctrine.event_listener' => [['event' => 'postGenerateSchema', 'connection' => 'reading']]], $container->getDefinition(ReadingSchemaListener::class)->getTags());
        self::assertEquals([$connection], $container->getDefinition(DbalBookShelf::class)->getArguments());
        self::assertTrue($container->getDefinition(DbalBookShelf::class)->isPublic());
        self::assertSame([DbalBookShelf::class, true], [(string) $container->getAlias(BookShelfInterface::class), $container->getAlias(BookShelfInterface::class)->isPublic()]);
        self::assertFalse($container->hasDefinition(InMemoryBookShelf::class));
        self::assertSame([ReadingMeasure::class, 'minutes'], $container->getDefinition(ReadingMeasure::class)->getFactory());
        self::assertSame([1500], $container->getDefinition(ReadingMeasure::class)->getArguments());
        self::assertSame(90, $container->getDefinition(ReadingTracker::class)->getArgument(4));
        self::assertEquals(new Definition(DateTimeZone::class, ['America/Toronto']), $container->getDefinition(ReadingGoals::class)->getArgument(2));
        self::assertSame(ReadingUnit::Minutes, $container->getDefinition(ReaderGoals::class)->getArgument(2));
        self::assertSame('user', $container->getDefinition(ReadingPrivacy::class)->getArgument(2));
    }

    public function testEveryDefaultAndEveryChoiceOfTheOptions(): void
    {
        $container = $this->load(['store' => 'doctrine', 'measure' => ['unit' => 'pages'], 'completion_percent' => 100, 'shelf' => ['source' => 'config']]);

        self::assertSame([ReadingMeasure::class, 'pages'], $container->getDefinition(ReadingMeasure::class)->getFactory());
        self::assertSame(100, $container->getDefinition(ReadingTracker::class)->getArgument(4));
        self::assertTrue($container->hasDefinition(InMemoryBookShelf::class));
        self::assertFalse($container->hasDefinition(DbalBookShelf::class));
        self::assertSame([1000], $this->load(['measure' => ['unit' => 'minutes']])->getDefinition(ReadingMeasure::class)->getArguments());
    }

    public function testTheBooksOfTheConfigurationKeepTheirIdentifiers(): void
    {
        $books = ['core-rules' => ['pages' => 320, 'facts' => ['system' => 'dnd5e', 'local_author' => true]], 'zine' => []];
        $container = $this->load(['shelf' => ['books' => $books]]);

        self::assertSame([['core-rules' => ['pages' => 320, 'facts' => ['system' => 'dnd5e', 'local_author' => true]], 'zine' => ['pages' => null, 'facts' => []]]], $container->getDefinition(InMemoryBookShelf::class)->getArguments());
        $definitions = $container->getDefinition(InMemoryBookShelf::class)->getArgument(0);
        self::assertIsArray($definitions);
        self::assertEquals(new Book('core-rules', 320, ['system' => 'dnd5e', 'local_author' => true]), InMemoryBookShelf::fromArray($definitions)->get('core-rules'));
    }

    public function testTheApplicationsShelf(): void
    {
        $container = $this->load(['shelf' => ['source' => 'service', 'service' => 'app.catalogue']]);

        self::assertSame(['app.catalogue', true], [(string) $container->getAlias(BookShelfInterface::class), $container->getAlias(BookShelfInterface::class)->isPublic()]);
        self::assertFalse($container->hasDefinition(InMemoryBookShelf::class));
        self::assertFalse($container->hasDefinition(DbalBookShelf::class));
        self::assertEquals([new Reference('doctrine.dbal.default_connection'), false], $container->getDefinition(ReadingSchemaListener::class)->getArguments());
    }

    public function testInMemoryNeitherTheTablesNorThePrivacyModule(): void
    {
        $container = $this->load(['store' => 'memory']);

        self::assertSame([
            'service_container',
            InMemoryReadingRepository::class,
            InMemoryGoalRepository::class,
            InMemoryBookShelf::class,
            ReadingMeasure::class,
            ReadingActivities::class,
            ReadingRecorder::class,
            ReadingGoals::class,
            ReadingTracker::class,
            ReaderGoals::class,
        ], array_keys($container->getDefinitions()));

        foreach ([ReadingRepository::class => InMemoryReadingRepository::class, GoalRepository::class => InMemoryGoalRepository::class] as $port => $service) {
            self::assertSame([$service, true], [(string) $container->getAlias($port), $container->getAlias($port)->isPublic()]);
            self::assertSame(['kernel.reset' => [['method' => 'reset']]], $container->getDefinition($service)->getTags());
            self::assertSame([], $container->getDefinition($service)->getArguments());
        }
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
        yield 'an unknown store' => [['store' => 'files'], 'store'];
        yield 'an empty connection' => [['connection' => ''], 'connection'];
        yield 'an unknown unit' => [['measure' => ['unit' => 'words']], 'unit'];
        yield 'no speed' => [['measure' => ['characters_per_minute' => 0]], 'characters_per_minute'];
        yield 'a speed too high' => [['measure' => ['characters_per_minute' => 100_001]], 'characters_per_minute'];
        yield 'a completion of 0' => [['completion_percent' => 0], 'completion_percent'];
        yield 'a completion above 100' => [['completion_percent' => 101], 'completion_percent'];
        yield 'an unknown timezone' => [['timezone' => 'Mars/Olympus'], '"timezone": "Mars/Olympus" is not a timezone of PHP'];
        yield 'a service shelf without its service' => [['shelf' => ['source' => 'service']], '"shelf.service" names the application\'s shelf'];
        yield 'a shelf in a database not used' => [['store' => 'memory', 'shelf' => ['source' => 'doctrine']], '"shelf.source: doctrine" keeps the books in the database'];
        yield 'books for another source' => [['shelf' => ['source' => 'doctrine', 'books' => ['zine' => []]]], '"shelf.books" is read only when "shelf.source" is "config"; it is "doctrine".'];
        yield 'a book with too many pages' => [['shelf' => ['books' => ['zine' => ['pages' => 100_001]]]], 'A book has 1 to 100000 pages'];
        yield 'a book with the reserved fact' => [['shelf' => ['books' => ['zine' => ['facts' => ['unit' => 'pages']]]]], 'cannot set the fact "unit"'];
        yield 'a book with a nested fact' => [['shelf' => ['books' => ['zine' => ['facts' => ['system' => ['a']]]]]], 'gives the fact "system" a value'];
        yield 'a fact named with a dash, not turned into an underscore' => [['shelf' => ['books' => ['zine' => ['facts' => ['local-author' => true]]]]], '"local-author" is not a context entry name'];
        yield 'a book with an unknown key' => [['shelf' => ['books' => ['zine' => ['title' => 'Zine']]]], 'title'];
        yield 'an unknown source' => [['shelf' => ['source' => 'files']], 'source'];
        yield 'a member kind with a colon' => [['privacy' => ['member_kind' => 'member:x']], '"privacy.member_kind" is 1 to 64 lowercase letters'];
        yield 'a member kind in capitals' => [['privacy' => ['member_kind' => 'Member']], '"privacy.member_kind"'];
        yield 'a member kind starting with a digit' => [['privacy' => ['member_kind' => '1member']], '"privacy.member_kind"'];
        yield 'a member kind ending with a line break' => [['privacy' => ['member_kind' => "member\n"]], '"privacy.member_kind"'];
        yield 'a member kind too long' => [['privacy' => ['member_kind' => str_repeat('m', 65)]], '"privacy.member_kind"'];
    }

    public function testTheBoundsOfTheOptionsAreTaken(): void
    {
        $kind = 'm'.str_repeat('a_-.', 15).'abc';
        self::assertSame(64, \strlen($kind));
        $container = $this->load(['measure' => ['unit' => 'minutes', 'characters_per_minute' => 100_000], 'completion_percent' => 1, 'privacy' => ['member_kind' => $kind]]);

        self::assertSame([100_000], $container->getDefinition(ReadingMeasure::class)->getArguments());
        self::assertSame(1, $container->getDefinition(ReadingTracker::class)->getArgument(4));
        self::assertSame($kind, $container->getDefinition(ReadingPrivacy::class)->getArgument(2));
        self::assertSame([1], $this->load(['measure' => ['unit' => 'minutes', 'characters_per_minute' => 1]])->getDefinition(ReadingMeasure::class)->getArguments());
    }

    public function testTheRefusalOfABookKeepsTheLibrarysReason(): void
    {
        try {
            $this->load(['shelf' => ['books' => ['zine' => ['pages' => 0]]]]);
            self::fail('The book is refused.');
        } catch (InvalidConfigurationException $invalidConfigurationException) {
            self::assertInstanceOf(InvalidReadingQuest::class, $invalidConfigurationException->getPrevious());
            self::assertSame(0, $invalidConfigurationException->getCode());
        }
    }

    public function testTheRefusalOfATimezoneKeepsItsCause(): void
    {
        try {
            $this->load(['timezone' => 'Nowhere']);
            self::fail('The timezone is refused.');
        } catch (InvalidConfigurationException $invalidConfigurationException) {
            self::assertNotNull($invalidConfigurationException->getPrevious());
            self::assertSame(0, $invalidConfigurationException->getCode());
        }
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
        $extension = new TilttekReadingQuestsBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
