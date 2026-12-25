<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubInterface;
use Tilttek\Soundboard\Exception\InvalidSound;
use Tilttek\SoundboardBundle\Application\Contract\CuePublisher;
use Tilttek\SoundboardBundle\Application\Contract\SourceUrls;
use Tilttek\SoundboardBundle\Application\Contract\TableAccess;
use Tilttek\SoundboardBundle\Application\NoTableAccess;
use Tilttek\SoundboardBundle\Application\PathSourceUrls;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Domain\Contract\SoundboardRepository;
use Tilttek\SoundboardBundle\Infrastructure\Configuration\ConfiguredSoundboards;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\SoundboardServices;
use Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;
use Tilttek\SoundboardBundle\Infrastructure\Http\SubscriptionController;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\MercureCuePublisher;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;
use Tilttek\SoundboardBundle\Infrastructure\Twig\KitComponents;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardExtension;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardViews;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\TilttekSoundboardBundle;

#[CoversClass(TilttekSoundboardBundle::class)]
#[CoversClass(SoundboardServices::class)]
final class TilttekSoundboardBundleTest extends TestCase
{
    public function testTheServicesByDefault(): void
    {
        $container = $this->load([]);

        self::assertSame('tilttek_soundboard', $this->extension()->getAlias());
        self::assertSame(
            ['service_container', ConfiguredSoundboards::class, NoTableAccess::class, PathSourceUrls::class, SoundboardTopics::class, MercureCuePublisher::class, SoundboardRemote::class, SoundboardSubscriptions::class, SoundboardViews::class, KitComponents::class, SoundboardExtension::class, PlayerController::class, SubscriptionController::class, RemoteController::class],
            array_keys($container->getDefinitions()),
        );
        self::assertSame([[]], $container->getDefinition(ConfiguredSoundboards::class)->getArguments());
        self::assertSame(ConfiguredSoundboards::class, (string) $container->getAlias(SoundboardRepository::class));
        self::assertTrue($container->getAlias(SoundboardRepository::class)->isPublic());
        self::assertSame(NoTableAccess::class, (string) $container->getAlias(TableAccess::class));
        self::assertSame(['/sounds/'], $container->getDefinition(PathSourceUrls::class)->getArguments());
        self::assertSame(PathSourceUrls::class, (string) $container->getAlias(SourceUrls::class));
        self::assertSame(['urn:tilttek:soundboard:'], $container->getDefinition(SoundboardTopics::class)->getArguments());
        self::assertTrue($container->getDefinition(SoundboardTopics::class)->isPublic());
        $hub = new Reference(HubInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE);
        self::assertEquals([$hub, new Reference(SoundboardTopics::class), new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)], $container->getDefinition(MercureCuePublisher::class)->getArguments());
        self::assertSame(MercureCuePublisher::class, (string) $container->getAlias(CuePublisher::class));
        self::assertEquals([new Reference(SoundboardRepository::class), new Reference(TableAccess::class), new Reference(CuePublisher::class), new Reference(SourceUrls::class)], $container->getDefinition(SoundboardRemote::class)->getArguments());
        self::assertTrue($container->getDefinition(SoundboardRemote::class)->isPublic());
        self::assertEquals(
            [new Reference(SoundboardTopics::class), $hub, new Reference(Authorization::class, ContainerInterface::NULL_ON_INVALID_REFERENCE), new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE), null, new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE)],
            $container->getDefinition(SoundboardSubscriptions::class)->getArguments(),
        );
        self::assertEquals([new Reference(SoundboardSubscriptions::class), new Reference('router'), new Reference('security.csrf.token_manager')], $container->getDefinition(SoundboardViews::class)->getArguments());
        self::assertSame([null], $container->getDefinition(KitComponents::class)->getArguments());
        self::assertEquals([new Reference(SoundboardRemote::class), new Reference(SoundboardViews::class), new Reference(KitComponents::class)], $container->getDefinition(SoundboardExtension::class)->getArguments());
        self::assertSame(['twig.attribute_extension' => [[]], 'twig.runtime' => [[]]], $container->getDefinition(SoundboardExtension::class)->getTags());
        self::assertTrue($container->getDefinition(SoundboardExtension::class)->isPublic());
        self::assertEquals([new Reference(SoundboardRemote::class), new Reference('twig'), '@TilttekSoundboard/layout.html.twig'], $container->getDefinition(PlayerController::class)->getArguments());
        self::assertEquals([new Reference(SoundboardRemote::class), new Reference('twig'), new Reference('router'), new Reference('security.csrf.token_manager'), '@TilttekSoundboard/layout.html.twig'], $container->getDefinition(RemoteController::class)->getArguments());

        self::assertEquals([new Reference(SoundboardRemote::class), new Reference(SoundboardSubscriptions::class)], $container->getDefinition(SubscriptionController::class)->getArguments());
        foreach ([PlayerController::class, SubscriptionController::class, RemoteController::class] as $controller) {
            self::assertTrue($container->getDefinition($controller)->isPublic());
            self::assertSame(['controller.service_arguments' => [[]]], $container->getDefinition($controller)->getTags());
        }
    }

    public function testTheConfiguration(): void
    {
        $container = $this->load([
            'repository' => 'app.soundboards', 'table_access' => 'app.tables', 'source_base' => '/audio', 'source_urls' => 'app.sources',
            'hub' => null, 'hub_name' => 'game', 'topic_prefix' => 'https://example.com/sound/', 'layout' => 'base.html.twig', 'kit_subdirectory' => 'ui',
        ]);

        self::assertFalse($container->hasDefinition(ConfiguredSoundboards::class));
        self::assertSame('app.soundboards', (string) $container->getAlias(SoundboardRepository::class));
        self::assertTrue($container->getAlias(SoundboardRepository::class)->isPublic());
        self::assertFalse($container->hasDefinition(NoTableAccess::class));
        self::assertSame('app.tables', (string) $container->getAlias(TableAccess::class));
        self::assertFalse($container->hasDefinition(PathSourceUrls::class));
        self::assertSame('app.sources', (string) $container->getAlias(SourceUrls::class));
        self::assertNull($container->getDefinition(MercureCuePublisher::class)->getArgument(0));
        self::assertNull($container->getDefinition(SoundboardSubscriptions::class)->getArgument(1));
        self::assertSame('game', $container->getDefinition(SoundboardSubscriptions::class)->getArgument(4));
        self::assertSame(['https://example.com/sound/'], $container->getDefinition(SoundboardTopics::class)->getArguments());
        self::assertSame('base.html.twig', $container->getDefinition(PlayerController::class)->getArgument(2));
        self::assertSame('base.html.twig', $container->getDefinition(RemoteController::class)->getArgument(4));
        self::assertSame(['ui'], $container->getDefinition(KitComponents::class)->getArguments());

        self::assertSame(['/audio'], $this->load(['source_base' => '/audio'])->getDefinition(PathSourceUrls::class)->getArguments());
    }

    public function testTheTablesKeepTheirKeysAndTheirDefaults(): void
    {
        $table = Boards::table();
        $container = $this->load(['tables' => ['table:a-b' => [
            'game_master' => $table['game_master'],
            'players' => $table['players'],
            'effects' => ['dragon-roar' => ['name' => 'Roar', 'source' => 'roar.ogg', 'milliseconds' => 3_000, 'bytes' => 9_000]],
            'ambiences' => ['dark-forest' => ['name' => 'Forest', 'loop' => 'forest.ogg', 'layers' => [['source' => 'crow.ogg', 'min_gap' => 1, 'max_gap' => 2]]]],
            'playlists' => ['tavern-night' => ['name' => 'Tavern', 'tracks' => [['name' => 'Jig', 'source' => 'jig.ogg']]]],
        ]]]);

        self::assertSame([['table:a-b' => [
            'game_master' => Boards::GAME_MASTER,
            'players' => [Boards::PLAYER],
            'effects' => ['dragon-roar' => ['name' => 'Roar', 'source' => 'roar.ogg', 'milliseconds' => 3_000, 'bytes' => 9_000, 'volume' => 100, 'emoji' => null, 'hidden' => false]],
            'ambiences' => ['dark-forest' => ['name' => 'Forest', 'loop' => 'forest.ogg', 'layers' => [['source' => 'crow.ogg', 'min_gap' => 1, 'max_gap' => 2, 'volume' => 100]], 'volume' => 100]],
            'playlists' => ['tavern-night' => ['name' => 'Tavern', 'tracks' => [['name' => 'Jig', 'source' => 'jig.ogg', 'volume' => 100, 'fade_in' => 0, 'fade_out' => 0, 'hidden' => false]], 'mode' => 'sequential']],
            'everyone' => false,
            'limits' => ['milliseconds' => 5_200, 'bytes' => 524_288],
        ]]], $container->getDefinition(ConfiguredSoundboards::class)->getArguments());
        self::assertSame(['table:a-b'], array_keys($this->tables($container)));
    }

    public function testTheBoundsOfTheValues(): void
    {
        $sound = ['name' => 'Roar', 'source' => 'roar.ogg', 'milliseconds' => 1, 'bytes' => 1];
        $table = [
            'game_master' => 'gm',
            'limits' => ['milliseconds' => 1, 'bytes' => 1],
            'effects' => ['quiet' => ['volume' => 0] + $sound, 'loud' => ['volume' => 100] + $sound],
            'ambiences' => ['quiet' => ['name' => 'A', 'loop' => 'a.ogg', 'volume' => 0, 'layers' => [['source' => 'b.ogg', 'min_gap' => 1, 'max_gap' => 1, 'volume' => 0]]]],
            'playlists' => ['battle' => ['name' => 'P', 'mode' => 'on-demand', 'tracks' => [['name' => 'T', 'source' => 't.ogg', 'volume' => 0]]]],
        ];
        $tables = $this->tables($this->load(['tables' => ['table:1' => $table]]));

        self::assertSame(['milliseconds' => 1, 'bytes' => 1], $tables['table:1']['limits']);
        self::assertEquals([
            'quiet' => ['volume' => 0, 'emoji' => null, 'hidden' => false] + $sound,
            'loud' => ['volume' => 100, 'emoji' => null, 'hidden' => false] + $sound,
        ], $tables['table:1']['effects']);
        self::assertEquals(['battle' => ['name' => 'P', 'mode' => 'on-demand', 'tracks' => [['name' => 'T', 'source' => 't.ogg', 'volume' => 0, 'fade_in' => 0, 'fade_out' => 0, 'hidden' => false]]]], $tables['table:1']['playlists']);

        foreach ([
            ['limits' => ['milliseconds' => 0, 'bytes' => 1]],
            ['limits' => ['milliseconds' => 1, 'bytes' => 0]],
            ['effects' => ['quiet' => ['volume' => -1] + $sound]],
            ['effects' => ['loud' => ['volume' => 101] + $sound]],
            ['ambiences' => ['quiet' => ['volume' => -1] + $table['ambiences']['quiet']]],
            ['ambiences' => ['quiet' => ['volume' => 101] + $table['ambiences']['quiet']]],
            ['ambiences' => ['quiet' => ['layers' => [['volume' => -1] + $table['ambiences']['quiet']['layers'][0]]] + $table['ambiences']['quiet']]],
            ['ambiences' => ['quiet' => ['layers' => [['volume' => 101] + $table['ambiences']['quiet']['layers'][0]]] + $table['ambiences']['quiet']]],
            ['playlists' => ['battle' => ['tracks' => [['name' => 'T', 'source' => 't.ogg', 'volume' => -1]]] + $table['playlists']['battle']]],
            ['playlists' => ['battle' => ['tracks' => [['name' => 'T', 'source' => 't.ogg', 'volume' => 101]]] + $table['playlists']['battle']]],
        ] as $outOfBounds) {
            try {
                $this->load(['tables' => ['table:1' => $outOfBounds + $table]]);
                self::fail('A value out of its bounds was accepted: '.json_encode($outOfBounds, \JSON_THROW_ON_ERROR));
            } catch (InvalidConfigurationException) {
            }
        }
    }

    public function testASoundOutOfItsBoundsFailsTheContainer(): void
    {
        $this->expectException(InvalidSound::class);
        $this->expectExceptionMessageIs('The sound "roar" lasts 6000 milliseconds, more than the 5200 allowed.');

        $this->load(['tables' => ['table:1' => ['game_master' => 'gm', 'effects' => ['roar' => ['name' => 'Roar', 'source' => 'roar.ogg', 'milliseconds' => 6_000, 'bytes' => 9_000]]]]]);
    }

    public function testAVolumeAboveTheRecordingIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['tables' => ['table:1' => ['game_master' => 'gm', 'effects' => ['roar' => ['name' => 'Roar', 'source' => 'roar.ogg', 'milliseconds' => 1_000, 'bytes' => 9_000, 'volume' => 101]]]]]);
    }

    public function testAnUnknownModeIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['tables' => ['table:1' => ['game_master' => 'gm', 'playlists' => ['p' => ['name' => 'P', 'mode' => 'loop']]]]]);
    }

    public function testATableNamesItsGameMaster(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['tables' => ['table:1' => ['players' => ['ana']]]]);
    }

    public function testTheTokenOfTheRemoteControlIsStateless(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->named('framework'));

        $extension = $this->extension();
        self::assertInstanceOf(PrependExtensionInterface::class, $extension);
        $extension->prepend($container);

        self::assertSame([['csrf_protection' => ['stateless_token_ids' => ['tilttek_soundboard_remote']]]], $container->getExtensionConfig('framework'));

        $alone = new ContainerBuilder();
        $extension->prepend($alone);
        self::assertSame([], $alone->getExtensionConfig('framework'));
        self::assertSame([], $alone->getExtensionConfig('asset_mapper'));

        $assets = new ContainerBuilder();
        $assets->registerExtension($this->named('asset_mapper'));

        $extension->prepend($assets);
        self::assertSame([['paths' => [TilttekSoundboardBundle::CONTROLLERS_DIR => '@tilttek/soundboard-bundle']]], $assets->getExtensionConfig('asset_mapper'));
    }

    public function testTheTextsOfThePagesAreReadByRequiredPackages(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true, 512, \JSON_THROW_ON_ERROR);

        self::assertIsArray($composer);
        self::assertIsArray($composer['require']);
        self::assertArrayHasKey('symfony/translation', $composer['require']);
        self::assertArrayHasKey('symfony/yaml', $composer['require']);
    }

    public function testTheKitPassIsAdded(): void
    {
        $container = new ContainerBuilder();
        new TilttekSoundboardBundle()->build($container);

        self::assertCount(1, array_filter($container->getCompilerPassConfig()->getPasses(), static fn (object $pass): bool => $pass instanceof KitSubdirectoryPass));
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

    /**
     * @return array<string, array<string, mixed>>
     */
    private function tables(ContainerBuilder $container): array
    {
        $tables = $container->getDefinition(ConfiguredSoundboards::class)->getArgument(0);
        self::assertIsArray($tables);

        /** @var array<string, array<string, mixed>> $tables */
        return $tables;
    }

    private function extension(): ExtensionInterface
    {
        $extension = new TilttekSoundboardBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }

    private function named(string $alias): ExtensionInterface
    {
        return new class($alias) extends Extension {
            public function __construct(
                private readonly string $alias,
            ) {
            }

            /**
             * @param array<array-key, mixed> $configs
             */
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return $this->alias;
            }
        };
    }
}
