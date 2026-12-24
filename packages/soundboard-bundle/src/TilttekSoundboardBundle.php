<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle;

use Override;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Mercure\HubInterface;
use Tilttek\Soundboard\EffectLimits;
use Tilttek\Soundboard\PlaybackMode;
use Tilttek\Soundboard\Volume;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\SoundboardServices;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;

/**
 * The soundboard of each table, in a Symfony application:
 *
 * ```yaml
 * tilttek_soundboard:
 *     table_access: App\Table\TableMembers
 *     tables:
 *         'table:7':
 *             game_master: 'member:1'
 *             everyone: true
 *             effects:
 *                 roar: { name: Dragon roars, source: roar.ogg, milliseconds: 3100, bytes: 210000, emoji: 🐉 }
 *             ambiences:
 *                 forest: { name: Forest, loop: forest.ogg, layers: [{ source: crow.ogg, min_gap: 20, max_gap: 90 }] }
 * ```
 *
 * The configuration names the service that seats the current viewer at a table, holds the soundboards — or names the
 * application's repository of them —, says where the sources are served from, the Mercure hub each cue is pushed to,
 * the layout the pages are drawn in and where the recipes of the UX kit are installed. The CSRF token of the remote
 * control is stateless.
 */
final class TilttekSoundboardBundle extends AbstractBundle
{
    /** The directory of the Stimulus controllers, for AssetMapper. */
    public const string CONTROLLERS_DIR = __DIR__.'/../assets/src';

