<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle;

use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\JournalBundle\Infrastructure\DependencyInjection\JournalServices;
use Tilttek\JournalBundle\Infrastructure\Privacy\JournalPrivacy;

/**
 * The journal of `tilttek/journal` for a Symfony application:
 *
 * ```yaml
 * tilttek_journal:
 *     knowledge_store: app.knowledge_store
 *     pages_service: app.wiki_pages
 *     session_events_service: app.session_events
 * ```
 *
 * The configuration says where the entries are kept — a Doctrine DBAL connection, or memory for tests —, which store
 * holds the secrets of the campaigns, which services link names to pages and sum up a session, where an exported link
 * to a page leads, and how a member of `phil/privacy-bundle` is erased.
 *
 * @phpstan-import-type Config from JournalServices
 */
final class TilttekJournalBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_journal';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('store')
                    ->info('Where the entries are kept: "doctrine", or "memory" for tests.')
                    ->values(['doctrine', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('The Doctrine DBAL connection of the entries.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->scalarNode('knowledge_store')
                    ->info('The service that keeps the secrets of the campaigns, implementing Tilttek\PlayerKnowledge\Contract\KnowledgeStoreInterface; null when the application defines Tilttek\PlayerKnowledge\Knowledge itself.')
                    ->defaultNull()
                ->end()
                ->scalarNode('pages_service')
                    ->info('The service that links the names of the blocks to pages, implementing Tilttek\Journal\Contract\PageDirectoryInterface; null to leave them as text.')
                    ->defaultNull()
                ->end()
                ->scalarNode('session_events_service')
                    ->info('The service that sums up what happened in a session, implementing Tilttek\Journal\Contract\SessionEventSourceInterface; null when no summary is assembled.')
                    ->defaultNull()
                ->end()
                ->arrayNode('markdown')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('page_link')
                            ->info('Where an exported link to a page leads, the identifier of the page in place of "%s".')
                            ->cannotBeEmpty()
                            ->defaultValue('%s.md')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('privacy')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('member_kind')
                            ->info('The kind of the author a data subject of phil/privacy-bundle stands for: "member" makes subject 44 the author "member:44".')
                            ->cannotBeEmpty()
                            ->defaultValue('member')
                        ->end()
                        ->enumNode('session_summaries')
                            ->info('What becomes of the published session summaries every reader sees, when their author is erased: "delete", or "keep" under a pseudonym.')
                            ->values(['delete', 'keep'])
                            ->defaultValue('delete')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var Config $config */
        JournalServices::register($builder, $config);

        // The privacy module, when `phil/privacy-bundle` is installed and the entries are in the database: a member's
        // entries are exported and leave with their account.
        if ('doctrine' === $config['store'] && interface_exists(PersonalDataEraser::class)) {
            $builder->register(JournalPrivacy::class, JournalPrivacy::class)
                ->setArguments(JournalServices::privacyArguments($config))
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }
}
