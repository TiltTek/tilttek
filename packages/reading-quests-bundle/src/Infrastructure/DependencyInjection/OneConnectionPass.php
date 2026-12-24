<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Infrastructure\DependencyInjection;

use Override;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Activity\Log\ActivityLog;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;

/**
 * Refuses, when the container is compiled, readings and an activity journal kept on two connections: a position writes
 * both in one transaction of the readings' connection, so a refused reading would leave its credit in the journal.
 *
 * The journal is read by the arguments of its log: a log in memory, or one of the application that takes no DBAL
 * connection, says nothing and is left to the application.
 */
final readonly class OneConnectionPass implements CompilerPassInterface
{
    #[Override]
    public function process(ContainerBuilder $container): void
    {
        $readings = $this->connectionOf($container, DbalReadingRepository::class);
        $journal = $this->connectionOf($container, ActivityLog::class);

        if (null !== $readings && null !== $journal && $readings !== $journal) {
            throw new InvalidConfigurationException(\sprintf('The activity journal is kept on "%s" and the readings on "%s": a position writes both in one transaction. Give "tilttek_activity.connection" and "tilttek_reading_quests.connection" the same connection.', $journal, $readings));
        }
    }

    private function connectionOf(ContainerBuilder $container, string $store): ?string
    {
        if (!$container->has($store)) {
            return null;
        }

        foreach ($container->findDefinition($store)->getArguments() as $argument) {
            $id = $argument instanceof Reference ? $this->resolve($container, (string) $argument) : '';

            if (1 === preg_match('/^doctrine\.dbal\..+_connection$/D', $id)) {
                return $id;
            }
        }

        return null;
    }

    private function resolve(ContainerBuilder $container, string $id): string
    {
        while ($container->hasAlias($id)) {
            $id = (string) $container->getAlias($id);
        }

        return $id;
    }
}
