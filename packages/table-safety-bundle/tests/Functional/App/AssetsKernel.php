<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Functional\App;

use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

/**
 * An application with AssetMapperBundle and StimulusBundle as `composer require` leaves it: its `controllers.json` holds
 * what Symfony Flex writes there, and the bundle is under its `vendor/`, where StimulusBundle reads
 * `assets/package.json`.
 */
final class AssetsKernel extends Kernel
{
    use MicroKernelTrait;

    private const string BUNDLE = __DIR__.'/../../..';

    #[Override]
    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/tilttek-table-safety-test/'.hash('xxh128', __DIR__).'/assets-app';
    }

    #[Override]
    public function boot(): void
    {
        $project = $this->getProjectDir();
        $link = $project.'/vendor/tilttek/table-safety-bundle';

        foreach ([$project.'/assets/controllers', \dirname($link)] as $directory) {
            if (!is_dir($directory)) {
                mkdir($directory, recursive: true);
            }
        }

        if (!is_link($link)) {
            symlink(\dirname(__DIR__, 3), $link);
        }

        file_put_contents($project.'/assets/controllers.json', json_encode(['controllers' => $this->controllersFlexEnables(), 'entrypoints' => []], \JSON_THROW_ON_ERROR | \JSON_FORCE_OBJECT));

        parent::boot();
    }

    /**
     * Flex reads the controllers of the packages that carry the keyword `symfony-ux` only, and names each entry after
     * the Composer package.
     *
     * @return array<string, array<string, array{enabled: mixed, fetch: mixed}>>
     */
    private function controllersFlexEnables(): array
    {
        /** @var array{name: string, keywords: list<string>} $composer */
        $composer = json_decode((string) file_get_contents(self::BUNDLE.'/composer.json'), true, 512, \JSON_THROW_ON_ERROR);

        if (!\in_array('symfony-ux', $composer['keywords'], true)) {
            return [];
        }

        /** @var array{symfony: array{controllers: array<string, array{enabled: bool, fetch: string}>}} $package */
        $package = json_decode((string) file_get_contents(self::BUNDLE.'/assets/package.json'), true, 512, \JSON_THROW_ON_ERROR);

        return ['@'.$composer['name'] => array_map(
            static fn (array $controller): array => ['enabled' => $controller['enabled'], 'fetch' => $controller['fetch']],
            $package['symfony']['controllers'],
        )];
    }

    private function getBundlesPath(): string
    {
        return __DIR__.'/config/assets-bundles.php';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'router' => ['utf8' => true], 'csrf_protection' => true, 'form' => ['csrf_protection' => true], 'session' => ['storage_factory_id' => 'session.storage.factory.mock_file']]);
        $container->extension('asset_mapper', ['paths' => ['assets/']]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        $container->extension('tilttek_table_safety', ['store' => 'memory']);
        $container->parameters()->set('.ux_toolkit.components.subdirectory', 'ui');
    }

    private function configureRoutes(): void
    {
    }
}
