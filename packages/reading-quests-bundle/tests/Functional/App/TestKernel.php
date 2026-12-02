<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Functional\App;

use Override;
use Phil\ReadingProgress\ReadingCompleted;
use Phil\ReadingProgress\ReadingStarted;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

/**
 * An application as small as the bundle needs: FrameworkBundle, DoctrineBundle on SQLite, the privacy bundle, the
 * activity journal in the database, the bundle with two books in its configuration, and a listener of the reading
 * events.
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
        return sys_get_temp_dir().'/tilttek-reading-quests-bundle-test/'.hash('xxh128', __DIR__).'/cache/'.$this->environment;
    }

    #[Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/tilttek-reading-quests-bundle-test/'.hash('xxh128', __DIR__).'/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true]]);
        $container->extension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:'], 'orm' => []]);
        $container->extension('tilttek_activity', ['verbs' => ['book.*']]);
        $container->extension('tilttek_reading_quests', [
            'shelf' => ['books' => [
                'core-rules' => ['pages' => 200, 'facts' => ['system' => 'dnd5e']],
                'zine' => ['pages' => 20],
            ]],
        ]);

        $heard = $container->services()->set('app.heard', HeardEvents::class)->public();

        foreach ([ReadingStarted::class, ReadingCompleted::class] as $event) {
            $heard->tag('kernel.event_listener', ['event' => $event, 'method' => 'heard']);
        }
    }
}
