<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Shape;
use Tilttek\TokenMaker\Template;
use Tilttek\TokenMaker\TemplateCodec;

#[CoversClass(TemplateCodec::class)]
final class TemplateCodecTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function stored(): array
    {
        return [
            'version' => 1,
            'name' => 'Goblin',
            'shape' => 'square',
            'ring' => ['colour' => '#cc2200', 'percent' => 8],
            'squares' => 2,
            'images' => ['goblin-1.png', 'goblin-2.png'],
        ];
    }

    public function testATemplateIsWrittenAndReadBack(): void
    {
        $codec = new TemplateCodec();
        $template = $codec->fromArray(self::stored());

        self::assertSame(['Goblin', Shape::Square, '#cc2200', 8, 2, ['goblin-1.png', 'goblin-2.png']], [$template->name, $template->shape, $template->ring?->colour->hex(), $template->ring?->percent, $template->squares, $template->images]);
        self::assertSame(self::stored(), $codec->toArray($template));

        $plain = new Template('Rat');
        self::assertSame(['version' => 1, 'name' => 'Rat', 'shape' => 'circle', 'ring' => null, 'squares' => 1, 'images' => []], $codec->toArray($plain));
        self::assertNull($codec->fromArray($codec->toArray($plain))->ring);
        self::assertSame('#00ff00', $codec->fromArray($codec->toArray(new Template('Elf', ring: new Ring(Colour::fromHex('#00FF00')))))->ring?->colour->hex());
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function refusals(): iterable
    {
        $stored = self::stored();

        $missing = $stored;
        unset($missing['images']);
        yield 'missing key' => [$missing, 'template: key "images" is missing.'];
        yield 'unknown key' => [$stored + ['art' => 'x'], 'template: key "art" is not read.'];
        yield 'unknown index' => [$stored + [7 => 'x'], 'template: key "7" is not read.'];
        yield 'other version' => [['version' => 2] + $stored, 'template.version: version 1 is read, not 2.'];
        yield 'version as text' => [['version' => '1'] + $stored, 'template.version: version 1 is read, not string.'];
        yield 'name not a text' => [['name' => 3] + $stored, 'template.name: a text is expected.'];
        yield 'unknown shape' => [['shape' => 'hexagon'] + $stored, 'template.shape: "circle" or "square" is expected.'];
        yield 'shape not a text' => [['shape' => 1] + $stored, 'template.shape: "circle" or "square" is expected.'];
        yield 'squares not a number' => [['squares' => '2'] + $stored, 'template.squares: a whole number is expected.'];
        yield 'images not a list' => [['images' => ['a' => 'x.png']] + $stored, 'template.images: a list is expected.'];
        yield 'images a text' => [['images' => 'x.png'] + $stored, 'template.images: a list is expected.'];
        yield 'image not a text' => [['images' => ['x.png', 4]] + $stored, 'template.images[1]: a text is expected.'];
        yield 'ring a text' => [['ring' => '#ff0000'] + $stored, 'template.ring: an object or null is expected.'];
        yield 'ring missing a key' => [['ring' => ['colour' => '#ff0000']] + $stored, 'template.ring: key "percent" is missing.'];
        yield 'ring with an unknown key' => [['ring' => ['colour' => '#ff0000', 'percent' => 5, 'glow' => true]] + $stored, 'template.ring: key "glow" is not read.'];
        yield 'colour not a text' => [['ring' => ['colour' => 255, 'percent' => 5]] + $stored, 'template.ring.colour: a text is expected.'];
        yield 'percent not a number' => [['ring' => ['colour' => '#ff0000', 'percent' => 5.0]] + $stored, 'template.ring.percent: a whole number is expected.'];
        yield 'bad colour' => [['ring' => ['colour' => 'red', 'percent' => 5]] + $stored, 'template.ring: A colour is written "#rrggbb", not "red".'];
        yield 'bad percent' => [['ring' => ['colour' => '#ff0000', 'percent' => 50]] + $stored, 'template.ring: A ring is 1 to 20 percent of the side of the token, not 50.'];
        yield 'bad template' => [['squares' => 9] + $stored, 'template: A token covers 1 to 4 squares a side, not 9.'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[DataProvider('refusals')]
    public function testAStoredFormOutOfItsShapeIsRefusedAtItsPlace(array $data, string $message): void
    {
        $this->expectException(InvalidToken::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TemplateCodec()->fromArray($data);
    }

    public function testTheMessageOfARefusalIsExact(): void
    {
        try {
            new TemplateCodec()->fromArray(['version' => 1.5] + self::stored());
            self::fail('A version 1.5 was read.');
        } catch (InvalidToken $invalidToken) {
            self::assertSame('template.version: version 1 is read, not float.', $invalidToken->getMessage());
        }
    }
}
