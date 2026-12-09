<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Shape;
use Tilttek\TokenMaker\Template;

#[CoversClass(Template::class)]
final class TemplateTest extends TestCase
{
    public function testATemplateHasDefaults(): void
    {
        $template = new Template('Goblin');

        self::assertSame(['Goblin', Shape::Circle, null, 1, []], [$template->name, $template->shape, $template->ring, $template->squares, $template->images]);
        self::assertNull($template->pick(new Randomizer(new Mt19937(1))));
    }

    public function testATokenCoversItsSquaresOfTheMap(): void
    {
        self::assertSame(140, new Template('Ogre', squares: 2)->side(70));
        self::assertSame(16, new Template('Rat')->side(16));
        self::assertSame(2_048, new Template('Dragon', squares: 4)->side(512));
    }

    public function testASquareOutOfItsBoundsIsRefused(): void
    {
        foreach ([15, 513] as $pixels) {
            try {
                new Template('Goblin')->side($pixels);
                self::fail('A square of '.$pixels.' pixels was taken.');
            } catch (InvalidToken $refused) {
                self::assertSame('A square of the map is 16 to 512 pixels, not '.$pixels.'.', $refused->getMessage());
            }
        }
    }

    public function testTheLayoutFollowsTheShapeAndTheRing(): void
    {
        $layout = new Template('Ogre', Shape::Square, new Ring(Colour::fromHex('#ff0000'), 10), 2)->layout(50);

        self::assertSame([100, Shape::Square, 10], [$layout->side, $layout->shape, $layout->ringWidth]);
        self::assertSame(0, new Template('Rat')->layout(20)->ringWidth);
    }

    public function testEveryImageOfTheSetIsDrawn(): void
    {
        $images = ['goblin-1.png', 'goblin-2.png', 'goblin-3.png'];
        $template = new Template('Goblin', images: $images);
        $randomizer = new Randomizer(new Mt19937(42));
        $drawn = [];

        for ($i = 0; $i < 60; ++$i) {
            $drawn[(string) $template->pick($randomizer)] = true;
        }

        ksort($drawn);
        self::assertSame($images, array_keys($drawn));
        self::assertSame('only.png', new Template('One', images: ['only.png'])->pick($randomizer));
    }

    /**
     * @return iterable<string, array{string, int, list<string>, string}>
     */
    public static function refusals(): iterable
    {
        yield 'empty name' => ['', 1, [], 'A template is named by 1 to 100 bytes of text without control characters, not "".'];
        yield 'blank name' => ['  ', 1, [], 'A template is named by 1 to 100 bytes of text without control characters, not "  ".'];
        yield 'long name' => [str_repeat('a', 101), 1, [], 'A template is named by 1 to 100 bytes'];
        yield 'control in name' => ["Gob\nlin", 1, [], 'without control characters, not "Gob\nlin".'];
        yield 'name not UTF-8' => ["Gob\xFF", 1, [], 'without control characters'];
        yield 'no square' => ['Goblin', 0, [], 'A token covers 1 to 4 squares a side, not 0.'];
        yield 'too many squares' => ['Goblin', 5, [], 'A token covers 1 to 4 squares a side, not 5.'];
        yield 'too many images' => ['Goblin', 1, array_map(static fn (int $i): string => 'i'.$i, range(0, 100)), 'A template draws from at most 100 images, not 101.'];
        yield 'empty image' => ['Goblin', 1, [''], 'An image is referred to by 1 to 255 bytes of text without control characters, not "".'];
        yield 'long image' => ['Goblin', 1, [str_repeat('a', 256)], 'An image is referred to by 1 to 255 bytes'];
        yield 'image not UTF-8' => ['Goblin', 1, ["a\xFF"], 'An image is referred to by 1 to 255 bytes'];
        yield 'control in image' => ['Goblin', 1, ["a\tb"], 'An image is referred to by 1 to 255 bytes'];
        yield 'image twice' => ['Goblin', 1, ['a.png', 'b.png', 'a.png'], 'Template "Goblin" draws image "a.png" twice.'];
    }

    /**
     * @param list<string> $images
     */
    #[DataProvider('refusals')]
    public function testATemplateOutOfItsBoundsIsRefused(string $name, int $squares, array $images, string $message): void
    {
        $this->expectException(InvalidToken::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Template($name, squares: $squares, images: $images);
    }

    public function testTheBoundsThemselvesAreTaken(): void
    {
        $images = array_map(static fn (int $i): string => 'i'.$i, range(1, 100));
        $images[0] = str_repeat('a', 255);
        $template = new Template(str_repeat('é', 50), squares: 4, images: $images);

        self::assertCount(100, $template->images);
        self::assertSame(4, $template->squares);
        self::assertSame(' Gobelin ', new Template(' Gobelin ')->name);
    }
}
