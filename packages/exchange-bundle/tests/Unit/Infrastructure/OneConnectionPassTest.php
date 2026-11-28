<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Tests\Unit\Infrastructure;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Exchange\Exception\InvalidExchange;
use Tilttek\Exchange\Trade\InMemoryInventory;
use Tilttek\Exchange\Trade\Trades;
use Tilttek\ExchangeBundle\Infrastructure\DependencyInjection\OneConnectionPass;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalTransaction;
use Tilttek\ExchangeBundle\TilttekExchangeBundle;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\Ledger\Ledger;
use Tilttek\PointsBundle\Infrastructure\Doctrine\DbalLedger;

#[CoversClass(OneConnectionPass::class)]
#[CoversClass(TilttekExchangeBundle::class)]
final class OneConnectionPassTest extends TestCase
{
    public function testTheBundleAddsThePass(): void
    {
        $container = new ContainerBuilder();
        new TilttekExchangeBundle()->build($container);

        $passes = array_filter($container->getCompilerPassConfig()->getPasses(), static fn (object $pass): bool => $pass instanceof OneConnectionPass);
        self::assertCount(1, $passes);
        self::assertContains(array_first($passes), $container->getCompilerPassConfig()->getBeforeOptimizationPasses());
        self::assertSame('tilttek_exchange.connection', OneConnectionPass::TAG);
    }

    /**
     * @param Closure(ContainerBuilder): void $arrange
     */
    #[DataProvider('accepted')]
    #[DoesNotPerformAssertions]
    public function testOneConnectionOrNothingToCheckIsAccepted(Closure $arrange): void
    {
        $container = $this->container();
        $arrange($container);

        new OneConnectionPass()->process($container);
    }

    /**
     * @return iterable<string, array{Closure(ContainerBuilder): void}>
     */
    public static function accepted(): iterable
    {
        yield 'the same connection' => [static function (ContainerBuilder $container): void {
            self::ledger($container, 'default');
            self::trades($container, ['connection' => 'default']);
        }];

        yield 'the same connection through an alias' => [static function (ContainerBuilder $container): void {
            $container->setAlias('doctrine.dbal.main_connection', 'doctrine.dbal.default_connection');
            self::ledger($container, 'main');
            self::trades($container, ['connection' => 'main']);
        }];

        yield 'an inventory that says nothing' => [static function (ContainerBuilder $container): void {
            self::ledger($container, 'default');
            self::trades($container, null);
        }];

        yield 'an inventory in memory of the library, untagged' => [static function (ContainerBuilder $container): void {
            self::ledger($container, 'default');
            $container->register('app.inventory', InMemoryInventory::class);
            $container->register(Trades::class, Trades::class)->setArguments([null, new Reference('app.inventory')]);
        }];

        yield 'a ledger the application wires without a connection' => [static function (ContainerBuilder $container): void {
            $container->register('app.ledger', 'App\Ledger')->setArguments([new Reference('app.http_client')]);
            $container->setAlias(Ledger::class, 'app.ledger');
        }];

        yield 'a ledger whose connection is named by a service of another id' => [static function (ContainerBuilder $container): void {
            $container->register('app.ledger', 'App\Ledger')->setArguments([new Reference('app.doctrine.dbal.points_connection')]);
            $container->setAlias(Ledger::class, 'app.ledger');
        }];

        yield 'a ledger whose service id goes on after the connection' => [static function (ContainerBuilder $container): void {
            $container->register('app.ledger', 'App\Ledger')->setArguments([new Reference('doctrine.dbal.points_connection_pool')]);
            $container->setAlias(Ledger::class, 'app.ledger');
        }];

        yield 'a ledger whose service id ends with a line feed' => [static function (ContainerBuilder $container): void {
            $container->register('app.ledger', 'App\Ledger')->setArguments([new Reference("doctrine.dbal.points_connection\n")]);
            $container->setAlias(Ledger::class, 'app.ledger');
        }];

        yield 'exchanges on two connections, left to the application' => [static function (ContainerBuilder $container): void {
            $container->getDefinition(DbalTransaction::class)->setArguments([new Reference('doctrine.dbal.default_connection'), new Reference('doctrine.dbal.other_connection')]);
            self::ledger($container, 'points');
        }];

        yield 'exchanges tagged on two connections, left to the application' => [static function (ContainerBuilder $container): void {
            $container->getDefinition(DbalTransaction::class)
                ->addTag(OneConnectionPass::TAG, ['connection' => 'default'])
                ->addTag(OneConnectionPass::TAG, ['connection' => 'other']);
            self::ledger($container, 'points');
        }];

        yield 'exchanges tagged in memory' => [static function (ContainerBuilder $container): void {
            $container->getDefinition(DbalTransaction::class)->addTag(OneConnectionPass::TAG, ['connection' => null]);
            self::ledger($container, 'points');
        }];

        yield 'exchanges that say nothing' => [static function (ContainerBuilder $container): void {
            $container->getDefinition(DbalTransaction::class)->setArguments([]);
            self::ledger($container, 'points');
        }];

        yield 'no ledger and no trades' => [static function (ContainerBuilder $container): void {
        }];

        yield 'trades whose inventory is no service of the container' => [static function (ContainerBuilder $container): void {
            $container->register(Trades::class, Trades::class)->setArguments([null, new Reference('app.missing')]);
        }];

        yield 'exchanges in memory' => [static function (ContainerBuilder $container): void {
            $container->removeDefinition(DbalTransaction::class);
            $container->register(InMemoryLedger::class, InMemoryLedger::class);
            $container->setAlias(Ledger::class, InMemoryLedger::class);
        }];
    }

