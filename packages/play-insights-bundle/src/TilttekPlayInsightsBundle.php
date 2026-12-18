<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle;

use DateTimeZone;
use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\PlayInsightsBundle\Infrastructure\DependencyInjection\PlayInsightsServices;

/**
 * Play analytics in aggregate on phil/reporting-bundle: quest steps started, succeeded and failed, badges unlocked by
 * day, drop-off by level and dice rolled by type, counted by day with no player or session.
 *
 * ```yaml
 * tilttek_play_insights:
 *     store: doctrine
 *     connection: default
 *     time_zone: America/Toronto
 * ```
 *
 * @phpstan-import-type PlayInsightsConfig from PlayInsightsServices
 */
final class TilttekPlayInsightsBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_play_insights';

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
                    ->info('Where the counts are kept: "doctrine", or "memory" for tests.')
                    ->values(['doctrine', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('The Doctrine DBAL connection of the counts.')
                    ->defaultValue('default')
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('time_zone')
                    ->info('The time zone the days of the counts are counted in.')
                    ->defaultValue('UTC')
                    ->validate()
                        ->ifTrue(static fn (mixed $zone): bool => !\is_string($zone) || !\in_array($zone, DateTimeZone::listIdentifiers(), true))
                        ->thenInvalid('%s is not a time zone of the IANA database.')
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var PlayInsightsConfig $config */
        PlayInsightsServices::register($builder, $config);
    }
}
