<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\RandomCharacterBundle\Infrastructure\DependencyInjection\RandomCharacterServices;
use Tilttek\RandomCharacterBundle\Infrastructure\Http\CharacterController;

/**
 * A "roll me a character" button for a Symfony application, on `tilttek/random-character`:
 *
 * ```yaml
 * tilttek_random_character:
 *     rules: ['%kernel.project_dir%/config/characters']
 *     character_taker: App\Characters\SheetTaker
 *     rate_limiter: limiter.random_character
 *     pages: { enabled: true, layout: base.html.twig }
 * ```
 *
 * The rules are read from their files and kept in the cache; the systems whose attributes they fill are a service of the
 * application, and the generators their fields draw from are those of `tilttek/generator-bundle`. The pages are off until
 * they are enabled, and nobody makes a sheet of a character before the application says who may.
 *
 * @phpstan-import-type RandomCharacterConfig from RandomCharacterServices
 */
final class TilttekRandomCharacterBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_random_character';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('rules')
                    ->info('Files and directories of YAML and JSON documents of creation rules; config/characters of the project when it exists and no path is given.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultNull()
                ->end()
                ->scalarNode('systems')
                    ->info('The service of the Tilttek\RpgSystems\Systems whose attributes the rules fill; the service of that class when null.')
                    ->defaultNull()
                ->end()
                ->scalarNode('tables_locale')
                    ->info('The language of the generators that do not name theirs, as in tilttek_generator.locale: the pages mark their texts with it.')
                    ->cannotBeEmpty()
                    ->defaultValue('en')
                ->end()
                ->scalarNode('character_taker')
                    ->info('The service implementing CharacterTaker, which makes a character sheet of a rolled character; when null, the pages offer none.')
                    ->defaultNull()
                ->end()
                ->scalarNode('rate_limiter')
                    ->info('The rate limiter factory service of the pages that roll, counted by address, such as limiter.random_character; none by default.')
                    ->defaultNull()
                ->end()
                ->arrayNode('pages')
                    ->info('The pages of the button and of the characters; their routes answer 404 until they are enabled.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->scalarNode('layout')
                            ->info('The template the pages extend; they fill its blocks "title" and "body".')
                            ->cannotBeEmpty()
                            ->defaultValue('base.html.twig')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * The button that makes a sheet needs the CSRF protection, but no session: its token is a stateless one. Without a
     * taker there is no such button, and the application keeps its CSRF protection as it set it.
     */
    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $takers = array_column($builder->getExtensionConfig($this->extensionAlias), 'character_taker');

        if (null !== array_last($takers) && $builder->hasExtension('framework')) {
            $container->extension('framework', ['csrf_protection' => ['stateless_token_ids' => [CharacterController::TOKEN]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var RandomCharacterConfig $config */
        RandomCharacterServices::register($builder, $config);
    }
}
