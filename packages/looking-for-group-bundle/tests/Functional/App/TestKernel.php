<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Functional\App;

use Override;
use Phil\Listings\Contract\BlockList;
use Phil\Listings\Contract\MemberAges;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Members;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

/**
 * An application as small as the bundle needs: FrameworkBundle, DoctrineBundle on SQLite, the matchmaking bundle on
 * the same connection, the privacy bundle, and the bundle without a line of configuration.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public static function systems(): Systems
    {
        return new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2']), new Provenance('Our table', Licence::Owned)));
    }

    #[Override]
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    #[Override]
    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/tilttek-looking-for-group-bundle-test/'.hash('xxh128', __DIR__).'/cache/'.$this->environment;
    }

    #[Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/tilttek-looking-for-group-bundle-test/'.hash('xxh128', __DIR__).'/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true]]);
        $container->extension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:'], 'orm' => []]);
        $container->extension('phil_matchmaking', ['store' => 'doctrine', 'participation' => 'adults_only']);

        $services = $container->services();
        $services->set('clock', MockClock::class)->args(['2026-12-09 12:00:00', 'America/Toronto'])->public();
        $services->set(Members::class);
        $services->alias(MemberAges::class, Members::class);
        $services->alias(BlockList::class, Members::class);
        $services->set(Systems::class)->factory([self::class, 'systems']);
    }
}
