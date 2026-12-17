<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Stored;
use Tilttek\LarpCharacters\TemplateCodec;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(TemplateCodec::class)]
#[CoversClass(Stored::class)]
final class TemplateCodecTest extends TestCase
{
    /**
     * @return array<mixed>
     */
    private function stored(): array
    {
        return [
            'version' => 1,
            'game' => 'passes',
            'template' => 4,
            'sections' => [
                ['key' => 'identity', 'title' => 'Identity', 'fields' => [
                    ['key' => 'faction', 'label' => 'Faction', 'type' => 'choice', 'required' => true, 'visibility' => 'player', 'options' => ['North', 'South', 'Free cities']],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => false, 'visibility' => 'player', 'max_length' => 40],
                    ['key' => 'hit-points', 'label' => 'Hit points', 'type' => 'number', 'required' => true, 'visibility' => 'player', 'min' => 1, 'max' => 10],
                    ['key' => 'killable', 'label' => 'May be killed', 'type' => 'yes-no', 'required' => false, 'visibility' => 'player'],
                ]],
                ['key' => 'story', 'title' => 'Story', 'fields' => [
                    ['key' => 'background', 'label' => 'Background', 'type' => 'long-text', 'required' => false, 'visibility' => 'player', 'max_length' => 500],
                    ['key' => 'skills', 'label' => 'Skills', 'type' => 'choices', 'required' => false, 'visibility' => 'player', 'options' => ['Herbalism', 'Lockpicking', 'Sword']],
                    ['key' => 'contacts', 'label' => 'Contacts', 'type' => 'list', 'required' => false, 'visibility' => 'player', 'max_items' => 3, 'max_length' => 30],
                ]],
                ['key' => 'team', 'title' => 'For the team', 'fields' => [
                    ['key' => 'secret', 'label' => 'Secret', 'type' => 'long-text', 'required' => false, 'visibility' => 'team', 'max_length' => 10_000],
                ]],
            ],
        ];
    }

    public function testATemplateIsWrittenAndReadBack(): void
    {
        $codec = new TemplateCodec();

        self::assertSame($this->stored(), $codec->toArray(Passes::template(4)));
        self::assertEquals(Passes::template(4), $codec->fromArray($this->stored()));
    }

    /**
     * @return iterable<string, array{Closure(array<mixed>): array<mixed>, string}>
     */
    public static function refusedForms(): iterable
    {
        yield 'missing key' => [static function (array $data): array {
            unset($data['game']);

            return $data;
        }, 'template: the keys are version, game, template, sections; missing game.'];
        yield 'unknown key' => [static fn (array $data): array => [...$data, 'extra' => 1, 5 => 2], 'template: the keys are version, game, template, sections; unknown extra, 5.'];
        yield 'long unknown key' => [static fn (array $data): array => [...$data, str_repeat('x', 81) => 1], 'template: the keys are version, game, template, sections; unknown '.str_repeat('x', 79).'….'];
        yield 'version' => [static fn (array $data): array => [...$data, 'version' => 2], 'version: the stored form is version 1.'];
        yield 'version as text' => [static fn (array $data): array => [...$data, 'version' => '1'], 'version: the stored form is version 1.'];
        yield 'game not a text' => [static fn (array $data): array => [...$data, 'game' => 1], 'game: a text.'];
        yield 'game refused' => [static fn (array $data): array => [...$data, 'game' => '-'], 'template: A game identifier is'];
        yield 'template not a number' => [static fn (array $data): array => [...$data, 'template' => '4'], 'template: a whole number.'];
        yield 'sections not a list' => [static fn (array $data): array => [...$data, 'sections' => ['a' => []]], 'sections: a list.'];
        yield 'no sections' => [static fn (array $data): array => [...$data, 'sections' => []], 'template: A sheet template holds 1 to 50 sections.'];
        yield 'section not a map' => [static fn (array $data): array => [...$data, 'sections' => ['x']], 'sections[0]: a map.'];
        yield 'section keys' => [static fn (array $data): array => [...$data, 'sections' => [['key' => 's']]], 'sections[0]: the keys are key, title, fields; missing title, fields.'];
        yield 'fields not a list' => [static fn (array $data): array => [...$data, 'sections' => [['key' => 's', 'title' => 'S', 'fields' => 'x']]], 'sections[0].fields: a list.'];
        yield 'section title' => [static fn (array $data): array => [...$data, 'sections' => [['key' => 's', 'title' => 1, 'fields' => []]]], 'sections[0].title: a text.'];
        yield 'section key' => [static fn (array $data): array => [...$data, 'sections' => [['key' => null, 'title' => 'S', 'fields' => []]]], 'sections[0].key: a text.'];
        yield 'empty section' => [static fn (array $data): array => [...$data, 'sections' => [['key' => 's', 'title' => 'S', 'fields' => []]]], 'sections[0]: Section "s" holds at least one field.'];
        yield 'field not a map' => [self::field(1), 'sections[1].fields[0]: a map.'];
        yield 'type missing' => [self::field(['key' => 'k']), 'sections[1].fields[0].type: one of text, long-text, number, choice, choices, yes-no, list.'];
        yield 'type unknown' => [self::field(['type' => 'date']), 'sections[1].fields[0].type: one of'];
        yield 'type not a text' => [self::field(['type' => 3]), 'sections[1].fields[0].type: one of'];
        yield 'keys of the type' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'yes-no', 'required' => false, 'visibility' => 'player', 'max_length' => 3]), 'sections[1].fields[0]: the keys are key, label, type, required, visibility; unknown max_length.'];
        yield 'keys of a number' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'number', 'required' => false, 'visibility' => 'player']), 'sections[1].fields[0]: the keys are key, label, type, required, visibility, min, max; missing min, max.'];
        yield 'visibility' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'yes-no', 'required' => false, 'visibility' => 'all']), 'sections[1].fields[0].visibility: "player" or "team".'];
        yield 'visibility not a text' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'yes-no', 'required' => false, 'visibility' => true]), 'sections[1].fields[0].visibility: "player" or "team".'];
        yield 'required' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'yes-no', 'required' => 1, 'visibility' => 'team']), 'sections[1].fields[0].required: true or false.'];
        yield 'field key' => [self::field(['key' => 1, 'label' => 'K', 'type' => 'yes-no', 'required' => true, 'visibility' => 'team']), 'sections[1].fields[0].key: a text.'];
        yield 'field label' => [self::field(['key' => 'k', 'label' => null, 'type' => 'yes-no', 'required' => true, 'visibility' => 'team']), 'sections[1].fields[0].label: a text.'];
        yield 'field refused' => [self::field(['key' => 'k', 'label' => ' ', 'type' => 'yes-no', 'required' => true, 'visibility' => 'team']), 'sections[1].fields[0]: The label of field "k" is'];
        yield 'text length' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'text', 'required' => true, 'visibility' => 'team', 'max_length' => '3']), 'sections[1].fields[0].max_length: a whole number.'];
        yield 'long text length not a number' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'long-text', 'required' => true, 'visibility' => 'team', 'max_length' => '9']), 'sections[1].fields[0].max_length: a whole number.'];
        yield 'long text length' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'long-text', 'required' => true, 'visibility' => 'team', 'max_length' => 0]), 'sections[1].fields[0]: Field "k" holds texts'];
        yield 'number min' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'number', 'required' => true, 'visibility' => 'team', 'min' => 'a', 'max' => 1]), 'sections[1].fields[0].min: a whole number.'];
        yield 'number max' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'number', 'required' => true, 'visibility' => 'team', 'min' => 1, 'max' => 1.5]), 'sections[1].fields[0].max: a whole number.'];
        yield 'options' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'choice', 'required' => true, 'visibility' => 'team', 'options' => 'A']), 'sections[1].fields[0].options: a list.'];
        yield 'option' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'choices', 'required' => true, 'visibility' => 'team', 'options' => ['A', 2]]), 'sections[1].fields[0].options[1]: a text.'];
        yield 'list items' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'list', 'required' => true, 'visibility' => 'team', 'max_items' => null, 'max_length' => 3]), 'sections[1].fields[0].max_items: a whole number.'];
        yield 'list length' => [self::field(['key' => 'k', 'label' => 'K', 'type' => 'list', 'required' => true, 'visibility' => 'team', 'max_items' => 2, 'max_length' => false]), 'sections[1].fields[0].max_length: a whole number.'];
        yield 'field twice' => [self::field(['key' => 'title', 'label' => 'K', 'type' => 'yes-no', 'required' => true, 'visibility' => 'team']), 'template: The sheet template of "passes" has the field "title" twice.'];
    }

    /**
     * @return Closure(array<mixed>): array<mixed>
     */
    private static function field(mixed $field): Closure
    {
        return static function (array $data) use ($field): array {
            $sections = $data['sections'];
            \assert(\is_array($sections) && \is_array($sections[1]));
            $sections[1]['fields'] = [$field];
            $data['sections'] = $sections;

            return $data;
        };
    }

    /**
     * @param Closure(array<mixed>): array<mixed> $change
     */
    #[DataProvider('refusedForms')]
    public function testAFormOutOfItsShapeIsRefusedWithItsPlace(Closure $change, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TemplateCodec()->fromArray($change($this->stored()));
    }

    public function testTheFieldsOfEveryTypeReadBack(): void
    {
        $codec = new TemplateCodec();
        $data = self::field(['key' => 'k', 'label' => 'K', 'type' => 'list', 'required' => true, 'visibility' => 'team', 'max_items' => 2, 'max_length' => 3])($this->stored());
        $field = $codec->fromArray($data)->field('k');

        self::assertTrue($field->required);
        self::assertSame([2, 3], [$field->maxItems, $field->maxLength]);
        self::assertSame($data, $codec->toArray($codec->fromArray($data)));

        $choices = self::field(['key' => 'k', 'label' => 'K', 'type' => 'choices', 'required' => false, 'visibility' => 'player', 'options' => ['A', 'B']])($this->stored());
        self::assertSame($choices, $codec->toArray($codec->fromArray($choices)));

        $text = self::field(['key' => 'k', 'label' => 'K', 'type' => 'text', 'required' => false, 'visibility' => 'team', 'max_length' => 7])($this->stored());
        self::assertSame($text, $codec->toArray($codec->fromArray($text)));
    }
}
