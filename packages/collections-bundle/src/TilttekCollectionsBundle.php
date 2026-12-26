<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle;

use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use SensitiveParameter;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\AbstractBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\Collections\Loot\LootProjection;
use Tilttek\CollectionsBundle\Infrastructure\DependencyInjection\CollectionsServices;
use Tilttek\CollectionsBundle\Infrastructure\DependencyInjection\ConfiguredSalt;
use Tilttek\CollectionsBundle\Infrastructure\Privacy\CollectionsPrivacy;

/**
 * Collectible items for a Symfony application, on `tilttek/collections`:
 *
 * ```yaml
 * tilttek_collections:
 *     timezone: America/Toronto
 *     rarities: { common: 70, rare: 25, legendary: 5 }
 *     items:
 *         pirate: { name: { en: Pirate, fr: Pirate }, rarity: rare, sets: [crew], image: /img/pirate.webp }
 *         ember-d6: { name: Ember d6, rarity: common, sets: [ember], die: { sides: 6, color: '#c0392b' } }
 *     sets:
 *         crew: { name: The crew, rewards: [{ kind: points, code: xp, amount: 50 }], foil_rewards: [{ kind: badge, code: shiny-crew }] }
 *         ember: { name: Ember dice, kind: base }
 *     packs:
 *         booster: { name: Booster, size: 5, foil_chance: 100 }
 *     daily:
 *         enabled: true
 *         verbs: ['page.viewed']
 *         sets: [crew]
 *         dates: { '10-31': pumpkin }
 *         computed: [{ rule: easter, item: egg }]
 *     loot:
 *         enabled: true
 *         rules: [{ verb: 'quest.completed', chance: 2500, sets: [crew] }]
 *         daily_cap: 3
 *         salt: '%env(COLLECTIONS_LOOT_SALT)%'
 * ```
 *
 * The configuration says where the collections are kept — a Doctrine DBAL connection, or memory for tests —, the
 * timezone of the calendar, the locale the dice are named in, whether the catalog is configured here or kept in the
 * database, the item of the day — the verbs that claim it, the salt of its draw, the sets it draws from, its fixed and
 * computed dates, the name of its projection —, the loot of the activity — its rules, the cap per member and day,
 * the salt of its draws, the name of its projection —, the translation domain of the templates, and under which kind a data
 * subject is a member.
 */
final class TilttekCollectionsBundle extends AbstractBundle
{
    /** The shortest salt of the item of the day and of the loot, in bytes. */
    public const int MIN_SALT = ConfiguredSalt::MIN_BYTES;

    #[Override]
    protected string $extensionAlias = 'tilttek_collections';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $root = $definition->rootNode();
        $root
            ->validate()
                ->ifTrue(static fn (array $config): bool => 'doctrine' === $config['catalog'] && [[], [], [], []] !== [$config['rarities'], $config['items'], $config['sets'], $config['packs']])
                ->thenInvalid('The catalog is configured here or kept in the database, not both.')
            ->end()
            ->children()
                ->enumNode('store')
                    ->info('Where the collections are kept: "doctrine", or "memory" for tests.')
                    ->values(['doctrine', 'memory'])
                    ->defaultValue('doctrine')
                ->end()
                ->scalarNode('connection')
                    ->info('The Doctrine DBAL connection of the collections.')
                    ->cannotBeEmpty()
                    ->defaultValue('default')
                ->end()
                ->scalarNode('timezone')
                    ->info('The timezone of the calendar of the item of the day.')
                    ->cannotBeEmpty()
                    ->defaultValue('UTC')
                ->end()
                ->scalarNode('locale')
                    ->info('The locale the dice a member rolls are named in.')
                    ->cannotBeEmpty()
                    ->defaultValue('%kernel.default_locale%')
                ->end()
                ->enumNode('catalog')
                    ->info('Where the catalog is: "configuration", under rarities, items, sets and packs, or "doctrine", in the database.')
                    ->values(['configuration', 'doctrine'])
                    ->defaultValue('configuration')
                ->end()
            ->end();

        foreach (['rarities' => 'The rarities by code, from the most common to the rarest: a weight, or {weight}.', 'items' => 'The items by code: name, rarity, sets, description, image, tradable, die {sides, color, material}.', 'sets' => 'The sets by code: name, kind (plain, base, earned, paid), rewards, levels (a list of rewards per level, five at most), foil_rewards, version.', 'packs' => 'The packs by code: name, size, sets, weights, foil_chance (in ten-thousandths).'] as $name => $info) {
            $root->children()->append(new ArrayNodeDefinition($name)->info($info)->useAttributeAsKey('code')->normalizeKeys(false)->variablePrototype()->end());
        }

