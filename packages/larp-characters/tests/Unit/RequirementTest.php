<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\CharacterCodec;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Requirement;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SetAside;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\TemplateCodec;

#[CoversClass(Requirement::class)]
#[CoversClass(SheetTemplate::class)]
#[CoversClass(Character::class)]
#[CoversClass(CharacterCodec::class)]
#[CoversClass(TemplateCodec::class)]
final class RequirementTest extends TestCase
{
    private const string FIREBALL = 'Field "spells" holds "Fireball" only with one of these in field "class": Mage, Sorcerer.';

    private const string INFERNO = 'Field "spells" holds "Inferno" only with one of these in field "spells": Fireball.';

    private const string ORDER = 'Field "order" holds "Ember" only with one of these in field "spells": Inferno, Fireball.';

    public function testAChoiceIsWrittenOnlyWithTheOneItRequires(): void
    {
        $character = $this->template()->character('aldric', 'Aldric');

        $this->fails(static fn (): Character => $character->with('spells', ['Fireball']), InvalidLarpCharacters::class, self::FIREBALL);
        $this->fails(static fn (): Character => $character->with('class', 'Fighter')->with('spells', ['Fireball']), InvalidLarpCharacters::class, self::FIREBALL);
        self::assertSame(['spells' => ['Light']], $character->with('spells', ['Light'])->values());

        foreach (['Mage', 'Sorcerer'] as $class) {
            self::assertSame(['Light', 'Fireball'], $character->with('class', $class)->with('spells', ['Fireball', 'Light'])->value('spells'));
        }

        $this->fails(static fn (): Character => $character->with('class', 'Mage')->with('spells', ['Inferno']), InvalidLarpCharacters::class, self::INFERNO);
        self::assertSame(['Fireball', 'Inferno'], $character->with('class', 'Mage')->with('spells', ['Inferno', 'Fireball'])->value('spells'));
    }

    public function testAChoiceAnotherRequiresIsNeitherChangedNorTakenAway(): void
    {
        $mage = $this->template()->character('aldric', 'Aldric')->with('class', 'Mage')->with('spells', ['Fireball']);

        $this->fails(static fn (): Character => $mage->with('class', 'Fighter'), InvalidLarpCharacters::class, self::FIREBALL);
        $this->fails(static fn (): Character => $mage->without('class'), InvalidLarpCharacters::class, self::FIREBALL);
        self::assertSame('Sorcerer', $mage->with('class', 'Sorcerer')->value('class'));
        self::assertSame([], $mage->without('spells')->without('class')->values());
        self::assertSame('Aldric the Grey', $mage->withName('Aldric the Grey')->name);
    }

    public function testValuesThatRequireOneAnotherAreSetTogetherInAnyOrder(): void
    {
        $character = $this->template()->character('aldric', 'Aldric')->with('note', 'Kept');

        self::assertSame(
            ['class' => 'Mage', 'spells' => ['Fireball'], 'note' => 'Kept'],
            $character->withValues(['spells' => ['Fireball'], 'class' => 'Mage'])->values(),
        );
        self::assertSame($character->values(), $character->withValues([])->values());
        $this->fails(static fn (): Character => $character->withValues(['class' => 'Mage', 'none' => 1]), UnknownField::class, 'The sheet template of "passes" declares no field "none".');
        $this->fails(static fn (): Character => $character->withValues(['class' => 'Mage', 'spells' => 'Light']), InvalidLarpCharacters::class, 'Field "spells" holds a list of its options, each once, at least one.');
    }

    public function testAFieldKeyMayBeANumber(): void
    {
        $template = SheetTemplate::of('passes', 1, Section::of('s', 'S', Field::number('7', 'Seven')));

        self::assertSame(3, $template->character('aldric', 'Aldric')->withValues(['7' => 3])->value('7'));
    }

