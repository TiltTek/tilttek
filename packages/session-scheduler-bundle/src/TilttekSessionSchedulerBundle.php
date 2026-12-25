<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle;

use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tilttek\SessionSchedulerBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\SessionSchedulerBundle\Infrastructure\DependencyInjection\SessionSchedulerServices;

/**
 * The sessions of the campaigns of a Symfony application, on `tilttek/session-scheduler`:
 *
 * ```yaml
 * tilttek_session_scheduler:
 *     session_access: App\Session\Access
 *     campaign_directory: App\Session\Campaigns
 *     member_directory: App\Session\Members
 *     reminder_sender: App\Session\MailedReminders
 *     layout: base.html.twig
 * ```
 *
 * The configuration names the services of the application that say who the viewer is, give the campaigns, name the
 * members, send the reminders and put dates to the members, then the cap of sessions to come, the entity manager of the
 * tables, the layout the screens extend and where the recipes of the UX kit are.
 *
 * @phpstan-import-type SessionSchedulerConfig from SessionSchedulerServices
 */
final class TilttekSessionSchedulerBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_session_scheduler';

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
                ->scalarNode('session_access')
                    ->info('The service implementing SessionAccess, which says who the viewer is; when null, every screen but the calendar feed is refused.')
                    ->defaultNull()
                ->end()
                ->scalarNode('campaign_directory')
                    ->info('The service implementing CampaignDirectory, which gives the campaigns, who schedules them and their members; when null, no screen creates a series.')
                    ->defaultNull()
                ->end()
                ->scalarNode('member_directory')
                    ->info('The service implementing MemberDirectory, which names the members; when null, no member is named.')
                    ->defaultNull()
                ->end()
                ->scalarNode('date_proposer')
                    ->info('The service implementing Tilttek\SessionScheduler\Contract\DateProposer, which puts dates to the members; when null, no screen proposes any.')
                    ->defaultNull()
                ->end()
                ->scalarNode('reminder_sender')
                    ->info('The service implementing ReminderSender, which tells a member that a session comes; when null, no reminder goes.')
                    ->defaultNull()
                ->end()
                ->scalarNode('reminder_frequency')
                    ->info('How often Symfony Scheduler hands over the reminders due, such as "5 minutes"; null for a cron to run the command.')
                    ->defaultValue('5 minutes')
                ->end()
                ->integerNode('max_coming')
                    ->info('The most sessions to come a member may say they are coming to, 1 to 100; null for no cap.')
                    ->min(1)
                    ->max(100)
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
            $container->extension('doctrine', ['orm' => ['entity_managers' => [$this->entityManager($builder) => ['mappings' => ['TilttekSessionScheduler' => [
                'type' => 'attribute',
                'is_bundle' => false,
                'dir' => __DIR__.'/Domain/Model',
                'prefix' => 'Tilttek\SessionSchedulerBundle\Domain\Model',
            ]]]]]]);
        }
    }

    /**
     * @param array<array-key, mixed> $config the configuration, processed by the tree above
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var SessionSchedulerConfig $config */
        SessionSchedulerServices::register($builder, $config);
    }

    /**
     * The entity manager the tables are mapped on: the option, read before the tree above processes it.
     */
    private function entityManager(ContainerBuilder $builder): string
    {
        $name = 'default';

        foreach ($builder->getExtensionConfig('tilttek_session_scheduler') as $config) {
            $name = \is_array($config) ? $config['entity_manager'] ?? $name : $name;
        }

        $name = $builder->getParameterBag()->resolveValue($name);

        return \is_string($name) ? $name : 'default';
    }
}
