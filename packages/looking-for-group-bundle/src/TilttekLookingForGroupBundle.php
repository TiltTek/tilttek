<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle;

use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Override;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\Contract\PartnerListings;
use Phil\MatchmakingBundle\Domain\Event\IntroductionEnded;
use Phil\MatchmakingBundle\Domain\Event\ResponseDeclined;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Psr\Clock\ClockInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;
use Tilttek\LookingForGroup\Contract\TableDetailsStore;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\Contract\UnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Console\PurgeCommand;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupSchemaListener;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\EventListener\EndedApplicationListener;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Privacy\LookingForGroupPrivacy;
use Tilttek\RpgSystems\Systems;

/**
 * Looking for group as matchmaking of phil/matchmaking-bundle, whose `Matchmaking` service it uses. The application
 * gives the `Systems` service of tilttek/rpg-systems, the systems a post may name. The "doctrine" store, the default,
 * keeps the rest in three Doctrine DBAL tables added to the schema the ORM generates; with the "service" store the
 * application gives `TableDetailsStore`, `ApplicationMessages` and `RecordLedger`, the first two able to delete, and a
 * `UnitOfWork` if it has one.
 *
 * With phil/privacy-bundle installed, what a member wrote is exported and erased.
 *
 * ```yaml
 * tilttek_looking_for_group:
 *     safety_tool_policy: required
 * ```
 *
 * @phpstan-type Config array{
 *     enabled: bool,
 *     store: string,
 *     connection: string,
 *     table_prefix: string,
 *     safety_tool_policy: string,
 *     message_retention_days: int,
 * }
 */
final class TilttekLookingForGroupBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_looking_for_group';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('enabled')
                    ->info("Registers the bundle's services.")
                    ->defaultTrue()
                ->end()
                ->enumNode('store')
                    ->info('Where the details of the posts and the messages of the applications live: "doctrine", three Doctrine DBAL tables, "service", the application\'s services of TableDetailsStore, ApplicationMessages and RecordLedger, or "memory" for tests.')
                    ->values(['doctrine', 'service', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('With "doctrine", the Doctrine DBAL connection of the tables.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->scalarNode('table_prefix')
                    ->info('With "doctrine", the prefix of the three tables: <prefix>details, <prefix>application_message and <prefix>ledger.')
                    ->defaultValue(LookingForGroupTables::DEFAULT_PREFIX)
                    ->validate()->ifTrue(static fn (mixed $prefix): bool => !\is_string($prefix) || 1 !== preg_match(LookingForGroupTables::PREFIX_PATTERN, $prefix))->thenInvalid('A table prefix is a lowercase letter then up to 39 lowercase letters, digits or "_"; %s is not.')->end()
                ->end()
                ->enumNode('safety_tool_policy')
                    ->info('Whether a table names a safety tool of tilttek/table-safety: "optional", "recommended", the form suggests one, or "required", a table without one is refused.')
                    ->values(array_map(static fn (SafetyToolPolicy $policy): string => $policy->value, SafetyToolPolicy::cases()))
                    ->defaultValue(SafetyToolPolicy::Recommended->value)
                ->end()
                ->integerNode('message_retention_days')
                    ->info('How many days the message of an application is kept at most, counted from its sending; the tilttek:looking-for-group:purge command deletes the older ones.')
                    ->min(PostRecords::MIN_RETENTION_DAYS)
                    ->max(PostRecords::MAX_RETENTION_DAYS)
                    ->defaultValue(PostRecords::DEFAULT_RETENTION_DAYS)
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var Config $config */
        $builder->setParameter('tilttek_looking_for_group.enabled', $config['enabled']);

        if (!$config['enabled']) {
            return;
        }

        match ($config['store']) {
            'memory' => $this->memoryStore($container),
            'doctrine' => $this->doctrineStore($config['connection'], $config['table_prefix'], $container),
            default => null,
        };

        $services = $container->services();
        $services->set(LookingForGroup::class)
            ->args([
                new Reference(Matchmaking::class),
                new Reference(TableDetailsStore::class),
                new Reference(ApplicationMessages::class),
                new Reference(Systems::class),
                new Reference(ClockInterface::class),
                SafetyToolPolicy::from($config['safety_tool_policy']),
                new Reference(PostRecords::class),
                new Reference(UnitOfWork::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ])
            ->public();
        $services->set(PostRecords::class)
            ->args([
                new Reference(TableDetailsStore::class),
                new Reference(ApplicationMessages::class),
                new Reference(RecordLedger::class),
                new Reference(PartnerListings::class),
                new Reference(ClockInterface::class),
                $config['message_retention_days'],
            ])
            ->public();
        $services->set(EndedApplicationListener::class)
            ->args([new Reference(PostRecords::class)])
            ->tag('kernel.event_listener', ['event' => ResponseDeclined::class, 'method' => 'onDeclined'])
            ->tag('kernel.event_listener', ['event' => IntroductionEnded::class, 'method' => 'onIntroductionEnded']);
        $services->set(PurgeCommand::class)
            ->args([new Reference(PostRecords::class)])
            ->tag('console.command', ['command' => 'tilttek:looking-for-group:purge', 'description' => 'Deletes the details of deleted posts and the application messages past their retention']);

        if (interface_exists(PersonalDataEraser::class)) {
            $services->set(LookingForGroupPrivacy::class)
                ->args([new Reference(PostRecords::class), $config['table_prefix']])
                ->tag(PhilPrivacyBundle::EXPORTER_TAG)
                ->tag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private function memoryStore(ContainerConfigurator $container): void
    {
        $services = $container->services();
        $services->set(InMemoryTableDetails::class)->tag('kernel.reset', ['method' => 'reset']);
        $services->set(InMemoryApplicationMessages::class)->tag('kernel.reset', ['method' => 'reset']);
        $services->set(InMemoryLedger::class)->tag('kernel.reset', ['method' => 'reset']);
        $services->alias(TableDetailsStore::class, InMemoryTableDetails::class)->public();
        $services->alias(ApplicationMessages::class, InMemoryApplicationMessages::class)->public();
        $services->alias(RecordLedger::class, InMemoryLedger::class)->public();
    }

    private function doctrineStore(string $connectionName, string $prefix, ContainerConfigurator $container): void
    {
        $services = $container->services();
        $connection = new Reference(\sprintf('doctrine.dbal.%s_connection', $connectionName));
        $services->set(DbalTableDetails::class)->args([$connection, $prefix]);
        $services->set(DbalApplicationMessages::class)->args([$connection, $prefix]);
        $services->alias(TableDetailsStore::class, DbalTableDetails::class)->public();
        $services->alias(ApplicationMessages::class, DbalApplicationMessages::class)->public();
        $services->set(DbalRecordLedger::class)->args([$connection, $prefix]);
        $services->alias(RecordLedger::class, DbalRecordLedger::class)->public();
        $services->set(DbalUnitOfWork::class)->args([$connection]);
        $services->alias(UnitOfWork::class, DbalUnitOfWork::class);

        if (class_exists(GenerateSchemaEventArgs::class)) {
            $services->set(LookingForGroupSchemaListener::class)
                ->args([$connection, $prefix])
                ->tag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $connectionName]);
        }
    }
}
