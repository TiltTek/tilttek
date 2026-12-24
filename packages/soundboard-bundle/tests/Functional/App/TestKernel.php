<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Functional\App;

use FilesystemIterator;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\SoundboardBundle\Infrastructure\Twig\KitComponents;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Seats;

/**
 * An application as small as the bundle needs: FrameworkBundle with the router, the stateless CSRF tokens and the
 * translator in French, TwigBundle with TwigComponent, the recipes of the PHIL UX kit copied where `ux:install` would
 * put them, in the `ui` subdirectory of the Toolkit — stood for by its parameter —, a hub that keeps what is pushed to
 * it, and the bundle with the soundboard of the table 7, where the game master is seated until a test seats someone
 * else.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    #[Override]
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    #[Override]
    public function getCacheDir(): string
    {
        return $this->root().'/cache/'.$this->environment;
    }

    #[Override]
    public function getLogDir(): string
    {
        return $this->root().'/log';
    }

    private function root(): string
    {
        return sys_get_temp_dir().'/tilttek-soundboard-test/'.hash('xxh128', __DIR__);
    }

    /**
     * The templates of the recipes, where the kit's manifests copy them.
     */
    private function installRecipes(): string
    {
        $target = $this->root().'/templates/components/ui';

        // The kit among the development requirements of the monorepo, or of the package alone.
        $kit = is_dir(__DIR__.'/../../../../../vendor/phil/ux-kit-bundle') ? __DIR__.'/../../../../../vendor/phil/ux-kit-bundle' : __DIR__.'/../../../vendor/phil/ux-kit-bundle';

        foreach (KitComponents::RECIPES as $recipe) {
            $source = $kit.'/'.$recipe.'/templates/components';
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                \assert($file instanceof SplFileInfo);
                $copy = $target.substr($file->getPathname(), \strlen($source));

                if (!is_dir(\dirname($copy))) {
                    mkdir(\dirname($copy), recursive: true);
                }

                copy($file->getPathname(), $copy);
            }
        }

        return $this->root().'/templates';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true],
            'default_locale' => 'fr', 'translator' => ['fallbacks' => ['en']], 'router' => ['utf8' => true],
            'csrf_protection' => true,
        ]);
        $container->parameters()->set('.ux_toolkit.components.subdirectory', 'ui');
        $container->extension('twig', ['default_path' => '%kernel.project_dir%/templates', 'paths' => [$this->installRecipes()], 'strict_variables' => true]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        $container->extension('tilttek_soundboard', ['table_access' => Seats::class, 'tables' => [Boards::TABLE => Boards::table()]]);

        $services = $container->services();
        $services->set(Seats::class)->args([[Boards::TABLE => Boards::GAME_MASTER]])->public();
        $services->set(HubInterface::class, RecordingHub::class)->public();
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@TilttekSoundboardBundle/config/routes.php');
    }
}
