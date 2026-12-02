<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Functional\App;

use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Tilttek\Journal\Event\EntryChanged;
use Tilttek\Journal\Event\EntryDrafted;
use Tilttek\Journal\Event\EntryPublished;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\Journal\Event\EntryWithdrawn;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

/**
 * An application as small as the bundle needs: FrameworkBundle, DoctrineBundle on SQLite, the privacy bundle, the bundle
 * on a store of secrets in memory, with links to the pages of a wiki and the published summaries kept when their
 * author is erased, and a listener of its events.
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
        return sys_get_temp_dir().'/tilttek-journal-bundle-test/'.hash('xxh128', __DIR__).'/cache/'.$this->environment;
    }

    #[Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/tilttek-journal-bundle-test/'.hash('xxh128', __DIR__).'/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true]]);
        $container->extension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:'], 'orm' => []]);
        $container->extension('tilttek_journal', [
            'knowledge_store' => 'app.knowledge_store',
            'pages_service' => 'app.pages',
            'markdown' => ['page_link' => '/wiki/%s'],
            'privacy' => ['session_summaries' => 'keep'],
        ]);

        $container->services()->set('app.knowledge_store', InMemoryKnowledgeStore::class);
        $container->services()->set('app.pages', WikiPages::class);
        $heard = $container->services()->set('app.heard', HeardEvents::class)->public();

        foreach ([EntryDrafted::class, EntryChanged::class, EntryPublished::class, EntryWithdrawn::class, EntryRemoved::class] as $event) {
            $heard->tag('kernel.event_listener', ['event' => $event, 'method' => 'heard']);
        }
    }
}