    public function testAMoveToAnotherTemplateSetsAsideWhatIsNoLongerAllowed(): void
    {
        $template = $this->template();
        $values = ['order' => 'Ember', 'gone' => 1, 'spells' => ['Inferno', 'Fireball'], 'class' => 'Fighter', 'note' => 'Kept'];

        $rebase = $template->rebase('aldric', 'Aldric', null, $values);

        self::assertSame(['class' => 'Fighter', 'note' => 'Kept'], $rebase->character->values());
        self::assertEquals([
            new SetAside('order', 'Ember', self::ORDER),
            new SetAside('gone', 1, 'The sheet template of "passes" declares no field "gone".'),
            new SetAside('spells', ['Inferno', 'Fireball'], self::FIREBALL),
        ], $rebase->setAside);
        self::assertTrue($template->rebase('aldric', 'Aldric', null, [...$values, 'class' => 'Mage', 'gone' => 1])->character->isComplete());
        self::assertTrue($template->rebase('aldric', 'Aldric', null, ['spells' => ['Fireball'], 'class' => 'Mage'])->isLossless());
    }

    public function testAStoredCharacterReadsBackInAnyOrderAndIsCheckedWhole(): void
    {
        $codec = new CharacterCodec();
        $template = $this->template();
        $form = $codec->toArray($template->character('aldric', 'Aldric')->withValues(['class' => 'Mage', 'spells' => ['Fireball']]));

        self::assertSame($form, $codec->toArray($codec->fromArray([...$form, 'values' => ['spells' => ['Fireball'], 'class' => 'Mage']], $template)));
        $this->fails(static fn (): Character => $codec->fromArray([...$form, 'values' => ['spells' => ['Fireball']]], $template), InvalidLarpCharacters::class, 'values: '.self::FIREBALL);
        $this->fails(static fn (): Character => $codec->fromArray([...$form, 'values' => ['class' => 'Monk']], $template), InvalidLarpCharacters::class, 'values.class: Field "class" holds one of its options.');
    }

    public function testATemplateKeepsItsRequirementsInItsStoredForm(): void
    {
        $codec = new TemplateCodec();
        $form = $codec->toArray($this->template());

        self::assertSame([
            ['field' => 'spells', 'option' => 'Fireball', 'needs' => 'class', 'options' => ['Mage', 'Sorcerer']],
            ['field' => 'spells', 'option' => 'Inferno', 'needs' => 'spells', 'options' => ['Fireball']],
            ['field' => 'order', 'option' => 'Ember', 'needs' => 'spells', 'options' => ['Inferno', 'Fireball']],
        ], $form['requirements'] ?? null);
        self::assertEquals($this->template(), $codec->fromArray($form));
        self::assertArrayNotHasKey('requirements', $codec->toArray($this->template()->withRequirements()));
        self::assertSame([], $codec->fromArray([...$form, 'requirements' => []])->requirements);
    }