    #[Override]
    protected string $extensionAlias = 'tilttek_soundboard';

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new KitSubdirectoryPass());
    }

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $tables = $definition->rootNode()
            ->children()
                ->arrayNode('tables')
                    ->info('The soundboard of each table, by its reference; ignored when "repository" is set.')
                    ->useAttributeAsKey('table')
                    ->normalizeKeys(false)
                    ->arrayPrototype()
                        ->children();
        $tables
            ->scalarNode('game_master')->info('The identifier the TableAccess gives the game master.')->isRequired()->cannotBeEmpty()->end()
            ->arrayNode('players')->info('The players who may play the short sounds, besides the game master.')->scalarPrototype()->end()->end()
            ->booleanNode('everyone')->info('Whether every player at the table may play the short sounds.')->defaultFalse()->end()
            ->arrayNode('limits')
                ->addDefaultsIfNotSet()
                ->children()
                    ->integerNode('milliseconds')->min(1)->defaultValue(EffectLimits::DEFAULT_MILLISECONDS)->end()
                    ->integerNode('bytes')->min(1)->defaultValue(EffectLimits::DEFAULT_BYTES)->end()
                ->end()
            ->end();
        $this->effects($tables->arrayNode('effects')->info('The short sounds, by key.')->useAttributeAsKey('key')->normalizeKeys(false)->arrayPrototype()->children());
        $this->ambiences($tables->arrayNode('ambiences')->info('The ambiences, by key.')->useAttributeAsKey('key')->normalizeKeys(false)->arrayPrototype()->children());
        $this->playlists($tables->arrayNode('playlists')->info('The playlists, by key.')->useAttributeAsKey('key')->normalizeKeys(false)->arrayPrototype()->children());

        $definition->rootNode()
            ->children()
                ->scalarNode('repository')
                    ->info('The service, a SoundboardRepository, that holds the soundboards; those of "tables" when null.')
                    ->defaultNull()
                ->end()
                ->scalarNode('table_access')
                    ->info('The service, a TableAccess, that seats the current viewer at a table; nobody listens without it.')
                    ->defaultNull()
                ->end()
                ->scalarNode('source_base')
                    ->info('The path the sources that are neither an https:// address nor a path from the root are served under.')
                    ->cannotBeEmpty()
                    ->defaultValue(PathSourceUrls::BASE)
                ->end()
                ->scalarNode('source_urls')
                    ->info('The service, a SourceUrls, that gives the address of each source, in place of "source_base".')
                    ->defaultNull()
                ->end()
                ->scalarNode('hub')
                    ->info('The service of the Mercure hub each cue is pushed to; null, or a service that does not exist, pushes nothing.')
                    ->defaultValue(HubInterface::class)
                ->end()
                ->scalarNode('hub_name')
                    ->info('The name of the hub the authorization cookie is for, when the application has several.')
                    ->defaultNull()
                ->end()
                ->scalarNode('topic_prefix')
                    ->info("What comes before a table's reference in the topic of its soundboard.")
                    ->cannotBeEmpty()
                    ->defaultValue(SoundboardTopics::PREFIX)
                ->end()
                ->scalarNode('layout')
                    ->info('The template the pages of the player and of the remote control extend: it has a "title" and a "body" block.')
                    ->cannotBeEmpty()
                    ->defaultValue('@TilttekSoundboard/layout.html.twig')
                ->end()
                ->scalarNode('kit_subdirectory')
                    ->info('Where the recipes of the UX kit are, under the components directory; the subdirectory of "ux_toolkit" when null.')
                    ->defaultNull()
                ->end()
            ->end();
    }

    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($builder->hasExtension('framework')) {
            $container->extension('framework', ['csrf_protection' => ['stateless_token_ids' => [RemoteController::TOKEN]]]);
        }

        if ($builder->hasExtension('asset_mapper')) {
            $container->extension('asset_mapper', ['paths' => [self::CONTROLLERS_DIR => '@tilttek/soundboard-bundle']]);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var array{tables: array<string, array{game_master: string, players: list<string>, everyone: bool, limits: array{milliseconds: int, bytes: int}, effects: array<string, array{name: string, source: string, milliseconds: int, bytes: int, volume: int, emoji: ?string, hidden: bool}>, ambiences: array<string, array{name: string, loop: string, volume: int, layers: list<array{source: string, min_gap: int, max_gap: int, volume: int}>}>, playlists: array<string, array{name: string, mode: string, tracks: list<array{name: string, source: string, volume: int, fade_in: int, fade_out: int, hidden: bool}>}>}>, repository: ?string, table_access: ?string, source_base: string, source_urls: ?string, hub: ?string, hub_name: ?string, topic_prefix: string, layout: string, kit_subdirectory: ?string} $config */
        // Built once here, so that a sound out of its bounds fails the compilation of the container, not a page.
        new ConfiguredSoundboards($config['tables']);
        SoundboardServices::register($builder, $config);
    }

    /**
     * @param NodeBuilder<ArrayNodeDefinition> $effect
     */
    private function effects(NodeBuilder $effect): void
    {
        $effect
            ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
            ->scalarNode('source')->info('The reference to the audio file, given to the SourceUrls.')->isRequired()->cannotBeEmpty()->end()
            ->integerNode('milliseconds')->info('How long the sound lasts, as the application measured it.')->isRequired()->end()
            ->integerNode('bytes')->info('How heavy the file is, as the application measured it.')->isRequired()->end()
            ->integerNode('volume')->min(0)->max(Volume::FULL)->defaultValue(Volume::FULL)->end()
            ->scalarNode('emoji')->defaultNull()->end()
            ->booleanNode('hidden')->info('Whether the players hear it without seeing its name.')->defaultFalse()->end();
    }

    /**
     * @param NodeBuilder<ArrayNodeDefinition> $ambience
     */
    private function ambiences(NodeBuilder $ambience): void
    {
        $ambience
            ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
            ->scalarNode('loop')->info('The reference to the audio file of the loop.')->isRequired()->cannotBeEmpty()->end()
            ->integerNode('volume')->info('The volume of the loop.')->min(0)->max(Volume::FULL)->defaultValue(Volume::FULL)->end()
            ->arrayNode('layers')
                ->arrayPrototype()
                    ->children()
                        ->scalarNode('source')->isRequired()->cannotBeEmpty()->end()
                        ->integerNode('min_gap')->info('The shortest wait between two plays, in seconds.')->isRequired()->end()
                        ->integerNode('max_gap')->info('The longest wait between two plays, in seconds.')->isRequired()->end()
                        ->integerNode('volume')->min(0)->max(Volume::FULL)->defaultValue(Volume::FULL)->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param NodeBuilder<ArrayNodeDefinition> $playlist
     */
    private function playlists(NodeBuilder $playlist): void
    {
        $playlist
            ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
            ->enumNode('mode')->values(array_map(static fn (PlaybackMode $mode): string => $mode->value, PlaybackMode::cases()))->defaultValue(PlaybackMode::Sequential->value)->end()
            ->arrayNode('tracks')
                ->arrayPrototype()
                    ->children()
                        ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('source')->isRequired()->cannotBeEmpty()->end()
                        ->integerNode('volume')->min(0)->max(Volume::FULL)->defaultValue(Volume::FULL)->end()
                        ->integerNode('fade_in')->info('In milliseconds.')->defaultValue(0)->end()
                        ->integerNode('fade_out')->info('In milliseconds.')->defaultValue(0)->end()
                        ->booleanNode('hidden')->info('Whether the players hear it without seeing its name.')->defaultFalse()->end()
                    ->end()
                ->end()
            ->end();
    }
}
