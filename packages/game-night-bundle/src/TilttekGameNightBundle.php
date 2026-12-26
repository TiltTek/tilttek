<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\GameNightBundle\Infrastructure\DependencyInjection\GameNightServices;
use Tilttek\GameNightBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;

/**
 * The game nights of a club or a store in a Symfony application, on `tilttek/game-night`:
 *
 * ```yaml
 * tilttek_game_night:
 *     catalog_store: App\Game\DoctrineCatalogStore
 *     night_access: App\Night\Access
 *     member_directory: App\Night\Members
 *     venues:
 *         club: The club room
 *     layout: base.html.twig
 * ```
 *
 * The configuration names the services of the application that keep the games, say who the viewer is, name the members
 * and the venues, search the games, read those the club and the members own and keep the plays, then the entity manager of
 * the tables, the layout the screens extend and where the recipes of the UX kit are.
 *
 * @phpstan-import-type GameNightConfig from GameNightServices
 */
final class TilttekGameNightBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_game_night';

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
                ->scalarNode('night_access')
                    ->info('The service implementing NightAccess, which says who the viewer is and who plans nights; when null, every screen is refused.')
                    ->defaultNull()
                ->end()
                ->scalarNode('member_directory')
                    ->info('The service implementing MemberDirectory, which names the members and gives those who may host; when null, no member is named.')
                    ->defaultNull()
                ->end()
                ->arrayNode('venues')
                    ->info('The names of the venues, by identifier: letters, digits, "_", ".", ":" or "-", starting with a letter.')
                    ->normalizeKeys(false)
                    ->useAttributeAsKey('id')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->validate()
                        ->ifTrue(static fn (array $venues): bool => !array_all(array_keys($venues), static fn (int|string $id): bool => 1 === preg_match('/^[A-Za-z][A-Za-z0-9_.:-]{0,127}$/D', (string) $id)))
                        ->thenInvalid('The identifier of a venue is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter: %s.')
                    ->end()
                ->end()
                ->scalarNode('venue_directory')
                    ->info('The service implementing VenueDirectory, in place of "venues".')
                    ->defaultNull()
                ->end()
                ->scalarNode('game_index')
                    ->info('The service implementing GameIndex, which searches the games by title; when null, a game is found by its identifier.')
                    ->defaultNull()
                ->end()
                ->scalarNode('club_library')
                    ->info('The service implementing ClubLibrary, which gives the games the club keeps; when null, it keeps none.')
                    ->defaultNull()
                ->end()
                ->scalarNode('shelf_reader')
                    ->info('The service implementing Tilttek\GameNight\Contract\ShelfReader, which gives the games the members can bring; when null, they bring none.')
                    ->defaultNull()
                ->end()
                ->scalarNode('play_journal')
                    ->info('The service implementing Tilttek\GameNight\Contract\PlayJournal, which keeps the games played; when null, no screen logs one.')
                    ->defaultNull()
                ->end()
                ->scalarNode('layout')
                    ->info('The template the screens extend; they fill its blocks "title" and "body".')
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
            $container->extension('doctrine', ['orm' => ['entity_managers' => [$this->entityManager($builder) => ['mappings' => ['TilttekGameNight' => [
                'type' => 'attribute',
                'is_bundle' => false,
                'dir' => __DIR__.'/Domain/Model',
                'prefix' => 'Tilttek\GameNightBundle\Domain\Model',
            ]]]]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var GameNightConfig $config */
        GameNightServices::register($builder, $config);
    }

    /**
     * The entity manager the tables are mapped on: the option, read before the tree above processes it.
     */
    private function entityManager(ContainerBuilder $builder): string
    {
        $name = 'default';

        foreach ($builder->getExtensionConfig('tilttek_game_night') as $config) {
            $name = \is_array($config) ? $config['entity_manager'] ?? $name : $name;
        }

        $name = $builder->getParameterBag()->resolveValue($name);

        return \is_string($name) ? $name : 'default';
    }
}
