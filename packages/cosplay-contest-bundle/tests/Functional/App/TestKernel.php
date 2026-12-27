<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional\App;

use Override;
use Phil\UxKitBundle\PhilUxKitBundle;
use ReflectionClass;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\CosplayContestBundle\Domain\Event\AwardsAnnounced;
use Tilttek\CosplayContestBundle\Domain\Event\EntryPromoted;
use Tilttek\CosplayContestBundle\Domain\Event\EntryRegistered;
use Tilttek\CosplayContestBundle\Domain\Event\EntryWithdrawn;
use Tilttek\CosplayContestBundle\Domain\Event\RunningOrderPublished;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Access;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Badges;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Listener;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Members;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Music;
use Tilttek\CosplayContestBundle\TilttekCosplayContestBundle;

/**
 * An application as small as the bundle needs: FrameworkBundle with sessions, forms, CSRF and the translator, TwigBundle
 * and Twig components, DoctrineBundle on SQLite in memory, and the services an application gives the bundle. The recipes
 * of the PHIL UX kit are copied where `ux:install` would put them, in the subdirectory `ui` of the Toolkit, which its
 * parameter stands for. The environment `privacy` adds PhilPrivacyBundle.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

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
     * The recipes the bundle declares in its `composer.json`.
     *
     * @return list<string>
     */
    public static function recipes(): array
    {
        /** @var array{extra: array{phil-ux-kit: array{recipes: list<string>}}} $composer */
        $composer = json_decode((string) file_get_contents(__DIR__.'/../../../composer.json'), true, flags: \JSON_THROW_ON_ERROR);

        return $composer['extra']['phil-ux-kit']['recipes'];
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
        return sys_get_temp_dir().'/tilttek-cosplay-contest-bundle-test/'.hash('xxh128', __DIR__);
    }

    /**
     * The templates of the recipes declared, and no other, where the kit's manifests copy them.
     */
    private function installRecipes(): string
    {
        $kit = \dirname((string) new ReflectionClass(PhilUxKitBundle::class)->getFileName(), 2);
        $root = $this->root().'/templates-'.hash('xxh32', implode(' ', self::recipes()));

        foreach (self::recipes() as $recipe) {
            $source = $kit.'/'.$recipe.'/templates/components';

            foreach ([...(array) glob($source.'/*.html.twig'), ...(array) glob($source.'/*/*.html.twig')] as $file) {
                $target = $root.'/components/ui'.substr((string) $file, \strlen($source));

                if (!is_dir(\dirname($target))) {
                    mkdir(\dirname($target), recursive: true);
                }

                copy((string) $file, $target);
            }
        }

        return $root;
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        // An empty APP_SECRET, which the container knows only once it runs.
        $container->parameters()->set('env(NO_SECRET)', '');
        $container->parameters()->set('no_secret', '%env(NO_SECRET)%');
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
        $container->extension('tilttek_cosplay_contest', $this->bundle + [
            'contest_access' => Access::class,
            'contestant_directory' => Members::class,
            'badge_reader' => Badges::class,
            'music_library' => Music::class,
        ]);

        $services = $container->services();

        $services->set('clock', MockClock::class)->args(['2026-05-01 12:00:00', 'UTC'])->public();
        $listener = $services->set(Listener::class)->public();

        foreach ([AwardsAnnounced::class, EntryPromoted::class, EntryRegistered::class, EntryWithdrawn::class, RunningOrderPublished::class] as $event) {
            $listener->tag('kernel.event_listener', ['event' => $event, 'method' => 'dispatch', 'priority' => 100]);
        }

        $services->set('logger', Log::class)->public();

        foreach ([Access::class, Members::class, Badges::class, Music::class] as $service) {
            $services->set($service)->public();
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@'.new TilttekCosplayContestBundle()->getName().'/config/routes.php')->prefix('/contests');
    }
}
