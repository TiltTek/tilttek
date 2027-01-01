<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Functional\App;

use Override;
use Phil\DevTools\Testing\Query\QueryCountingMiddleware;
use Phil\OpenBadgesBundle\PhilOpenBadgesBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Store\InMemoryClaimStore;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeRevoked;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * An application as small as the bundle needs: FrameworkBundle, DoctrineBundle on SQLite, TwigBundle, the privacy
 * bundle, the journal of activity, phil/open-badges-bundle with an issuer whose key is an Ed25519 seed, and the bundle
 * with its badges and their Open Badges credentials; in the environment `scan`, a badge handed out by its code too.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * Thirty-two bytes of 1, in base 64.
     */
    public const string SEED = 'AQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQE=';

    /**
     * The environment with the scan codes, sessions, CSRF protection and the routes.
     */
    public const string SCAN = 'scan';

    public const string SCAN_KEY = '0123456789abcdef0123456789abcdef';

    #[Override]
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    #[Override]
    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/tilttek-badges-bundle-test/'.hash('xxh128', __DIR__).'/cache/'.$this->environment;
    }

    #[Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/tilttek-badges-bundle-test/'.hash('xxh128', __DIR__).'/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        QueryCountingMiddleware::register($container);
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'http_method_override' => false, 'php_errors' => ['log' => true]]);
        $container->extension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:'], 'orm' => []]);
        $container->extension('twig', ['strict_variables' => true]);
        $container->extension('tilttek_activity', ['verbs' => ['news.*', 'site.visited']]);
        $container->extension('tilttek_badges', [
            'badges' => [
                'commenter' => ['name' => 'Commenter', 'revocable' => true, 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 2]]],
                'regular' => ['name' => 'Regular', 'criterion' => ['streak' => ['verbs' => ['site.visited'], 'days' => 2]]],
                'organiser' => ['name' => 'Organiser', 'image' => 'https://example.org/organiser.png', 'criterion' => ['manual' => true]],
                'games' => ['name' => 'Games', 'repeatable' => true, 'criterion' => ['manual' => true]],
            ],
            ...(class_exists(PhilOpenBadgesBundle::class) ? ['open_badges' => ['achievement_url' => 'https://example.org/badges/{code}']] : []),
        ]);

        if (class_exists(PhilOpenBadgesBundle::class)) {
            $container->extension('phil_open_badges', [
                'issuer' => ['id' => 'https://example.org/issuer', 'name' => 'Example'],
                'key' => ['secret' => '%env(base64:OPEN_BADGES_SEED)%'],
                'verification' => false,
            ]);
        }

        $container->parameters()->set('env(OPEN_BADGES_SEED)', self::SEED);
        $container->services()->set(ClaimStore::class, InMemoryClaimStore::class)->public();
        $container->services()->set('clock', MockClock::class)->args(['2026-11-07 03:00:00 UTC'])->public();

        if (self::SCAN === $this->environment) {
            $container->extension('framework', [
                'router' => ['utf8' => true],
                'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
                'csrf_protection' => true,
            ]);
            $container->extension('twig', ['default_path' => '%kernel.project_dir%/templates']);
            $container->extension('tilttek_badges', [
                'badges' => ['met-2026' => ['name' => 'Met in <person>', 'description' => 'At the festival', 'image' => '/met.png', 'criterion' => ['manual' => true], 'scan' => ['since' => '2026-11-06', 'until' => '2026-11-08']]],
                'scan_codes' => ['key' => '%env(SCAN_KEY)%', 'sign_in_route' => 'sign_in', 'attempts' => ['limit' => 2, 'seconds' => 60]],
            ]);
            $container->parameters()->set('env(SCAN_KEY)', self::SCAN_KEY);
            $container->services()->set(MemberResolver::class, HeaderMember::class)->args([service('request_stack')]);
            // A cache of its own for each kernel: the attempts of one test are not those of the next.
            $container->services()->set('cache.app', ArrayAdapter::class)->public();
        }

        $container->services()->set(Recorder::class)->public()->tag('kernel.event_listener', ['event' => BadgeAwarded::class, 'method' => 'awarded'])->tag('kernel.event_listener', ['event' => BadgeRevoked::class, 'method' => 'revoked']);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        if (self::SCAN === $this->environment) {
            $routes->import('@TilttekBadgesBundle/config/routes.php');
            $routes->add('sign_in', '/sign-in');
        }
    }
}
