<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\CosplayContestBundle\Application\Announcements;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\NoContestAccess;
use Tilttek\CosplayContestBundle\Application\NoContestantDirectory;
use Tilttek\CosplayContestBundle\Application\PublicPoll;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Application\Stage;
use Tilttek\CosplayContestBundle\Infrastructure\DependencyInjection\CosplayContestServices;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\DbalShowStore;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\CosplayContestBundle\Infrastructure\Http\AwardsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\ContestsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\DeskController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntriesController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntryExport;
use Tilttek\CosplayContestBundle\Infrastructure\Http\JuryController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\People;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;
use Tilttek\CosplayContestBundle\Infrastructure\Http\StageController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\VoteController;
use Tilttek\CosplayContestBundle\Infrastructure\Privacy\CosplayContestPrivacy;
use Tilttek\CosplayContestBundle\TilttekCosplayContestBundle;

#[CoversClass(CosplayContestServices::class)]
#[CoversClass(TilttekCosplayContestBundle::class)]
final class TilttekCosplayContestBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);
        [$shows, $access, $directory, $registry, $jury, $poll, $events, $people, $clock, $forms, $translator, $screens] = array_map(static fn (string $id): Reference => new Reference($id), [
            ShowStore::class, ContestAccess::class, ContestantDirectory::class, Registry::class, JuryRoom::class, PublicPoll::class, Announcements::class, People::class, 'clock', 'form.factory', 'translator', Screens::class,
        ]);

        self::assertSame('tilttek_cosplay_contest', $this->extension()->getAlias());
        $connection = $container->getDefinition('tilttek_cosplay_contest.connection');
        self::assertEquals([Connection::class, [new Reference('doctrine.orm.default_entity_manager'), 'getConnection']], [$connection->getClass(), $connection->getFactory()]);
        self::assertSame([DbalShowStore::class, true], [(string) $container->getAlias(ShowStore::class), $container->getAlias(ShowStore::class)->isPublic()]);
        self::assertSame(['doctrine.event_listener' => [['event' => 'loadClassMetadata']]], $container->getDefinition(ExactIdentifiersListener::class)->getTags());

        foreach ([ContestAccess::class => NoContestAccess::class, ContestantDirectory::class => NoContestantDirectory::class] as $contract => $class) {
            self::assertSame([$class, $class], [(string) $container->getAlias($contract), $container->getDefinition($class)->getClass()]);
        }

        foreach ([
            DbalShowStore::class => [new Reference('tilttek_cosplay_contest.connection')],
            Announcements::class => [new Reference('event_dispatcher'), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            Registry::class => [$shows, $clock, $events, null],
            Stage::class => [$shows, $events],
            JuryRoom::class => [$shows, $clock],
            PublicPoll::class => [$shows, $clock, '%kernel.secret%', null],
            Ceremony::class => [$shows, $jury, $poll, $clock, $events],
            CosplayContestPrivacy::class => [$shows, $registry],
            People::class => [$directory, $translator],
            EntryExport::class => [$people],
            Screens::class => [$access, $shows, new Reference('twig'), new Reference('security.csrf.token_manager'), new Reference('router'), $translator, 'base.html.twig'],
        ] as $class => $arguments) {
            self::assertEquals($arguments, $container->getDefinition($class)->getArguments(), $class);
        }

        foreach ([Registry::class, Stage::class, JuryRoom::class, PublicPoll::class, Ceremony::class] as $service) {
            self::assertTrue($container->getDefinition($service)->isPublic(), $service);
        }

        foreach ([
            ContestsController::class => [$screens, $shows, $access, $poll, $people, $clock],
            EntriesController::class => [$screens, $registry, $people, $directory, $forms, $clock, null],
            VoteController::class => [$screens, $poll],
            JuryController::class => [$screens, $jury, $people, $forms, $clock],
            DeskController::class => [$screens, $registry, $jury, $people, new Reference(EntryExport::class), $access, $directory, $forms],
            StageController::class => [$screens, new Reference(Stage::class)],
            AwardsController::class => [$screens, new Reference(Ceremony::class), $jury, $poll],
        ] as $class => $arguments) {
            $controller = $container->getDefinition($class);
            self::assertEquals($arguments, $controller->getArguments(), $class);
            self::assertSame([['controller.service_arguments' => [[]]], true], [$controller->getTags(), $controller->isPublic()], $class);
        }

        self::assertSame(['phil_privacy.exporter', 'phil_privacy.eraser'], array_keys($container->getDefinition(CosplayContestPrivacy::class)->getTags()));
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'entity_manager' => 'events',
            'contest_access' => 'app.access',
            'contestant_directory' => 'app.members',
            'badge_reader' => 'app.badges',
            'music_library' => 'app.music',
            'vote_secret' => 'other',
            'layout' => 'app.html.twig',
        ]);

        self::assertEquals([new Reference('doctrine.orm.events_entity_manager'), 'getConnection'], $container->getDefinition('tilttek_cosplay_contest.connection')->getFactory());
        self::assertSame(['app.access', 'app.members'], [(string) $container->getAlias(ContestAccess::class), (string) $container->getAlias(ContestantDirectory::class)]);
        self::assertFalse($container->hasDefinition(NoContestAccess::class));
        self::assertEquals(['other', new Reference('app.badges')], \array_slice($container->getDefinition(PublicPoll::class)->getArguments(), 2));
        self::assertEquals([new Reference('app.music'), new Reference('app.music')], [$container->getDefinition(Registry::class)->getArgument(3), $container->getDefinition(EntriesController::class)->getArgument(6)]);
        self::assertSame('app.html.twig', $container->getDefinition(Screens::class)->getArgument(6));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no entity manager' => [['entity_manager' => ''], 'entity_manager'];
        yield 'no layout' => [['layout' => ''], 'layout'];
        yield 'no secret' => [['vote_secret' => ''], 'vote_secret'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refused')]
    public function testAnOptionOutOfItsBoundsIsRefused(array $config, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('"tilttek_cosplay_contest.'.$option.'"');

        $this->load($config);
    }

    public function testTheTablesAreMappedOnTheEntityManagerNamed(): void
    {
        $mapping = ['type' => 'attribute', 'is_bundle' => false, 'dir' => \dirname(__DIR__, 2).'/src/Domain/Model', 'prefix' => 'Tilttek\CosplayContestBundle\Domain\Model'];

        foreach ([
            [[], 'default'],
            [[['entity_manager' => 'games']], 'games'],
            [[['entity_manager' => 'games'], ['layout' => 'app.html.twig']], 'games'],
            [[['entity_manager' => 'games'], ['entity_manager' => 'tables']], 'tables'],
            [[['entity_manager' => '%manager%']], 'games'],
        ] as [$configs, $manager]) {
            $container = new ContainerBuilder();
            $container->setParameter('manager', 'games');
            $container->registerExtension($this->doctrine());

            $container->registerExtension($this->extension());

            foreach ($configs as $config) {
                $container->loadFromExtension('tilttek_cosplay_contest', $config);
            }

            $extension = $this->extension();
            self::assertInstanceOf(PrependExtensionInterface::class, $extension);
            $extension->prepend($container);
            self::assertSame([['orm' => ['entity_managers' => [$manager => ['mappings' => ['TilttekCosplayContest' => $mapping]]]]]], $container->getExtensionConfig('doctrine'));
        }

        $without = new ContainerBuilder();
        $extension = $this->extension();
        self::assertInstanceOf(PrependExtensionInterface::class, $extension);
        $extension->prepend($without);
        self::assertSame([], $without->getExtensionConfig('doctrine'));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $this->extension()->load([$config], $container);

        return $container;
    }

    private function extension(): ExtensionInterface
    {
        return new TilttekCosplayContestBundle()->getContainerExtension() ?? self::fail('The bundle has an extension.');
    }

    private function doctrine(): ExtensionInterface
    {
        return new class extends Extension {
            #[Override]
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            #[Override]
            public function getAlias(): string
            {
                return 'doctrine';
            }
        };
    }
}