    /**
     * @param Closure(ContainerBuilder): void $arrange
     */
    #[DataProvider('refused')]
    public function testAStepKeptElsewhereIsRefused(Closure $arrange, string $message): void
    {
        $container = $this->container();
        $arrange($container);

        $this->expectException(InvalidExchange::class);
        $this->expectExceptionMessageIsOrContains($message);

        new OneConnectionPass()->process($container);
    }

    /**
     * @return iterable<string, array{Closure(ContainerBuilder): void, string}>
     */
    public static function refused(): iterable
    {
        yield 'a ledger on another connection' => [
            static function (ContainerBuilder $container): void {
                self::ledger($container, 'points');
            },
            'The ledger of points is kept on "doctrine.dbal.points_connection" while the exchanges are kept on "doctrine.dbal.default_connection": an exchange is one transaction of one connection. Keep both on the same connection.',
        ];

        yield 'a ledger in memory' => [
            static function (ContainerBuilder $container): void {
                $container->register(InMemoryLedger::class, InMemoryLedger::class);
                $container->setAlias(Ledger::class, InMemoryLedger::class);
            },
            'The ledger of points is kept in memory while the exchanges are kept on "doctrine.dbal.default_connection": a failed exchange would leave its steps in memory done. Keep both on the same connection, or both in memory.',
        ];

        yield 'an inventory on another connection' => [
            static function (ContainerBuilder $container): void {
                self::ledger($container, 'default');
                self::trades($container, ['connection' => 'items']);
            },
            'The inventory "app.inventory" is kept on "doctrine.dbal.items_connection" while the exchanges are kept on "doctrine.dbal.default_connection"',
        ];

        yield 'an inventory in memory' => [
            static function (ContainerBuilder $container): void {
                self::ledger($container, 'default');
                self::trades($container, ['connection' => null]);
            },
            'The inventory "app.inventory" is kept in memory while the exchanges are kept on "doctrine.dbal.default_connection"',
        ];

        yield 'an inventory with an empty connection' => [
            static function (ContainerBuilder $container): void {
                self::trades($container, ['connection' => '']);
            },
            'The inventory "app.inventory" is kept in memory',
        ];

        yield 'an untagged inventory whose arguments name another connection' => [
            static function (ContainerBuilder $container): void {
                $container->register('app.inventory', 'App\Inventory')->setArguments([new Reference('doctrine.dbal.items_connection'), new Reference('doctrine.dbal.items_connection')]);
                $container->register(Trades::class, Trades::class)->setArguments([null, new Reference('app.inventory')]);
            },
            'The inventory "app.inventory" is kept on "doctrine.dbal.items_connection"',
        ];

        yield 'a ledger whose first argument is no reference' => [
            static function (ContainerBuilder $container): void {
                $container->register('app.ledger', 'App\Ledger')->setArguments(['not a reference', new Reference('doctrine.dbal.points_connection')]);
                $container->setAlias(Ledger::class, 'app.ledger');
            },
            'The ledger of points is kept on "doctrine.dbal.points_connection"',
        ];

        yield 'exchanges whose arguments name one connection twice' => [
            static function (ContainerBuilder $container): void {
                $container->getDefinition(DbalTransaction::class)->setArguments([new Reference('doctrine.dbal.default_connection'), new Reference('database_connection')]);
                self::ledger($container, 'points');
            },
            'The ledger of points is kept on "doctrine.dbal.points_connection" while the exchanges are kept on "doctrine.dbal.default_connection"',
        ];

        yield 'an inventory reached through an alias' => [
            static function (ContainerBuilder $container): void {
                self::trades($container, ['connection' => 'items']);
                $container->setAlias('app.items', 'app.inventory');
                $container->getDefinition(Trades::class)->replaceArgument(1, new Reference('app.items'));
            },
            'The inventory "app.items" is kept on "doctrine.dbal.items_connection"',
        ];
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register(DbalTransaction::class, DbalTransaction::class)->setArguments([new Reference('database_connection')]);
        $container->setAlias('database_connection', 'doctrine.dbal.default_connection');

        return $container;
    }

    private static function ledger(ContainerBuilder $container, string $connection): void
    {
        $container->register(DbalLedger::class, DbalLedger::class)->setArguments([new Reference(\sprintf('doctrine.dbal.%s_connection', $connection)), 'not a reference']);
        $container->setAlias(Ledger::class, DbalLedger::class);
    }

    /**
     * @param array{connection: ?string}|null $tag
     */
    private static function trades(ContainerBuilder $container, ?array $tag): void
    {
        $inventory = $container->register('app.inventory', 'App\Inventory')->setArguments([new Reference('app.collections')]);

        if (null !== $tag) {
            // The tag tells the connection, whatever the arguments name.
            $inventory->setArguments([new Reference('doctrine.dbal.other_connection')])->addTag(OneConnectionPass::TAG, $tag);
        }

        $container->register(Trades::class, Trades::class)->setArguments([null, new Reference('app.inventory')]);
    }
}
