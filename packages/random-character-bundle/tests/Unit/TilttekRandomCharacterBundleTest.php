<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Limits;
use Tilttek\Generator\Generator;
use Tilttek\Generator\Loading\Reader;
use Tilttek\RandomCharacter\CharacterRoller;
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;
use Tilttek\RandomCharacter\Contract\CharacterObserver;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Event\CharacterRolled;
use Tilttek\RandomCharacter\Exception\RollFailed;
use Tilttek\RandomCharacter\Field;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\DispatchedRolls;
use Tilttek\RandomCharacterBundle\Infrastructure\Console\CheckCommand;
use Tilttek\RandomCharacterBundle\Infrastructure\DependencyInjection\RandomCharacterServices;
use Tilttek\RandomCharacterBundle\Infrastructure\Http\CharacterController;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\CachedRules;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\RuleFiles;
use Tilttek\RandomCharacterBundle\Infrastructure\Twig\Components\RollComponent;
use Tilttek\RandomCharacterBundle\Infrastructure\View\CharacterPresenter;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RandomCharacterBundle\TilttekRandomCharacterBundle;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

#[CoversClass(RandomCharacterServices::class)]
#[CoversClass(TilttekRandomCharacterBundle::class)]
final class TilttekRandomCharacterBundleTest extends TestCase
{
    public function testTheServicesWithoutAnyOption(): void
    {
        $container = $this->load([]);

        self::assertSame('tilttek_random_character', $this->extension()->getAlias());
        self::assertSame([null, '%kernel.project_dir%/config/characters'], $container->getDefinition(RuleFiles::class)->getArguments());
        self::assertTrue($container->getDefinition(CachedRules::class)->hasTag('kernel.cache_warmer'));
        self::assertTrue($container->getDefinition(RulesCatalogue::class)->isLazy());
        self::assertTrue($container->getDefinition(CheckCommand::class)->hasTag('console.command'));
        self::assertTrue($container->getDefinition(RollComponent::class)->isAutoconfigured());

        foreach ([RulesCatalogue::class, CharacterRoller::class, CharacterController::class] as $public) {
            self::assertTrue($container->getDefinition($public)->isPublic(), $public);
        }

        self::assertEquals([new Reference(Systems::class, ContainerInterface::NULL_ON_INVALID_REFERENCE)], $container->getDefinition(RandomCharacterServices::SYSTEMS)->getArguments());
        self::assertEquals([new Reference(CharacterSheets::class)], $container->getDefinition(SheetFiller::class)->getArguments());
        self::assertFalse($container->getDefinition(CharacterController::class)->getArgument(0));
        self::assertSame(['base.html.twig', null, null, null], \array_slice($container->getDefinition(CharacterController::class)->getArguments(), 7, 4));
        self::assertSame('en', $container->getDefinition(CharacterPresenter::class)->getArgument(4));
    }

    public function testTheServicesReachEachOther(): void
    {
        $container = $this->load([]);
        $arguments = static fn (string $id): array => $container->getDefinition($id)->getArguments();
        $logger = new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE);

