<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Activity\Log\ActivityLog;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\DbalActivityLog;
use Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection\OneConnectionPass;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\TilttekReadingQuestsBundle;

#[CoversClass(OneConnectionPass::class)]
#[CoversClass(TilttekReadingQuestsBundle::class)]
final class OneConnectionPassTest extends TestCase
{
    public function testTheBundleAddsThePass(): void
    {
        $container = new ContainerBuilder();
        new TilttekReadingQuestsBundle()->build($container);

        self::assertCount(1, array_filter($container->getCompilerPassConfig()->getBeforeOptimizationPasses(), static fn (object $pass): bool => $pass instanceof OneConnectionPass));
    }

    public function testTheJournalOnAnotherConnectionIsRefused(): void
    {
        $container = self::container('main');
        $container->setAlias('doctrine.dbal.main_connection', 'doctrine.dbal.default_connection');
        self::journal($container, 'activity');

        $this->expectExceptionObject(new InvalidConfigurationException('The activity journal is kept on "doctrine.dbal.activity_connection" and the readings on "doctrine.dbal.default_connection": a position writes both in one transaction. Give "tilttek_activity.connection" and "tilttek_reading_quests.connection" the same connection.'));

        new OneConnectionPass()->process($container);
    }

    /**
     * @param Closure(): ContainerBuilder $container
     */
    #[DataProvider('accepted')]
    #[DoesNotPerformAssertions]
    public function testOneConnectionOrNothingToCompareIsAccepted(Closure $container): void
    {
        new OneConnectionPass()->process($container());
    }

    /**
     * @return iterable<string, array{Closure(): ContainerBuilder}>
     */
    public static function accepted(): iterable
    {
        yield 'the same connection' => [static function (): ContainerBuilder {
            $container = self::container('default');
            self::journal($container, 'default');

            return $container;
        }];
        yield 'the same connection through two aliases' => [static function (): ContainerBuilder {
            $container = self::container('main');
            $container->setAlias('doctrine.dbal.main_connection', 'doctrine.dbal.site_connection');
            $container->setAlias('doctrine.dbal.site_connection', 'doctrine.dbal.default_connection');
            self::journal($container, 'default');

            return $container;
        }];
        yield 'the readings in memory' => [static function (): ContainerBuilder {
            $container = new ContainerBuilder();
            self::journal($container, 'activity');

            return $container;
        }];
        yield 'the journal in memory' => [static function (): ContainerBuilder {
            $container = self::container('default');
            $container->register(InMemoryActivityLog::class, InMemoryActivityLog::class);
            $container->setAlias(ActivityLog::class, InMemoryActivityLog::class);

            return $container;
        }];
        yield 'no journal' => [static fn (): ContainerBuilder => self::container('default')];
        yield 'a journal of the application that names no connection' => [static function (): ContainerBuilder {
            $container = self::container('default');
            $container->register(ActivityLog::class, 'App\Log')->setArguments([
                'doctrine.dbal.activity_connection',
                new Reference('app.doctrine.dbal.activity_connection'),
                new Reference('doctrine.dbal.activity_connection_pool'),
                new Reference("doctrine.dbal.activity_connection\n"),
            ]);

            return $container;
        }];
    }

    private static function container(string $connection): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register(DbalReadingRepository::class, DbalReadingRepository::class)->setArguments([new Reference(\sprintf('doctrine.dbal.%s_connection', $connection))]);

        return $container;
    }

    private static function journal(ContainerBuilder $container, string $connection): void
    {
        $container->register(DbalActivityLog::class, DbalActivityLog::class)->setArguments([new Reference('clock'), new Reference(\sprintf('doctrine.dbal.%s_connection', $connection))]);
        $container->setAlias(ActivityLog::class, DbalActivityLog::class);
    }
}
