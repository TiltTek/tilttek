<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Infrastructure\DependencyInjection;

use DateTimeZone;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Phil\ReportingBundle\Infrastructure\DependencyInjection\ReportingServices;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Application\PlayTallies;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\DbalTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\TalliesSchemaListener;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\BadgesByDaySeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\DiceRolledSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\LevelDropOffSeries;
use Tilttek\PlayInsightsBundle\Infrastructure\Reporting\QuestStepsSeries;
use Tilttek\Quests\QuestCompleted;

/**
 * @phpstan-type PlayInsightsConfig array{enabled: bool, store: string, connection: string, time_zone: string}
 *
 * The bundle's services: the counts on Doctrine DBAL or in memory, the recorder and the observer that feed them, the
 * aggregates and their four series for phil/reporting-bundle, and — with the ORM installed — the schema listener.
 */
final class PlayInsightsServices
{
    private function __construct()
    {
    }

    /**
     * @param PlayInsightsConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        if (!$config['enabled']) {
            return;
        }

        $timeZone = new Definition(DateTimeZone::class, [$config['time_zone']]);

        if ('memory' === $config['store']) {
            $container->register(InMemoryTallyStore::class, InMemoryTallyStore::class);
            $container->setAlias(TallyStore::class, InMemoryTallyStore::class)->setPublic(true);
        } else {
            $connection = new Reference(\sprintf('doctrine.dbal.%s_connection', $config['connection']));
            $container->register(DbalTallyStore::class, DbalTallyStore::class)->setArguments([$connection]);
            $container->setAlias(TallyStore::class, DbalTallyStore::class)->setPublic(true);

            if (class_exists(GenerateSchemaEventArgs::class)) {
                $container->register(TalliesSchemaListener::class, TalliesSchemaListener::class)
                    ->setArguments([$connection])
                    ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'connection' => $config['connection']]);
            }
        }

        $container->register(PlayRecorder::class, PlayRecorder::class)
            ->setArguments([new Reference(TallyStore::class), new Reference('clock'), $timeZone])
            ->setPublic(true);
        $container->register(PlayInsights::class, PlayInsights::class)
            ->setArguments([new Reference(TallyStore::class), $timeZone])
            ->setPublic(true);
        // quests-bundle dispatches the QuestCompleted of the library itself; the events of progression-bundle and
        // badges-bundle wrap theirs, and the application passes them on (doc/recording.md).
        $container->register(PlayTallies::class, PlayTallies::class)
            ->setArguments([new Reference(PlayRecorder::class)])
            ->addTag('kernel.event_listener', ['event' => QuestCompleted::class, 'method' => 'completed'])
            ->setPublic(true);

        foreach ([QuestStepsSeries::class, BadgesByDaySeries::class, LevelDropOffSeries::class, DiceRolledSeries::class] as $series) {
            $container->register($series, $series)
                ->setArguments([new Reference(PlayInsights::class)])
                ->addTag(ReportingServices::SERIES_SOURCE_TAG, ['key' => $series::key()]);
        }
    }
}
