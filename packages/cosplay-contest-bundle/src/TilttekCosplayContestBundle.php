<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\CosplayContestBundle\Infrastructure\DependencyInjection\CosplayContestServices;
use Tilttek\CosplayContestBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;

/**
 * Costume contests in a Symfony application, on `tilttek/cosplay-contest`:
 *
 * ```yaml
 * tilttek_cosplay_contest:
 *     contest_access: App\Contest\Access
 *     contestant_directory: App\Contest\Members
 *     badge_reader: App\Contest\Badges
 *     layout: base.html.twig
 * ```
 *
 * The configuration names the services of the application that say who the viewer is and what they run, name the members,
 * read the badges of the public vote and keep the music, then the entity manager of the tables, the layout the pages extend
 * and where the recipes of the UX kit are.
 *
 * @phpstan-import-type CosplayContestConfig from CosplayContestServices
 */
final class TilttekCosplayContestBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_cosplay_contest';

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
                ->scalarNode('contest_access')
                    ->info('The service implementing ContestAccess, which says who the viewer is and which contests they run; when null, everybody is a visitor.')
                    ->defaultNull()
                ->end()
                ->scalarNode('contestant_directory')
                    ->info('The service implementing ContestantDirectory, which names the members and gives those a member may enter with and those who may judge; when null, nobody is named.')
                    ->defaultNull()
                ->end()
                ->scalarNode('badge_reader')
                    ->info('The service implementing BadgeReader, which reads the badges of the public vote; when null, there is no public vote.')
                    ->defaultNull()
                ->end()
                ->scalarNode('music_library')
                    ->info('The service implementing MusicLibrary, which keeps the music handed in; when null, the form asks for none.')
                    ->defaultNull()
                ->end()
                ->scalarNode('vote_secret')
                    ->info('The secret the badges are hashed with before a vote is kept. Changed during a vote, it lets the badges vote again.')
                    ->cannotBeEmpty()
                    ->defaultValue('%kernel.secret%')
                ->end()
                ->scalarNode('layout')
                    ->info('The template the pages extend; they fill its block "body".')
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
            $container->extension('doctrine', ['orm' => ['entity_managers' => [self::entityManager($builder) => ['mappings' => ['TilttekCosplayContest' => [
                'type' => 'attribute',
                'is_bundle' => false,
                'dir' => __DIR__.'/Domain/Model',
                'prefix' => 'Tilttek\CosplayContestBundle\Domain\Model',
            ]]]]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var CosplayContestConfig $config */
        CosplayContestServices::register($builder, $config);
    }

    /**
     * The entity manager the tables are mapped on: the option, read before the tree above processes it.
     */
    private static function entityManager(ContainerBuilder $builder): string
    {
        $name = 'default';

        foreach ($builder->getExtensionConfig('tilttek_cosplay_contest') as $config) {
            $name = \is_array($config) ? $config['entity_manager'] ?? $name : $name;
        }

        $name = $builder->getParameterBag()->resolveValue($name);

        return \is_string($name) ? $name : 'default';
    }
}
