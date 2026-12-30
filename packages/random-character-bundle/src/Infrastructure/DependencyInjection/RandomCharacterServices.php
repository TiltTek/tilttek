<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\Dice\DiceRoller;
use Tilttek\Generator\Generator;
use Tilttek\RandomCharacter\CharacterRoller;
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;
use Tilttek\RandomCharacter\Contract\CharacterObserver;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\DispatchedRolls;
use Tilttek\RandomCharacterBundle\Infrastructure\Console\CheckCommand;
use Tilttek\RandomCharacterBundle\Infrastructure\Http\CharacterController;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\CachedRules;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\RuleFiles;
use Tilttek\RandomCharacterBundle\Infrastructure\Twig\Components\RollComponent;
use Tilttek\RandomCharacterBundle\Infrastructure\View\CharacterPresenter;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RpgSystems\Systems;

/**
 * The bundle's services: the creation rules kept in the cache, the roller on the systems of the application and the
 * generators of `tilttek/generator-bundle`, the pages and their button, the command, and — when `tilttek/character-sheet`
 * is installed — the filler of the sheets.
 *
 * @phpstan-type RandomCharacterConfig array{rules: ?list<string>, systems: ?string, tables_locale: string, character_taker: ?string, rate_limiter: ?string, pages: array{enabled: bool, layout: string}}
 */
final class RandomCharacterServices
{
    /** The systems of the application, or none while it has not given them. */
    public const string SYSTEMS = 'tilttek_random_character.systems';

    /** The roller of a seed already drawn: the same character, and no event. */
    public const string REPLAY = 'tilttek_random_character.replay';

    private function __construct()
    {
    }

    /**
     * @param RandomCharacterConfig $config
     */
    public static function register(ContainerBuilder $container, array $config): void
    {
        $container->register(RuleFiles::class, RuleFiles::class)->setArguments([$config['rules'], '%kernel.project_dir%/config/characters']);
        $container->register(CachedRules::class, CachedRules::class)
            ->setArguments([new Reference(RuleFiles::class), '%kernel.cache_dir%', '%kernel.debug%'])
            ->addTag('kernel.cache_warmer');
        $container->register(RulesCatalogue::class, RulesCatalogue::class)
            ->setFactory([new Reference(CachedRules::class), 'catalogue'])
            ->setLazy(true)
            ->setPublic(true);

        // A service the configuration names must exist; the default one may still be missing, so that the application
        // starts right after the installation.
        $container->register(self::SYSTEMS, Systems::class)
            ->setFactory([self::class, 'systems'])
            ->setArguments([new Reference($config['systems'] ?? Systems::class, null === $config['systems'] ? ContainerInterface::NULL_ON_INVALID_REFERENCE : ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE)]);

        $logger = new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE);
        $container->register(DispatchedRolls::class, DispatchedRolls::class)->setArguments([new Reference('event_dispatcher'), $logger]);
        $container->setDefinition(CharacterRoller::class, self::rollerDefinition(new Reference(DispatchedRolls::class)))->setPublic(true);
        $container->setDefinition(self::REPLAY, self::rollerDefinition());

        if (class_exists(CharacterSheets::class)) {
            $container->register(SheetFiller::class, SheetFiller::class)->setArguments([new Reference(CharacterSheets::class)]);
        }

        $container->register(CheckCommand::class, CheckCommand::class)
            ->setArguments([new Reference(RuleFiles::class), new Reference(CharacterRoller::class)])
            ->addTag('console.command');

        self::pages($container, $config, $logger);
    }

    public static function systems(?Systems $systems): Systems
    {
        return $systems ?? new Systems();
    }

    /**
     * The roller, with the dice of `tilttek/dice-bundle` and its limits when it is installed.
     */
    public static function roller(Systems $systems, Generator $generator, ?DiceRoller $dice = null, ?CharacterObserver $observer = null): CharacterRoller
    {
        return new CharacterRoller($systems, $generator, $dice ?? new DiceRoller(), observer: $observer);
    }

    private static function rollerDefinition(?Reference $observer = null): Definition
    {
        return new Definition(CharacterRoller::class)
            ->setFactory([self::class, 'roller'])
            ->setArguments([new Reference(self::SYSTEMS), new Reference(Generator::class), new Reference(DiceRoller::class, ContainerInterface::NULL_ON_INVALID_REFERENCE), $observer]);
    }

    /**
     * @param RandomCharacterConfig $config
     */
    private static function pages(ContainerBuilder $container, array $config, Reference $logger): void
    {
        $enabled = $config['pages']['enabled'];
        $catalogue = new Reference(RulesCatalogue::class);
        $systems = new Reference(self::SYSTEMS);
        $labels = new Reference(Labels::class);
        $translator = new Reference('translator');

        $container->register(Labels::class, Labels::class)->setArguments([$translator])->addTag('twig.attribute_extension')->addTag('twig.runtime');
        $container->register(CharacterPresenter::class, CharacterPresenter::class)
            ->setArguments([$systems, new Reference(Generator::class), $labels, $translator, $config['tables_locale']]);
        $container->register(RollComponent::class, RollComponent::class)
            ->setArguments([$enabled, $catalogue, $systems, $labels, $translator])
            ->setAutoconfigured(true);
        $container->register(CharacterController::class, CharacterController::class)
            ->setArguments([
                $enabled,
                $catalogue,
                new Reference(CharacterRoller::class),
                new Reference(self::REPLAY),
                new Reference(CharacterPresenter::class),
                new Reference('twig'),
                new Reference('router'),
                $config['pages']['layout'],
                null === $config['rate_limiter'] ? null : new Reference($config['rate_limiter']),
                null === $config['character_taker'] ? null : new Reference($config['character_taker']),
                null === $config['character_taker'] ? null : new Reference('security.csrf.token_manager'),
                $logger,
            ])
            ->addTag('controller.service_arguments')
            ->setPublic(true);
    }
}
