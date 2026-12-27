<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\Projection;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\ProgressionBundle\TilttekProgressionBundle;
use UnexpectedValueException;

/**
 * The projections as the container of the bundle builds them, on the tables of a connection, kept up to date by a
 * journal in memory.
 */
final readonly class ProjectionKit
{
    public MemoryLogger $logger;

    public EventLog $events;

    public ContainerBuilder $container;

    private Clock $clock;

    private Journal $journal;

    private Projector $projector;

    private Projections $projections;

    /**
     * @param array<string, mixed>     $config
     * @param class-string<Projection> $projections
     */
    public function __construct(
        public Connection $connection,
        array $config,
        string ...$projections,
    ) {
        $this->logger = new MemoryLogger();
        $this->events = new EventLog();
        $this->clock = new Clock();
        $this->container = new ContainerBuilder();
        $extension = new TilttekProgressionBundle()->getContainerExtension();

        if (!$extension instanceof ExtensionInterface) {
            throw new UnexpectedValueException('The bundle has no extension.');
        }

        $extension->load([$config], $this->container);
        $services = [
            'doctrine.dbal.default_connection' => $connection,
            'clock' => $this->clock,
            'logger' => $this->logger,
            EventDispatcherInterface::class => $this->events,
            'lock.factory' => new LockFactory(new InMemoryStore()),
        ];

        foreach ($services as $id => $service) {
            $this->container->register($id, $service::class)->setSynthetic(true)->setPublic(true);
        }

        $this->container->compile(true);

        foreach ($services as $id => $service) {
            $this->container->set($id, $service);
        }

        $log = new InMemoryActivityLog();
        $this->projector = new Projector($log, new InMemoryCheckpoints());
        $this->projections = new Projections(array_map($this->projection(...), array_values($projections)));
        $this->journal = new Journal($log, $this->clock, observers: [new LiveProjections($this->projector, $this->projections)]);
    }

    public function record(string $key, string $member, string $verb, string $at = '2026-11-07 12:00', ?string $object = null): void
    {
        $this->clock->set($at.' UTC');
        $this->journal->record(Activity::of($key, $member, $verb, new DateTimeImmutable($at.' UTC'), $object));
    }

    public function rebuild(?DateTimeImmutable $since = null): void
    {
        foreach ($this->projections->all() as $projection) {
            $this->projector->rebuild($projection, $since);
        }
    }

    /**
     * The rows of a table as texts, the columns separated by a bar.
     *
     * @return list<string>
     */
    public function rows(string $table, string $columns): array
    {
        $rows = array_map(
            static fn (array $row): string => implode('|', array_map(static fn (mixed $value): string => \is_scalar($value) ? (string) $value : '', $row)),
            $this->connection->fetchAllNumeric(\sprintf('SELECT %s FROM %s', $columns, $table)),
        );
        sort($rows);

        return $rows;
    }

    /**
     * @param class-string<Projection> $id
     */
    private function projection(string $id): Projection
    {
        $projection = $this->container->get($id);

        return $projection instanceof Projection ? $projection : throw new UnexpectedValueException(\sprintf('"%s" is not a projection.', $id));
    }
}
