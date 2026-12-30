<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\DependencyInjection;

use LogicException;
use Override;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;
use Tilttek\DiceTowerBundle\Application\DiceTower;
use Tilttek\DiceTowerBundle\Infrastructure\EventListener\RenewTowerOnDeparture;

/**
 * Listens to the events each `TableDepartures` names. One that could never be heard stops the compilation, rather than
 * leaving a viewer removed from a table with its rolls.
 */
final readonly class TableDeparturesPass implements CompilerPassInterface
{
    #[Override]
    public function process(ContainerBuilder $container): void
    {
        foreach (array_keys($container->findTaggedServiceIds(TowerServices::DEPARTURES_TAG)) as $id) {
            $class = $container->getParameterBag()->resolveValue($container->getDefinition($id)->getClass() ?? $id);

            if (!\is_string($class) || !is_subclass_of($class, TableDepartures::class)) {
                throw new LogicException(\sprintf('The service "%s" is tagged "%s" without implementing %s.', $id, TowerServices::DEPARTURES_TAG, TableDepartures::class));
            }

            $listener = $container->register(\sprintf('%s.%s', RenewTowerOnDeparture::class, $id), RenewTowerOnDeparture::class)
                ->setArguments([new Reference(DiceTower::class), new Reference($id)]);
            $events = $class::events();

            if ([] === $events) {
                throw new LogicException(\sprintf('The service "%s" names no event: the towers would never be renewed.', $id));
            }

            foreach ($events as $event) {
                if (!class_exists($event)) {
                    throw new LogicException(\sprintf('The service "%s" names the event "%s", which is not a class.', $id, $event));
                }

                $listener->addTag('kernel.event_listener', ['event' => $event]);
            }
        }
    }
}