    #[DataProvider('refusedForms')]
    public function testAStoredRequirementOutOfItsShapeIsRefusedWithItsPlace(mixed $requirements, string $message): void
    {
        $form = [...new TemplateCodec()->toArray($this->template()), 'requirements' => $requirements];

        $this->fails(static fn (): SheetTemplate => new TemplateCodec()->fromArray($form), InvalidLarpCharacters::class, $message);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function refusedForms(): iterable
    {
        $valid = ['field' => 'spells', 'option' => 'Fireball', 'needs' => 'class', 'options' => ['Mage']];

        yield 'not a list' => ['x', 'requirements: a list.'];
        yield 'not a map' => [['x'], 'requirements[0]: a map.'];
        yield 'keys' => [[['field' => 'spells']], 'requirements[0]: the keys are field, option, needs, options; missing option, needs, options.'];
        yield 'field' => [[$valid, [...$valid, 'field' => 1]], 'requirements[1].field: a text.'];
        yield 'option' => [[[...$valid, 'option' => 1]], 'requirements[0].option: a text.'];
        yield 'needs' => [[[...$valid, 'needs' => 1]], 'requirements[0].needs: a text.'];
        yield 'options' => [[[...$valid, 'options' => ['Mage', 1]]], 'requirements[0].options[1]: a text.'];
        yield 'no options' => [[[...$valid, 'options' => []]], 'requirements[0]: The requirement of option "Fireball" of field "spells" names at least one option.'];
        yield 'unknown field' => [[[...$valid, 'needs' => 'none']], 'requirements: The sheet template of "passes" declares no field "none".'];
        yield 'unknown option' => [[[...$valid, 'option' => 'Ice']], 'requirements: A requirement names the option "Ice", which field "spells" does not offer.'];
    }

    public function testARequirementNamesOptionsTheFieldsOffer(): void
    {
        $template = $this->template();
        $refused = static fn (Requirement $requirement): Closure => static fn (): SheetTemplate => $template->withRequirements($requirement);

        $this->fails($refused(Requirement::of('spells', 'Ice', 'class', 'Mage')), InvalidLarpCharacters::class, 'A requirement names the option "Ice", which field "spells" does not offer.');
        $this->fails($refused(Requirement::of('spells', 'Light', 'class', 'Mage', 'Monk')), InvalidLarpCharacters::class, 'A requirement names the option "Monk", which field "class" does not offer.');
        $this->fails($refused(Requirement::of('note', 'Kept', 'class', 'Mage')), InvalidLarpCharacters::class, 'A requirement names the option "Kept", which field "note" does not offer.');
        $this->fails($refused(Requirement::of('none', 'x', 'class', 'Mage')), UnknownField::class, 'The sheet template of "passes" declares no field "none".');
        $this->fails($refused(Requirement::of('class', 'Mage', 'class', 'Sorcerer')), InvalidLarpCharacters::class, 'Option "Mage" of field "class" requires an option of another field, or another option of a field of some choices.');
        $this->fails($refused(Requirement::of('spells', 'Light', 'spells', 'Fireball', 'Light')), InvalidLarpCharacters::class, 'Option "Light" of field "spells" requires an option of another field, or another option of a field of some choices.');
        $named = Requirement::of('spells', 'Light', 'class', 'Mage');
        self::assertSame([$named], $template->withRequirements(...['first' => $named])->requirements);
        self::assertSame(['Mage', 'Sorcerer'], Requirement::of('spells', 'Light', 'class', 'Mage', 'Mage', 'Sorcerer')->options);
    }

    public function testATemplateHoldsAThousandRequirements(): void
    {
        $requirement = Requirement::of('spells', 'Fireball', 'class', 'Mage');

        self::assertCount(1_000, $this->template()->withRequirements(...array_fill(0, 1_000, $requirement))->requirements);
        $this->fails(fn (): SheetTemplate => $this->template()->withRequirements(...array_fill(0, 1_001, $requirement)), InvalidLarpCharacters::class, 'A sheet template holds 1000 requirements at most.');
    }

    private function template(): SheetTemplate
    {
        return SheetTemplate::of('passes', 1, Section::of(
            'identity',
            'Identity',
            Field::choice('class', 'Class', ['Fighter', 'Mage', 'Sorcerer']),
            Field::choices('spells', 'Spells', ['Light', 'Fireball', 'Inferno']),
            Field::choice('order', 'Order', ['Ember', 'Frost']),
            Field::text('note', 'Note'),
        ))->withRequirements(
            Requirement::of('spells', 'Fireball', 'class', 'Mage', 'Sorcerer'),
            Requirement::of('spells', 'Inferno', 'spells', 'Fireball'),
            Requirement::of('order', 'Ember', 'spells', 'Inferno', 'Fireball'),
        );
    }

    /**
     * @param Closure(): mixed        $action
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $action, string $class, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertSame([$class, $message], [$throwable::class, $throwable->getMessage()]);

            return;
        }

        self::fail('Expected: '.$message);
    }
}