        self::assertEquals([new Reference(RuleFiles::class), '%kernel.cache_dir%', '%kernel.debug%'], $arguments(CachedRules::class));
        self::assertEquals([new Reference(CachedRules::class), 'catalogue'], $container->getDefinition(RulesCatalogue::class)->getFactory());
        self::assertSame([RandomCharacterServices::class, 'systems'], $container->getDefinition(RandomCharacterServices::SYSTEMS)->getFactory());
        self::assertSame([RandomCharacterServices::class, 'roller'], $container->getDefinition(CharacterRoller::class)->getFactory());
        self::assertEquals([new Reference('event_dispatcher'), $logger], $arguments(DispatchedRolls::class));
        self::assertEquals([new Reference(RuleFiles::class), new Reference(CharacterRoller::class)], $arguments(CheckCommand::class));
        self::assertEquals([new Reference('translator')], $arguments(Labels::class));
    }

    public function testOnlyTheRollerOfTheButtonTellsTheObservers(): void
    {
        $container = $this->load([]);

        self::assertEquals(new Reference(DispatchedRolls::class), $container->getDefinition(CharacterRoller::class)->getArgument(3));
        self::assertNull($container->getDefinition(RandomCharacterServices::REPLAY)->getArgument(3));
    }

    public function testTheServicesOfTheApplication(): void
    {
        $container = $this->load([
            'rules' => ['/rules'], 'systems' => 'app.systems', 'tables_locale' => 'fr', 'character_taker' => 'app.taker',
            'rate_limiter' => 'limiter.app', 'pages' => ['enabled' => true, 'layout' => 'app.html.twig'],
        ]);

        self::assertSame(['/rules'], $container->getDefinition(RuleFiles::class)->getArgument(0));
        self::assertEquals([new Reference('app.systems')], $container->getDefinition(RandomCharacterServices::SYSTEMS)->getArguments());
        self::assertSame('fr', $container->getDefinition(CharacterPresenter::class)->getArgument(4));
        self::assertTrue($container->getDefinition(CharacterController::class)->getArgument(0));
        self::assertTrue($container->getDefinition(RollComponent::class)->getArgument(0));
        self::assertEquals(
            ['app.html.twig', new Reference('limiter.app'), new Reference('app.taker'), new Reference('security.csrf.token_manager')],
            \array_slice($container->getDefinition(CharacterController::class)->getArguments(), 7, 4),
        );
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>, bool}>
     */
    public static function takers(): iterable
    {
        yield 'no configuration' => [[], false];
        yield 'none named' => [[['rate_limiter' => 'limiter.app']], false];
        yield 'one named' => [[['character_taker' => 'app.taker'], ['tables_locale' => 'fr']], true];
        yield 'one taken away by a later file' => [[['character_taker' => 'app.taker'], ['character_taker' => null]], false];
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    #[DataProvider('takers')]
    public function testTheTokenOfTheSheetIsStatelessWhenThereIsATaker(array $configs, bool $stateless): void
    {
        $extension = $this->extension();
        self::assertInstanceOf(PrependExtensionInterface::class, $extension);
        $container = new ContainerBuilder();
        $container->registerExtension($extension);

        $framework = self::createStub(ExtensionInterface::class);
        $framework->method('getAlias')->willReturn('framework');

        foreach ($configs as $config) {
            $container->loadFromExtension('tilttek_random_character', $config);
        }

        $extension->prepend($container);
        self::assertSame(['tilttek_random_character'], array_keys($container->getExtensions()));

        $container->registerExtension($framework);
        $extension->prepend($container);
        self::assertSame($stateless ? [['csrf_protection' => ['stateless_token_ids' => ['tilttek_random_character']]]] : [], $container->getExtensionConfig('framework'));
    }

    public function testWithoutSystemsThereAreNone(): void
    {
        $systems = new Systems();

        self::assertSame([], RandomCharacterServices::systems(null)->all());
        self::assertSame($systems, RandomCharacterServices::systems($systems));
    }

    public function testTheRollerHasTheDiceOfTheApplicationAndTellsTheObserver(): void
    {
        $observer = $this->createMock(CharacterObserver::class);
        $observer->expects(self::once())->method('notify')->with(new CharacterRolled('a', 'lanterns', true));
        $systems = new Systems(new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), new Provenance('Test', Licence::Owned)));
        $generator = new Generator(new Reader()->catalog(['test' => ['generators' => ['names' => ['templates' => 'Wren']]]]));
        $rules = new CreationRules('a', 'lanterns', fields: [Field::rolled('age', '3d6')]);

        self::assertIsInt(RandomCharacterServices::roller($systems, $generator, observer: $observer)->roll($rules, 'seed')->field('age'));

        // Limits of its own refuse the same roll, and a roll that fails is not told.
        $limited = RandomCharacterServices::roller($systems, $generator, new DiceRoller(new Limits(dice: 1)), $observer);
        $this->expectException(RollFailed::class);
        $limited->roll($rules, 'seed');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'an empty path' => [['rules' => ['']], '"tilttek_random_character.rules.0"'];
        yield 'no layout' => [['pages' => ['layout' => '']], '"tilttek_random_character.pages.layout"'];
        yield 'no language' => [['tables_locale' => ''], '"tilttek_random_character.tables_locale"'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refused')]
    public function testAConfigurationThatCannotWorkIsRefused(array $config, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains($message);

        $this->load($config);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $this->extension()->load([$config], $container);

        return $container;
    }

    private function extension(): ExtensionInterface
    {
        $extension = new TilttekRandomCharacterBundle()->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        return $extension;
    }
}
