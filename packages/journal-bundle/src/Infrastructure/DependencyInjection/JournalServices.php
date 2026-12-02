<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Infrastructure\DependencyInjection;

use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Export\MarkdownExport;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Store\InMemoryJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalSchemaListener;
use Tilttek\JournalBundle\Infrastructure\Event\DispatchingObserver;
use Tilttek\PlayerKnowledge\Knowledge;

/**
 * The bundle's services: the store on Doctrine DBAL or in memory, the observer that hands the events to the
 * application's dispatcher, `Knowledge` on the application's store of secrets when the configuration names one,
 * `Journal` with the application's directory of pages and source of session events, and `MarkdownExport`; the schema
 * listener when the ORM is installed. The configuration is checked when the container is compiled.
 *
 * @phpstan-type Config array{store: string, connection: string, knowledge_store: ?string, pages_service: ?string, session_events_service: ?string, markdown: array{page_link: string}, privacy: array{member_kind: string, session_summaries: string}}
 */
final class JournalServices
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

        if ('doctrine' === $config['store']) {
            $container->register(DbalJournalStore::class, DbalJournalStore::class)->setArguments([$connection]);
            $container->setAlias(JournalStoreInterface::class, DbalJournalStore::class)->setPublic(true);

            if (class_exists(GenerateSchemaEventArgs::class)) {
                $container->register(JournalSchemaListener::class, JournalSchemaListener::class)
                    ->setArguments([$connection])
                    ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $config['connection']]);
            }
        } else {
            $container->register(InMemoryJournalStore::class, InMemoryJournalStore::class);
            $container->setAlias(JournalStoreInterface::class, InMemoryJournalStore::class)->setPublic(true);
        }

        $container->register(DispatchingObserver::class, DispatchingObserver::class)
            ->setArguments([new Reference(EventDispatcherInterface::class, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)]);
        $container->setAlias(JournalObserverInterface::class, DispatchingObserver::class)->setPublic(true);

        if (null !== $config['knowledge_store']) {
            $container->register(Knowledge::class, Knowledge::class)
                ->setArguments([new Reference($config['knowledge_store'])])
                ->setPublic(true);
        }

        $container->register(Journal::class, Journal::class)
            ->setArguments([
                new Reference(JournalStoreInterface::class),
                new Reference(Knowledge::class),
                self::optional($config['pages_service']),
                self::optional($config['session_events_service']),
                new Reference(JournalObserverInterface::class),
            ])
            ->setPublic(true);

        $container->register(MarkdownExport::class, MarkdownExport::class)
            ->setArguments([$config['markdown']['page_link']])
            ->setPublic(true);
    }

    /**
     * The arguments of the privacy module the bundle class registers when `phil/privacy-bundle` is installed and the
     * entries are kept in the database: the store, the kind of a member's reference, whether the published session
     * summaries stay under a pseudonym, and the observer told of each entry erased.
     *
     * @param Config $config
     *
     * @return list<bool|Reference|string>
     */
    public static function privacyArguments(array $config): array
    {
        return [
            new Reference(DbalJournalStore::class),
            $config['privacy']['member_kind'],
            'keep' === $config['privacy']['session_summaries'],
            new Reference(JournalObserverInterface::class),
        ];
    }

    private static function optional(?string $service): ?Reference
    {
        return null === $service ? null : new Reference($service);
    }

    /**
     * Refuses at compile time what would fail at the first export.
     *
     * @param Config $config
     */
    private static function check(array $config): void
    {
        try {
            new MarkdownExport($config['markdown']['page_link']);
        } catch (InvalidJournal $invalidJournal) {
            throw new InvalidConfigurationException(\sprintf('"markdown.page_link": %s', $invalidJournal->getMessage()), 0, $invalidJournal);
        }

        if (1 !== preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $config['privacy']['member_kind'])) {
            throw new InvalidConfigurationException('"privacy.member_kind" is 1 to 64 lowercase letters, digits, "_" or "-", starting with a letter.');
        }
    }
}
