<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\PlayLogBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\PlayLogBundle\Infrastructure\DependencyInjection\PlayLogServices;

/**
 * The play log of the members of a Symfony application, on `tilttek/play-log`:
 *
 * ```yaml
 * tilttek_play_log:
 *     catalog_store: App\Game\DoctrineCatalogStore
 *     player_access: App\Play\PlayAccess
 *     player_directory: App\Play\Players
 *     layout: base.html.twig
 * ```
 *
 * The configuration names the services of the application that keep the games, say who the viewer is, name the members,
 * search the games and give the consent of a member, then the entity manager of the tables, the layout the screens
 * extend and where the recipes of the UX kit are.
 *
 * @phpstan-import-type PlayLogConfig from PlayLogServices
 */
final class TilttekPlayLogBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_play_log';

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new KitSubdirectoryPass());
    }

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('entity_manager')
                    ->info('The entity manager of Doctrine whose connection holds the tables.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->scalarNode('catalog_store')
                    ->info('The service that keeps the games, implementing Tilttek\GameCatalog\Contract\CatalogStore; null when the application defines Tilttek\GameCatalog\Catalog.')
                    ->defaultNull()
                ->end()
                ->scalarNode('player_access')
                    ->info('The service implementing PlayerAccess, which says who the viewer is and which groups they play in; when null, every screen is refused.')
                    ->defaultNull()
                ->end()
                ->scalarNode('player_directory')
                    ->info('The service implementing PlayerDirectory, which names the members and gives those a member may seat; when null, no other member is named nor seated.')
                    ->defaultNull()
                ->end()
                ->scalarNode('game_index')
                    ->info('The service implementing GameIndex, which searches the games by title; when null, a game is found by its identifier.')
                    ->defaultNull()
                ->end()
                ->scalarNode('player_consent')
                    ->info('The service implementing Tilttek\PlayLog\Contract\PlayerConsent, which says who agreed beforehand to be linked; when null, every member confirms each seat.')
                    ->defaultNull()
                ->end()
                ->scalarNode('layout')
                    ->info('The template the screens extend; they fill its block "body".')
                    ->cannotBeEmpty()
                    ->defaultValue('base.html.twig')
                ->end()
                ->scalarNode('kit_subdirectory')
                    ->info('Where the recipes of the kit are, under the components directory; the subdirectory of "ux_toolkit" when null.')
                    ->defaultNull()
                ->end()
            ->end();
    }

    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($builder->hasExtension('doctrine')) {
            $container->extension('doctrine', ['orm' => ['entity_managers' => [$this->entityManager($builder) => ['mappings' => ['TilttekPlayLog' => [
                'type' => 'attribute',
                'is_bundle' => false,
                'dir' => __DIR__.'/Domain/Model',
                'prefix' => 'Tilttek\PlayLogBundle\Domain\Model',
            ]]]]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var PlayLogConfig $config */
        PlayLogServices::register($builder, $config);
    }

    /**
     * The entity manager the tables are mapped on: the option, read before the tree above processes it.
     */
    private function entityManager(ContainerBuilder $builder): string
    {
        $name = 'default';

        foreach ($builder->getExtensionConfig('tilttek_play_log') as $config) {
            $name = \is_array($config) ? $config['entity_manager'] ?? $name : $name;
        }

        $name = $builder->getParameterBag()->resolveValue($name);

        return \is_string($name) ? $name : 'default';
    }
}
