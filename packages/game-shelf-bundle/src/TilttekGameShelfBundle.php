<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameShelfBundle\Infrastructure\DependencyInjection\GameShelfServices;

/**
 * The game shelves of the members of a Symfony application, on `tilttek/game-shelf`:
 *
 * ```yaml
 * tilttek_game_shelf:
 *     catalog_store: App\Game\DoctrineCatalogStore
 *     shelf_access: App\Shelf\Access
 *     member_directory: App\Shelf\Members
 *     layout: base.html.twig
 * ```
 *
 * The configuration names the services of the application that keep the games, say who the viewer is, name the members and
 * search the games, then the kinds of games an import takes, the entity manager of the tables and the layout the
 * screens extend.
 *
 * @phpstan-import-type GameShelfConfig from GameShelfServices
 */
final class TilttekGameShelfBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_game_shelf';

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
                    ->info('The service that keeps the games, implementing Tilttek\GameCatalog\Contract\CatalogStore; when null, the application defines Tilttek\GameCatalog\Catalog and no collection file is imported.')
                    ->defaultNull()
                ->end()
                ->scalarNode('shelf_access')
                    ->info('The service implementing ShelfAccess, which says who the viewer is and whose shelf they may open; when null, every screen is refused.')
                    ->defaultNull()
                ->end()
                ->scalarNode('member_directory')
                    ->info('The service implementing MemberDirectory, which names the members; when null, no member is named.')
                    ->defaultNull()
                ->end()
                ->scalarNode('game_index')
                    ->info('The service implementing GameIndex, which searches the games by title; when null, a game is found by its identifier.')
                    ->defaultNull()
                ->end()
                ->arrayNode('import_kinds')
                    ->info('The kinds of games an import takes; all of them by default.')
                    ->requiresAtLeastOneElement()
                    ->defaultValue(array_column(GameKind::cases(), 'value'))
                    ->enumPrototype()->values(array_column(GameKind::cases(), 'value'))->end()
                ->end()
                ->scalarNode('layout')
                    ->info('The template the screens extend; they fill its blocks "title" and "body".')
                    ->cannotBeEmpty()
                    ->defaultValue('base.html.twig')
                ->end()
            ->end();
    }

    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($builder->hasExtension('doctrine')) {
            $container->extension('doctrine', ['orm' => ['entity_managers' => [$this->entityManager($builder) => ['mappings' => ['TilttekGameShelf' => [
                'type' => 'attribute',
                'is_bundle' => false,
                'dir' => __DIR__.'/Domain/Model',
                'prefix' => 'Tilttek\GameShelfBundle\Domain\Model',
            ]]]]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var GameShelfConfig $config */
        GameShelfServices::register($builder, $config);
    }

    /**
     * The entity manager the tables are mapped on: the option, read before the tree above processes it.
     */
    private function entityManager(ContainerBuilder $builder): string
    {
        $name = 'default';

        foreach ($builder->getExtensionConfig('tilttek_game_shelf') as $config) {
            $name = \is_array($config) ? $config['entity_manager'] ?? $name : $name;
        }

        $name = $builder->getParameterBag()->resolveValue($name);

        return \is_string($name) ? $name : 'default';
    }
}