        $root
            ->children()
                ->arrayNode('daily')
                    ->addDefaultsIfNotSet()
                    ->validate()
                        ->ifTrue(static fn (array $daily): bool => $daily['enabled'] && [] === $daily['verbs'])
                        ->thenInvalid('The item of the day is claimed on at least one verb.')
                    ->end()
                    ->children()
                        ->booleanNode('enabled')->info('Whether the activity gives the item of the day.')->defaultFalse()->end()
                        ->arrayNode('verbs')->info('The verb patterns of the activity that counts as coming by.')->scalarPrototype()->end()->end()
                        ->scalarNode('salt')
                            ->info("The secret that makes the draw of a free day the site's own, at least 32 bytes; derived from kernel.secret when left out.")
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $salt): bool => !\is_string($salt))
                                ->thenInvalid('The salt of the item of the day is a secret of at least 32 bytes, such as "%%env(COLLECTIONS_DAILY_SALT)%%"; %s is not.')
                            ->end()
                        ->end()
                        ->arrayNode('sets')->info('The sets the free days draw from; every item when none is named.')->scalarPrototype()->end()->end()
                        ->arrayNode('dates')->info('Items on fixed dates: "10-31" every year, "2026-12-25" once.')->useAttributeAsKey('date')->normalizeKeys(false)->scalarPrototype()->end()->end()
                        ->arrayNode('computed')
                            ->info('Items on the dates phil/almanac computes: {rule, item, days}.')
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('rule')->isRequired()->cannotBeEmpty()->end()
                                    ->scalarNode('item')->isRequired()->cannotBeEmpty()->end()
                                    ->integerNode('days')->min(1)->max(366)->defaultValue(1)->end()
                                ->end()
                            ->end()
                        ->end()
                        ->scalarNode('projection')->info('The name of the projection that gives the item of the day.')->cannotBeEmpty()->defaultValue(CollectionsServices::DEFAULT_PROJECTION)->end()
                    ->end()
                ->end()
                ->arrayNode('loot')
                    ->addDefaultsIfNotSet()
                    ->validate()
                        ->ifTrue(static fn (array $loot): bool => true === $loot['enabled'] && [] === $loot['rules'])
                        ->thenInvalid('The loot of the activity has at least one rule.')
                    ->end()
                    ->children()
                        ->booleanNode('enabled')->info('Whether the activity drops items.')->defaultFalse()->end()
                        ->arrayNode('rules')
                            ->info('The chance, in ten-thousandths, that an activity of a verb pattern drops an item: {verb, chance, sets, weights}; the first rule that matches is the one.')
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('verb')->isRequired()->cannotBeEmpty()->end()
                                    ->integerNode('chance')->isRequired()->min(1)->max(10_000)->end()
                                    ->arrayNode('sets')->scalarPrototype()->end()->end()
                                    ->arrayNode('weights')->useAttributeAsKey('rarity')->normalizeKeys(false)->integerPrototype()->end()->end()
                                ->end()
                            ->end()
                        ->end()
                        ->integerNode('daily_cap')->info('The most items the activity drops per member and day.')->min(1)->max(100)->defaultValue(3)->end()
                        ->scalarNode('salt')
                            ->info('The secret the draws of the loot depend on, at least 32 bytes; derived from kernel.secret when left out. Publish its SHA-256 before using it.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $salt): bool => !\is_string($salt))
                                ->thenInvalid('The salt of the loot is a secret of at least 32 bytes, such as "%%env(COLLECTIONS_LOOT_SALT)%%"; %s is not.')
                            ->end()
                        ->end()
                        ->scalarNode('projection')->info('The name of the projection that rolls the loot.')->cannotBeEmpty()->defaultValue(LootProjection::NAME)->end()
                    ->end()
                ->end()
                ->scalarNode('translation_domain')
                    ->info("The translation domain of the templates' texts.")
                    ->cannotBeEmpty()
                    ->defaultValue('tilttek_collections')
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
     *
     * @throws InvalidConfigurationException when a salt written in the configuration is shorter than 32 bytes
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var array{store: string, connection: string, timezone: string, locale: string, catalog: string, rarities: array<string, mixed>, items: array<string, mixed>, sets: array<string, mixed>, packs: array<string, mixed>, daily: array{enabled: bool, verbs: list<string>, salt: ?string, sets: list<string>, dates: array<string, string>, computed: list<array{rule: string, item: string, days: int}>, projection: string}, loot: array{enabled: bool, rules: list<array{verb: string, chance: int, sets: list<string>, weights: array<string, int>}>, daily_cap: int, salt: ?string, projection: string}, translation_domain: string, privacy: array{member_kind: string}} $config */
        $this->checkSalt($config['daily']['salt'], 'daily', 'The salt of the item of the day is a secret of at least 32 bytes, such as "%env(COLLECTIONS_DAILY_SALT)%".');
        $this->checkSalt($config['loot']['salt'], 'loot', 'The salt of the loot is a secret of at least 32 bytes, such as "%env(COLLECTIONS_LOOT_SALT)%".');
        CollectionsServices::register($builder, $config);

        // The privacy module, when `phil/privacy-bundle` is installed: a member's collection leaves with their account.
        if (interface_exists(PersonalDataEraser::class)) {
            $builder->register(CollectionsPrivacy::class, CollectionsPrivacy::class)
                ->setArguments([new Reference(CollectionsServices::MEMBER_DATA), $config['privacy']['member_kind']])
                ->addTag(PhilPrivacyBundle::EXPORTER_TAG)
                ->addTag(PhilPrivacyBundle::ERASER_TAG);
        }
    }

    /**
     * Not in the configuration tree: Symfony tries its rules with an empty string in place of an environment variable.
     * Here a variable is still its placeholder, always longer; {@see ConfiguredSalt} checks its value.
     */
    private function checkSalt(#[SensitiveParameter] ?string $salt, string $draw, string $message): void
    {
        if (null === $salt || \strlen($salt) >= self::MIN_SALT) {
            return;
        }

        $exception = new InvalidConfigurationException(\sprintf('Invalid configuration for path "tilttek_collections.%s.salt": %s', $draw, $message));
        $exception->setPath(\sprintf('tilttek_collections.%s.salt', $draw));

        throw $exception;
    }
}
