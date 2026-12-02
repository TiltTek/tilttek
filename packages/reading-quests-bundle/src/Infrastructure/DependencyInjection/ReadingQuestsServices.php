<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection;

use DateTimeZone;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Exception;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\ActivityBundle\Infrastructure\DependencyInjection\ActivityServices;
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
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingSchemaListener;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Memory\InMemoryReadingRepository;

/**
 * The bundle's services: the measure, the shelf — from the configuration, a table or the application's service —, the
 * readings and goals on Doctrine DBAL or in memory, `ReadingRecorder` and `ReadingGoals` on the activity journal of
 * `tilttek/activity-bundle`, `ReadingTracker` and `ReaderGoals`; the schema listener when the ORM is installed. The
 * configuration is checked when the container is compiled.
 *
 * @phpstan-type Config array{store: string, connection: string, measure: array{unit: string, characters_per_minute: int}, completion_percent: int, timezone: string, shelf: array{source: string, service: ?string, books: array<string, array{pages: ?int, facts: array<string, mixed>}>}, privacy: array{member_kind: string}}
 */
final class ReadingQuestsServices
{
    private function __construct()
    {
    }

    /**
     * @param Config $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        self::check($config);
        $connection = new Reference(\sprintf('doctrine.dbal.%s_connection', $config['connection']));
        $doctrine = 'doctrine' === $config['store'];
        $journal = new Reference(ActivityServices::JOURNAL);
        $clock = new Reference('clock');

        if ($doctrine) {
            $container->register(DbalReadingRepository::class, DbalReadingRepository::class)->setArguments([$connection]);
            $container->register(DbalGoalRepository::class, DbalGoalRepository::class)->setArguments([$connection]);
            $container->setAlias(ReadingRepository::class, DbalReadingRepository::class)->setPublic(true);
            $container->setAlias(GoalRepository::class, DbalGoalRepository::class)->setPublic(true);

            if (class_exists(GenerateSchemaEventArgs::class)) {
                $container->register(ReadingSchemaListener::class, ReadingSchemaListener::class)
                    ->setArguments([$connection, 'doctrine' === $config['shelf']['source']])
                    ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $config['connection']]);
            }
        } else {
            $container->register(InMemoryReadingRepository::class, InMemoryReadingRepository::class)->addTag('kernel.reset', ['method' => 'reset']);
            $container->register(InMemoryGoalRepository::class, InMemoryGoalRepository::class)->addTag('kernel.reset', ['method' => 'reset']);
            $container->setAlias(ReadingRepository::class, InMemoryReadingRepository::class)->setPublic(true);
            $container->setAlias(GoalRepository::class, InMemoryGoalRepository::class)->setPublic(true);
        }

        self::shelf($container, $config, $connection);

        $minutes = ReadingUnit::Minutes->value === $config['measure']['unit'];
        $container->register(ReadingMeasure::class, ReadingMeasure::class)
            ->setFactory([ReadingMeasure::class, $minutes ? 'minutes' : 'pages'])
            ->setArguments($minutes ? [$config['measure']['characters_per_minute']] : []);
        $container->register(ReadingActivities::class, ReadingActivities::class)->setArguments([new Reference(ReadingMeasure::class)]);
        $container->register(ReadingRecorder::class, ReadingRecorder::class)
            ->setArguments([$journal, new Reference(BookShelfInterface::class), new Reference(ReadingActivities::class)])
            ->setPublic(true);
        $container->register(ReadingGoals::class, ReadingGoals::class)
            ->setArguments([$journal, $clock, new Definition(DateTimeZone::class, [$config['timezone']])])
            ->setPublic(true);
        $container->register(ReadingTracker::class, ReadingTracker::class)
            ->setArguments([
                new Reference(ReadingRepository::class),
                new Reference(ReadingRecorder::class),
                $clock,
                new Reference(EventDispatcherInterface::class, ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
                $config['completion_percent'],
            ])
            ->setPublic(true);
        $container->register(ReaderGoals::class, ReaderGoals::class)
            ->setArguments([new Reference(GoalRepository::class), new Reference(ReadingGoals::class), ReadingUnit::from($config['measure']['unit'])])
            ->setPublic(true);
    }

    /**
     * The arguments of the privacy module the bundle class registers when `phil/privacy-bundle` is installed and the
     * readings are kept in the database.
     *
     * @param Config $config
     *
     * @return list<Reference|string>
     */
    public static function privacyArguments(array $config): array
    {
        return [new Reference(DbalReadingRepository::class), new Reference(DbalGoalRepository::class), $config['privacy']['member_kind']];
    }

    /**
     * @param Config $config
     */
    private static function shelf(ContainerBuilder $container, array $config, Reference $connection): void
    {
        $shelf = $config['shelf'];

        if ('service' === $shelf['source']) {
            $container->setAlias(BookShelfInterface::class, (string) $shelf['service'])->setPublic(true);

            return;
        }

        if ('doctrine' === $shelf['source']) {
            $container->register(DbalBookShelf::class, DbalBookShelf::class)->setArguments([$connection])->setPublic(true);
            $container->setAlias(BookShelfInterface::class, DbalBookShelf::class)->setPublic(true);

            return;
        }

        $container->register(InMemoryBookShelf::class, InMemoryBookShelf::class)
            ->setFactory([InMemoryBookShelf::class, 'fromArray'])
            ->setArguments([$shelf['books']]);
        $container->setAlias(BookShelfInterface::class, InMemoryBookShelf::class)->setPublic(true);
    }

    /**
     * Refuses at compile time what would fail at the first reading.
     *
     * @param Config $config
     */
    private static function check(array $config): void
    {
        $shelf = $config['shelf'];

        if ('service' === $shelf['source'] && null === $shelf['service']) {
            throw new InvalidConfigurationException('"shelf.service" names the application\'s shelf when "shelf.source" is "service".');
        }

        if ('doctrine' === $shelf['source'] && 'doctrine' !== $config['store']) {
            throw new InvalidConfigurationException('"shelf.source: doctrine" keeps the books in the database, which "store: memory" does not use.');
        }

        if ('config' !== $shelf['source'] && [] !== $shelf['books']) {
            throw new InvalidConfigurationException(\sprintf('"shelf.books" is read only when "shelf.source" is "config"; it is "%s".', $shelf['source']));
        }

        try {
            InMemoryBookShelf::fromArray($shelf['books']);
        } catch (InvalidReadingQuest $invalidReadingQuest) {
            throw new InvalidConfigurationException($invalidReadingQuest->getMessage(), 0, $invalidReadingQuest);
        }

        try {
            new DateTimeZone($config['timezone']);
        } catch (Exception $exception) {
            throw new InvalidConfigurationException(\sprintf('"timezone": "%s" is not a timezone of PHP, such as "America/Toronto".', $config['timezone']), 0, $exception);
        }

        if (1 !== preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $config['privacy']['member_kind'])) {
            throw new InvalidConfigurationException('"privacy.member_kind" is 1 to 64 lowercase letters, digits, "_", "." or "-", starting with a letter.');
        }
    }
}
