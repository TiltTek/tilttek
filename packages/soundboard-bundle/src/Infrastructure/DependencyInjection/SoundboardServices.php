<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Mercure\Authorization;
use Tilttek\SoundboardBundle\Application\Contract\CuePublisher;
use Tilttek\SoundboardBundle\Application\Contract\SourceUrls;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;
use Tilttek\SoundboardBundle\Application\NoTableAccess;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;
use Tilttek\SoundboardBundle\Infrastructure\Http\SubscriptionController;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\MercureCuePublisher;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;
use Tilttek\SoundboardBundle\Infrastructure\Twig\KitComponents;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardExtension;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardViews;

/**
 * The bundle's services: the soundboards of the configuration or the application's repository, the access to the
 * tables, the addresses of the sources, the topics and the publisher on the configured Mercure hub, the remote
 * control, the subscriptions, the three controllers and the Twig functions.
 *
 * @phpstan-import-type TableConfig from ConfiguredSoundboards
 */
final class SoundboardServices
{
    private function __construct()
    {
    }

    /**
     * @param array{tables: array<string, TableConfig>, repository: ?string, table_access: ?string, source_base: string, source_urls: ?string, hub: ?string, hub_name: ?string, topic_prefix: string, layout: string, kit_subdirectory: ?string} $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        if (null === $config['repository']) {
            $container->register(ConfiguredSoundboards::class, ConfiguredSoundboards::class)->setArguments([$config['tables']]);
            $container->setAlias(SoundboardRepository::class, ConfiguredSoundboards::class)->setPublic(true);
        } else {
            $container->setAlias(SoundboardRepository::class, $config['repository'])->setPublic(true);
        }

        if (null === $config['table_access']) {
            $container->register(NoTableAccess::class, NoTableAccess::class);
            $container->setAlias(TableAccess::class, NoTableAccess::class);
        } else {
            $container->setAlias(TableAccess::class, $config['table_access']);
        }

        if (null === $config['source_urls']) {
            $container->register(PathSourceUrls::class, PathSourceUrls::class)->setArguments([$config['source_base']]);
            $container->setAlias(SourceUrls::class, PathSourceUrls::class);
        } else {
            $container->setAlias(SourceUrls::class, $config['source_urls']);
        }

        $hub = null === $config['hub'] ? null : new Reference($config['hub'], ContainerInterface::NULL_ON_INVALID_REFERENCE);

        $container->register(SoundboardTopics::class, SoundboardTopics::class)->setArguments([$config['topic_prefix']])->setPublic(true);
        $container->register(MercureCuePublisher::class, MercureCuePublisher::class)
            ->setArguments([$hub, new Reference(SoundboardTopics::class), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)]);
        $container->setAlias(CuePublisher::class, MercureCuePublisher::class);

        $container->register(SoundboardRemote::class, SoundboardRemote::class)
            ->setArguments([new Reference(SoundboardRepository::class), new Reference(TableAccess::class), new Reference(CuePublisher::class), new Reference(SourceUrls::class)])
            ->setPublic(true);

        $container->register(SoundboardSubscriptions::class, SoundboardSubscriptions::class)
            ->setArguments([
                new Reference(SoundboardTopics::class),
                $hub,
                new Reference(Authorization::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
                new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                $config['hub_name'],
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);

        $container->register(SoundboardViews::class, SoundboardViews::class)
            ->setArguments([new Reference(SoundboardSubscriptions::class), new Reference('router'), new Reference('security.csrf.token_manager')]);
        $container->register(KitComponents::class, KitComponents::class)->setArguments([$config['kit_subdirectory']]);
        $container->register(SoundboardExtension::class, SoundboardExtension::class)
            ->setArguments([new Reference(SoundboardRemote::class), new Reference(SoundboardViews::class), new Reference(KitComponents::class)])
            ->addTag('twig.attribute_extension')
            ->addTag('twig.runtime')
            ->setPublic(true);

        $container->register(PlayerController::class, PlayerController::class)
            ->setArguments([new Reference(SoundboardRemote::class), new Reference('twig'), $config['layout']])
            ->addTag('controller.service_arguments')
            ->setPublic(true);
        $container->register(SubscriptionController::class, SubscriptionController::class)
            ->setArguments([new Reference(SoundboardRemote::class), new Reference(SoundboardSubscriptions::class)])
            ->addTag('controller.service_arguments')
            ->setPublic(true);
        $container->register(RemoteController::class, RemoteController::class)
            ->setArguments([new Reference(SoundboardRemote::class), new Reference('twig'), new Reference('router'), new Reference('security.csrf.token_manager'), $config['layout']])
            ->addTag('controller.service_arguments')
            ->setPublic(true);
    }
}
