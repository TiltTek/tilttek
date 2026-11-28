<?php

declare(strict_types=1);

namespace Tilttek\ExchangeBundle\Infrastructure\DependencyInjection;

use Override;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Exchange\Exception\InvalidExchange;
use Tilttek\Exchange\Trade\Trades;
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\DbalTransaction;
use Tilttek\Points\Ledger\InMemoryLedger;
use Tilttek\Points\Ledger\Ledger;

/**
 * Refuses, when the container is compiled, an exchange whose transaction cannot hold all its steps: `DbalTransaction`
 * runs them in one transaction of the exchanges' connection, so the ledger of points and the inventory of trades
 * write on that connection, or a step commits on its own and a failure later leaves the points or the items moved.
 *
 * A service tells its connection with the tag `tilttek_exchange.connection` and its attribute `connection`, the name of
 * the DBAL connection, or null when it keeps its state in memory. Without the tag, a service is read by its arguments:
 * a DBAL connection among them is its connection, and the ledger in memory of `tilttek/points` keeps its state in
 * memory. A service that says nothing either way is left to the application.
 */
final readonly class OneConnectionPass implements CompilerPassInterface
{
    public const string TAG = 'tilttek_exchange.connection';

    private const string CONNECTION = 'doctrine.dbal.%s_connection';

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(DbalTransaction::class)) {
            return;
        }

        $exchanges = $this->connectionsOf($container, $container->getDefinition(DbalTransaction::class));

        if (1 !== \count($exchanges) || null === $exchanges[0]) {
            return;
        }

        if ($container->has(Ledger::class)) {
            $this->check($container, $exchanges[0], 'The ledger of points', $this->resolve($container, Ledger::class));
        }

        if ($container->hasDefinition(Trades::class)) {
            $inventory = $container->getDefinition(Trades::class)->getArgument(1);

            if ($inventory instanceof Reference) {
                $this->check($container, $exchanges[0], \sprintf('The inventory "%s"', (string) $inventory), $this->resolve($container, (string) $inventory));
            }
        }
    }

    private function check(ContainerBuilder $container, string $exchanges, string $what, string $id): void
    {
        if (!$container->hasDefinition($id)) {
            return;
        }

        foreach ($this->connectionsOf($container, $container->getDefinition($id)) as $connection) {
            if (null === $connection) {
                throw InvalidExchange::because(\sprintf('%s is kept in memory while the exchanges are kept on "%s": a failed exchange would leave its steps in memory done. Keep both on the same connection, or both in memory.', $what, $exchanges));
            }

            if ($connection !== $exchanges) {
                throw InvalidExchange::because(\sprintf('%s is kept on "%s" while the exchanges are kept on "%s": an exchange is one transaction of one connection. Keep both on the same connection.', $what, $connection, $exchanges));
            }
        }
    }

    /**
     * The connection services the definition writes on, resolved through their aliases; null for a store in memory.
     * Nothing when it says nothing.
     *
     * @return list<?string>
     */
    private function connectionsOf(ContainerBuilder $container, Definition $definition): array
    {
        if ($definition->hasTag(self::TAG)) {
            $connections = [];

            foreach ($definition->getTag(self::TAG) as $attributes) {
                $name = \is_array($attributes) ? $attributes['connection'] ?? null : null;
                $connections[] = \is_string($name) && '' !== $name ? $this->resolve($container, \sprintf(self::CONNECTION, $name)) : null;
            }

            return $connections;
        }

        if (InMemoryLedger::class === $definition->getClass()) {
            return [null];
        }

        $connections = [];

        foreach ($definition->getArguments() as $argument) {
            if (!$argument instanceof Reference) {
                continue;
            }

            $id = $this->resolve($container, (string) $argument);

            if (1 === preg_match('/^doctrine\.dbal\..+_connection$/D', $id)) {
                $connections[] = $id;
            }
        }

        return array_values(array_unique($connections));
    }

    private function resolve(ContainerBuilder $container, string $id): string
    {
        $seen = [];

        while ($container->hasAlias($id) && !isset($seen[$id])) {
            $seen[$id] = true;
            $id = (string) $container->getAlias($id);
        }

        return $id;
    }
}
