<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Translator;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Field;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Infrastructure\Twig\Components\RollComponent;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Wording;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

#[CoversClass(RollComponent::class)]
#[UsesClass(Labels::class)]
#[UsesClass(Wording::class)]
final class RollComponentTest extends TestCase
{
    public function testTheRulesAreOfferedUnderTheNameOfTheirSystem(): void
    {
        $roll = $this->component('fr');

        // A system the application does not give keeps its key.
        self::assertSame([
            'Lanternes' => [['key' => 'lanterns.wanderer', 'label' => 'Lanterns wanderer'], ['key' => 'lanterns.keeper', 'label' => 'Lanterns keeper']],
            'moon' => [['key' => 'moon.walker', 'label' => 'Moon walker']],
        ], $roll->choices());
        self::assertNull($roll->only());
    }

    public function testALocaleTheSystemsDoNotWriteStillOffersTheRules(): void
    {
        self::assertSame(['灯笼', 'moon'], array_keys($this->component('zh_Hans')->choices()));
        self::assertSame(['Lanternes', 'moon'], array_keys($this->component('fr-CA')->choices()));
    }

    public function testOneSetOfRulesLeavesNoChoice(): void
    {
        $roll = $this->component('en');
        $roll->rules = 'lanterns.keeper';

        self::assertSame('lanterns.keeper', $roll->only());
        self::assertSame(['Lanterns' => [['key' => 'lanterns.keeper', 'label' => 'Lanterns keeper']]], $roll->choices());
    }

    public function testTheOnlyRulesOfTheApplicationLeaveNoChoice(): void
    {
        $translator = new Translator('en');
        $roll = new RollComponent(true, new RulesCatalogue(new CreationRules('lanterns.keeper', 'lanterns', fields: [Field::rolled('age', '1d6')])), new Systems(), new Labels($translator), $translator);

        self::assertSame('lanterns.keeper', $roll->only());
    }

    public function testNothingIsOfferedForUnknownRulesOrWhileThePagesAreOff(): void
    {
        $unknown = $this->component('en');
        $unknown->rules = 'lanterns.nobody';

        $off = $this->component('en', false);

        self::assertSame([[], null], [$unknown->choices(), $unknown->only()]);
        self::assertSame([[], null], [$off->choices(), $off->only()]);
    }

    private function component(string $locale, bool $enabled = true): RollComponent
    {
        $rules = static fn (string $key, string $system): CreationRules => new CreationRules($key, $system, fields: [Field::rolled('age', '1d6')]);
        $translator = new Translator($locale);

        return new RollComponent(
            $enabled,
            new RulesCatalogue($rules('lanterns.wanderer', 'lanterns'), $rules('moon.walker', 'moon'), $rules('lanterns.keeper', 'lanterns')),
            new Systems(new GameSystem('lanterns', new Translations(['en' => 'Lanterns', 'fr' => 'Lanternes', 'zh' => '灯笼']), new Provenance('Test', Licence::Owned))),
            new Labels($translator),
            $translator,
        );
    }
}
