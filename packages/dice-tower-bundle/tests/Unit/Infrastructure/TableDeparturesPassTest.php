<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;
use Tilttek\DiceTowerBundle\Application\DiceTower;
use Tilttek\DiceTowerBundle\Infrastructure\DependencyInjection\TableDeparturesPass;
use Tilttek\DiceTowerBundle\Infrastructure\DependencyInjection\TowerServices;
use Tilttek\DiceTowerBundle\Infrastructure\EventListener\RenewTowerOnDeparture;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Departures;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\SeatsLeft;

#[CoversClass(TableDeparturesPass::class)]
final class TableDeparturesPassTest extends TestCase
{
    public function testEachServiceListensToItsEvents(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('departures', Departures::class);
        $container->register('seats', '%departures%')->addTag(TowerServices::DEPARTURES_TAG);
        $container->register(Departures::class)->addTag(TowerServices::DEPARTURES_TAG);
        new TableDeparturesPass()->process($container);

        foreach (['seats', Departures::class] as $id) {
            $listener = $container->getDefinition(RenewTowerOnDeparture::class.'.'.$id);
            self::assertSame(RenewTowerOnDeparture::class, $listener->getClass());
            self::assertEquals([new Reference(DiceTower::class), new Reference($id)], $listener->getArguments());
            self::assertSame(['kernel.event_listener' => [['event' => SeatsLeft::class]]], $listener->getTags());
        }
    }

    public function testNothingIsListenedToWithoutAService(): void
    {
        $container = new ContainerBuilder();
        new TableDeparturesPass()->process($container);

        self::assertSame(['service_container'], array_keys($container->getDefinitions()));
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('mistakes')]
    public function testAServiceThatCouldNeverBeHeardStopsTheCompilation(string $class, string $message): void
    {
        $container = new ContainerBuilder();
        $container->register('seats', $class)->addTag(TowerServices::DEPARTURES_TAG);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains($message);
        new TableDeparturesPass()->process($container);
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function mistakes(): iterable
    {
        $silent = new class implements TableDepartures {
            #[Override]
            public static function events(): array
            {
                return [];
            }

            #[Override]
            public function tables(object $event): iterable
            {
                return [];
            }
        };
        $mistaken = new class implements TableDepartures {
            #[Override]
            public static function events(): array
            {
                return [TableDepartures::class];
            }

            #[Override]
            public function tables(object $event): iterable
            {
                return [];
            }
        };

        yield 'another class' => [stdClass::class, 'The service "seats" is tagged "tilttek_dice_tower.departures" without implementing '.TableDepartures::class.'.'];
        yield 'no event' => [$silent::class, 'The service "seats" names no event: the towers would never be renewed.'];
        yield 'an event that is not a class' => [$mistaken::class, 'The service "seats" names the event "'.TableDepartures::class.'", which is not a class.'];
    }
}
