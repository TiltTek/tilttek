<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle;

use DateInterval;
use DateTimeImmutable;
use Exception;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Quests\Draw\DailyDraw;
use Tilttek\QuestsBundle\Infrastructure\DependencyInjection\QuestsServices;
use Tilttek\QuestsBundle\Infrastructure\Privacy\QuestsPrivacy;

/**
 * Quests and challenges for a Symfony application, on `tilttek/quests`:
 *
 * ```yaml
 * tilttek_quests:
 *     timezone: America/Toronto
 *     quests:
 *         first-steps:
 *             steps: [{ code: play, verbs: ['game.played'], count: 3 }, { code: write, verbs: ['sheet.published'] }]
 *             rewards: [{ kind: points, code: xp, amount: 50 }]
 *         winter-reading:
 *             admission: accept
 *             recurs: { from: '12-21', until: '03-20' }
 *             steps: [{ verbs: ['book.read'], total: 300 }]
 *         thousand-games: { kind: community, opens: '2026-12-01', closes: '2027-01-01', steps: [{ verbs: ['game.played'], count: 1000 }] }
 *         ten-games: { kind: duel, duel: { length: P7D }, steps: [{ verbs: ['game.played'], count: 10 }] }
 *         riddle-of-the-night: { daily: { at: '04:00' }, pool: tonight, steps: [{ verbs: ['riddle.solved'] }] }
 *     draw: { pools: { tonight: 2 }, at: '04:00' }
 * ```
 *
 * The configuration says where the quests' progress is kept — a Doctrine DBAL connection, or memory for tests —, the
 * timezone their dates are read in, whether the quests are configured here or kept in the database, how long a duel
 * offer waits for its answer, how many quests of the day each member draws from each pool and when the club's day
 * turns over, the name of the projection that `tilttek/activity-bundle` catches up, the translation
 * domain of the templates, and under which kind a data subject is a member.
 */
final class TilttekQuestsBundle extends AbstractBundle
{
    #[Override]
    protected string $extensionAlias = 'tilttek_quests';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->validate()
                ->ifTrue(static fn (array $config): bool => 'doctrine' === $config['catalog'] && [] !== $config['quests'])
                ->thenInvalid('The quests are configured here or kept in the database, not both.')
            ->end()
            ->children()
                ->enumNode('store')
                    ->info('Where the progress is kept: "doctrine", or "memory" for tests.')
                    ->values(['doctrine', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('The Doctrine DBAL connection of the quests.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->scalarNode('timezone')
                    ->info("The timezone the quests' dates are read in.")
                    ->cannotBeEmpty()
                    ->defaultValue('UTC')
                ->end()
                ->enumNode('catalog')
                    ->info('Where the quests are: "configuration", under quests, or "doctrine", in the database.')
                    ->values(['configuration', 'doctrine'])
                    ->defaultValue('configuration')
                ->end()
                ->arrayNode('quests')
                    ->info('The quests by code: kind, steps, ordered, admission, time_limit, together, opens and closes, daily {at, timezone} or recurs, pool, after, rewards, duel {length}.')
                    ->useAttributeAsKey('code')
                    ->normalizeKeys(false)
                    ->variablePrototype()->end()
                ->end()
                ->arrayNode('duels')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('offer_lifetime')
                            ->info('How long a duel offer waits for its answer, as an ISO 8601 duration.')
                            ->cannotBeEmpty()
                            ->defaultValue('P7D')
                            ->validate()
                                ->ifTrue(static fn (mixed $value): bool => !self::isDuration($value))
                                ->thenInvalid('%s is not an ISO 8601 duration of some time, like "P7D".')
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('draw')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('pools')
                            ->info('How many quests of each pool a member draws each day; no draw without a pool.')
                            ->useAttributeAsKey('pool')
                            ->normalizeKeys(false)
                            ->integerPrototype()->min(1)->max(DailyDraw::MAX_PER_DAY)->end()
                        ->end()
                        ->scalarNode('at')
                            ->info("The time the club's day turns over at, HH:MM, when the quests of the day are drawn again.")
                            ->cannotBeEmpty()
                            ->defaultValue('00:00')
                        ->end()
                        ->scalarNode('timezone')
                            ->info("The club's timezone, the quests' timezone by default.")
                            ->defaultNull()
                        ->end()
                        ->scalarNode('salt')
                            ->info("The site's secret the draws are computed with: changing it changes the draws, past ones replayed included.")
                            ->cannotBeEmpty()
                            ->defaultValue('%kernel.secret%')
                        ->end()
                    ->end()
                ->end()
                ->scalarNode('projection')
                    ->info('The name of the projection that turns the activity into progress.')
                    ->cannotBeEmpty()
                    ->defaultValue(QuestsServices::DEFAULT_PROJECTION)
                ->end()
                ->scalarNode('translation_domain')
                    ->info("The translation domain of the templates' texts and of the quests' names (quests.<code>.name).")
                    ->cannotBeEmpty()
                    ->defaultValue('tilttek_quests')
                ->end()
                ->arrayNode('privacy')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('member_kind')
                            ->info('The kind of the member reference a data subject of phil/privacy-bundle stands for.')
                            ->cannotBeEmpty()
                            ->defaultValue('member')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var array{store: string, connection: string, timezone: string, catalog: string, quests: array<string, array<array-key, mixed>>, duels: array{offer_lifetime: string}, draw: array{pools: array<string, int>, at: string, timezone: ?string, salt: string}, projection: string, translation_domain: string, privacy: array{member_kind: string}} $config */
        QuestsServices::register($builder, $config);

        // The privacy module, when `phil/privacy-bundle` is installed: a member's quests leave with their account.
        if (interface_exists(PersonalDataEraser::class)) {
            $builder->register(QuestsPrivacy::class, QuestsPrivacy::class)
                ->setArguments([new Reference(QuestsServices::QUESTS), $config['privacy']['member_kind']])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    private static function isDuration(mixed $value): bool
    {
        if (!\is_string($value)) {
            return false;
        }

        try {
            $origin = new DateTimeImmutable('@0');

            return $origin->add(new DateInterval($value)) > $origin;
        } catch (Exception) {
            return false;
        }
    }
}
