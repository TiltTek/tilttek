<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle;

use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection\OneConnectionPass;
use Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection\ReadingQuestsServices;
use Tilttek\ReadingQuestsBundle\Infrastructure\Privacy\ReadingPrivacy;

/**
 * The reading quests of `tilttek/reading-quests` for a Symfony application, on the activity journal of
 * `tilttek/activity-bundle`:
 *
 * ```yaml
 * tilttek_reading_quests:
 *     measure: { unit: pages }
 *     shelf:
 *         books:
 *             rulebook: { pages: 320, facts: { system: dnd5e } }
 * ```
 *
 * The configuration says where the readings and goals are kept — a Doctrine DBAL connection, or memory for tests —,
 * how an amount of reading counts, from which percent a book counts as finished, the timezone of the goals' years,
 * where the books are found, and under which kind a data subject of `phil/privacy-bundle` is a reader.
 *
 * @phpstan-import-type Config from ReadingQuestsServices
 */
final class TilttekReadingQuestsBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_reading_quests';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('store')
                    ->info('Where the readings and the goals are kept: "doctrine", or "memory" for tests.')
                    ->values(['doctrine', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('The Doctrine DBAL connection of the readings, the goals and the books.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->arrayNode('measure')
                    ->info('How an amount of reading counts.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('unit')
                            ->info('"pages", the printed pages of each book, or "minutes", the length of the text at the reading speed.')
                            ->values(['pages', 'minutes'])
                            ->defaultValue('pages')
                        ->end()
                        ->integerNode('characters_per_minute')
                            ->info('The reading speed of a measure in minutes.')
                            ->min(1)
                            ->max(ReadingMeasure::MAX_CHARACTERS_PER_MINUTE)
                            ->defaultValue(1000)
                        ->end()
                    ->end()
                ->end()
                ->integerNode('completion_percent')
                    ->info('The furthest percent from which a book counts as finished; below 100 for books whose last pages readers seldom reach, such as an index.')
                    ->min(1)
                    ->max(100)
                    ->defaultValue(100)
                ->end()
                ->scalarNode('timezone')
                    ->info('The timezone the calendar year of a goal runs in.')
                    ->cannotBeEmpty()
                    ->defaultValue('UTC')
                ->end()
                ->arrayNode('shelf')
                    ->info('Where the books are found.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('source')
                            ->info('"config", the books below; "doctrine", the table of the books; "service", the application\'s shelf.')
                            ->values(['config', 'doctrine', 'service'])
                            ->defaultValue('config')
                        ->end()
                        ->scalarNode('service')
                            ->info('The application\'s shelf, implementing Tilttek\ReadingQuests\BookShelfInterface, when the source is "service".')
                            ->defaultNull()
                        ->end()
                        ->arrayNode('books')
                            ->info('The books by the identifier of their document, each with its printed pages and its facts, when the source is "config".')
                            ->useAttributeAsKey('id')
                            ->normalizeKeys(false)
                            ->arrayPrototype()
                                ->children()
                                    ->integerNode('pages')->defaultNull()->end()
                                    ->arrayNode('facts')
                                        ->normalizeKeys(false)
                                        ->variablePrototype()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('privacy')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('member_kind')
                            ->info('The kind of the reader a data subject of phil/privacy-bundle stands for: "member" makes subject 44 the reader "member:44".')
                            ->cannotBeEmpty()
                            ->defaultValue('member')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new OneConnectionPass());
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var Config $config */
        ReadingQuestsServices::register($builder, $config);

        // The privacy module, when `phil/privacy-bundle` is installed and the readings are in the database: a reader's
        // readings and goals are exported and leave with their account.
        if ('doctrine' === $config['store'] && interface_exists(PersonalDataEraser::class)) {
            $builder->register(ReadingPrivacy::class, ReadingPrivacy::class)
                ->setArguments(ReadingQuestsServices::privacyArguments($config))
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }
}
