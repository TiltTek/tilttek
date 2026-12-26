<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional\App;

use Doctrine\DBAL\Logging\Middleware;
use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;
use Tilttek\GameNight\Event\NightCancelled;
use Tilttek\GameNight\Event\NightFull;
use Tilttek\GameNight\Event\SeatOffered;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Access;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Club;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Listener;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Members;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Shelves;
use Tilttek\GameNightBundle\TilttekGameNightBundle;

/**
 * An application as small as the bundle needs: FrameworkBundle with sessions, forms, CSRF and the translator, TwigBundle
 * and Twig components, DoctrineBundle on SQLite in memory, and the services an application gives the bundle. The recipes
 * of the PHIL UX kit are copied where `ux:install` would put them, in the subdirectory `ui` of the Toolkit, which its
 * parameter stands for. The environment `privacy` adds PhilPrivacyBundle.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    private const array RECIPES = [
        'alert/templates/components/Alert',
        'badge/templates/components/Badge',
        'button/templates/components/Button',
    ];

    /**
     * @param array<string, mixed> $bundle    the configuration of the bundle, over that of the tests
     * @param array<string, mixed> $framework that of FrameworkBundle, over that of the tests
     */
    public function __construct(
        string $environment = 'test',
        bool $debug = true,
        private readonly array $bundle = [],
        private readonly array $framework = [],
        private readonly string $manager = 'default',
    ) {
        parent::__construct($environment, $debug);
    }

    /**
     * The PHIL UX kit in a PHIL monorepo beside the Tilttek one, or among the development requirements; null when none
     * has it.
     */
    public static function kit(): ?string
    {
        foreach (['phil', 'phil-prerelease'] as $monorepo) {
            if (is_file($kit = __DIR__.'/../../../../../../../Phil/'.$monorepo.'/packages/ux-kit-bundle/manifest.json')) {
                return \dirname($kit);
            }
        }

        foreach ([__DIR__.'/../../../../../vendor/phil/ux-kit-bundle', __DIR__.'/../../../vendor/phil/ux-kit-bundle'] as $kit) {
            if (is_file($kit.'/manifest.json')) {
                return $kit;
            }
        }

        return null;
    }

    #[Override]
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    #[Override]
    public function getCacheDir(): string
    {
        return $this->root().'/cache/'.$this->environment.hash('xxh32', serialize([$this->bundle, $this->framework, $this->manager]));
    }

    #[Override]
    public function getLogDir(): string
    {
        return $this->root().'/log';
    }

    private function root(): string
    {
        return sys_get_temp_dir().'/tilttek-game-night-bundle-test/'.hash('xxh128', __DIR__);
    }

    /**
     * The templates of the recipes, where the kit's manifests copy them.
     */
    private function installRecipes(): string
    {
        $root = $this->root().'/templates';
        $target = $root.'/components/ui';

        if (!is_dir($target)) {
            mkdir($target, recursive: true);
        }

        $kit = self::kit();

        foreach (null === $kit ? [] : self::RECIPES as $recipe) {
            copy($kit.'/'.$recipe.'.html.twig', $target.'/'.basename($recipe).'.html.twig');
        }

        return $root;
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->services()->set(QueryCounter::class)->public();
        $container->services()->set(Middleware::class)->args([new Reference(QueryCounter::class)])->tag('doctrine.middleware');
        $container->parameters()->set('.ux_toolkit.components.subdirectory', 'ui');
        $container->extension('framework', $this->framework + [
            'secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true],
            'default_locale' => 'en', 'translator' => ['fallbacks' => ['en']], 'router' => ['utf8' => true],
            'set_locale_from_accept_language' => true, 'enabled_locales' => ['en', 'fr'],
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'csrf_protection' => true, 'form' => true, 'validation' => true,
        ]);
        $orm = 'default' === $this->manager ? [] : ['default_entity_manager' => 'default', 'entity_managers' => ['default' => ['connection' => 'default'], $this->manager => ['connection' => $this->manager]]];
        $connections = 'default' === $this->manager ? [] : [$this->manager => ['url' => 'sqlite:///:memory:']];
        $container->extension('doctrine', ['dbal' => ['connections' => ['default' => ['url' => 'sqlite:///:memory:']] + $connections], 'orm' => $orm]);
        $container->extension('twig', ['default_path' => '%kernel.project_dir%/templates', 'paths' => [$this->installRecipes()], 'strict_variables' => true]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        $container->extension('tilttek_game_night', $this->bundle + [
            'catalog_store' => InMemoryCatalogStore::class,
            'night_access' => Access::class,
            'member_directory' => Members::class,
            'venues' => ['club' => 'The club <b>', 'cafe' => 'The café'],
            'club_library' => Club::class,
            'shelf_reader' => Shelves::class,
            'play_journal' => Club::class,
        ]);

        $services = $container->services();
        $listener = $services->set(Listener::class)->public();

        foreach ([NightCancelled::class, NightFull::class, SeatOffered::class, KernelEvents::EXCEPTION] as $event) {
            $listener->tag('kernel.event_listener', ['event' => $event, 'method' => 'dispatch', 'priority' => 100]);
        }

        $services->set('logger', Log::class)->public();

        foreach ([InMemoryCatalogStore::class, Access::class, Members::class, Club::class, Shelves::class] as $service) {
            $services->set($service)->public();
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@'.new TilttekGameNightBundle()->getName().'/config/routes.php')->prefix('/nights');
    }
}
