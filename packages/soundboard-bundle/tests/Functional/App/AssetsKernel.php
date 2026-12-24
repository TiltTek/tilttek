<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Functional\App;

use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

/**
 * An application with AssetMapperBundle and StimulusBundle that enables the two controllers in its `controllers.json`,
 * as the documentation says, with the bundle under its `vendor/`, where StimulusBundle reads `assets/package.json`.
 */
final class AssetsKernel extends Kernel
{
    use MicroKernelTrait;

    #[Override]
    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/tilttek-soundboard-test/'.hash('xxh128', __DIR__).'/assets-app';
    }

    #[Override]
    public function boot(): void
    {
        $project = $this->getProjectDir();
        $link = $project.'/vendor/tilttek/soundboard-bundle';

        foreach ([$project.'/assets/controllers', \dirname($link)] as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, recursive: true);
            }
        }

        if (!is_link($link)) {
            symlink(\dirname(__DIR__, 3), $link);
        }

        file_put_contents($project.'/assets/controllers.json', json_encode(['controllers' => ['@tilttek/soundboard-bundle' => [
            'player' => ['enabled' => true, 'fetch' => 'eager'],
            'remote' => ['enabled' => true, 'fetch' => 'eager'],
        ]], 'entrypoints' => []], \JSON_THROW_ON_ERROR));

        parent::boot();
    }

    private function getBundlesPath(): string
    {
        return __DIR__.'/config/assets-bundles.php';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'router' => ['utf8' => true], 'csrf_protection' => true]);
        $container->extension('asset_mapper', ['paths' => ['assets/']]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        $container->parameters()->set('.ux_toolkit.components.subdirectory', 'ui');
    }

    private function configureRoutes(): void
    {
    }
}
