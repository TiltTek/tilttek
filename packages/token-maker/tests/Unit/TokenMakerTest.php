<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Crop;
use Tilttek\TokenMaker\Dimensions;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Exception\UnreadableImage;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Shape;
use Tilttek\TokenMaker\Template;
use Tilttek\TokenMaker\Tests\Unit\Fixture\Images;
use Tilttek\TokenMaker\TokenMaker;

#[CoversClass(TokenMaker::class)]
final class TokenMakerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function formats(): iterable
    {
        yield 'PNG' => ['png'];
        yield 'JPEG' => ['jpeg'];
        yield 'GIF' => ['gif'];
        yield 'WebP' => ['webp'];
    }

    #[DataProvider('formats')]
    public function testTheDimensionsAreReadFromTheHeader(string $format): void
    {
        $dimensions = new TokenMaker()->dimensions(Images::halves(30, 20, $format));

        self::assertSame([30, 20], [$dimensions->width, $dimensions->height]);
    }

    public function testARoundTokenIsCutRingedAndExportedAtItsSize(): void
    {
        $image = Images::halves(200, 100);
        $crop = Crop::centred(new Dimensions(200, 100));
        $template = new Template('Knight', ring: new Ring(Colour::fromHex('#00ff00'), 10));
        $png = new TokenMaker()->make($image, $crop, $template, 50);
        $token = Images::read($png);

        self::assertSame("\x89PNG", substr($png, 0, 4));
        self::assertSame([50, 50], [imagesx($token), imagesy($token)]);
        self::assertSame([0, 0, 0, 127], Images::pixel($token, 0, 0), 'the corners are transparent');
        self::assertSame(127, Images::pixel($token, 49, 49)[3]);
        self::assertSame([0, 255, 0, 0], Images::pixel($token, 25, 1), 'the ring');
        self::assertSame([0, 255, 0, 0], Images::pixel($token, 1, 25));
        self::assertSame([255, 0, 0, 0], Images::pixel($token, 10, 25), 'the left of the art');
        self::assertSame([0, 0, 255, 0], Images::pixel($token, 40, 25), 'the right of the art');
    }

    public function testAMirroredCropFacesTheOtherWay(): void
    {
        $image = Images::halves(100, 100);
        $crop = Crop::centred(new Dimensions(100, 100))->flipped();
        $token = Images::read(new TokenMaker()->make($image, $crop, new Template('Archer', Shape::Square, squares: 2), 16));

        self::assertSame([32, 32], [imagesx($token), imagesy($token)]);
        self::assertSame([0, 0, 255, 0], Images::pixel($token, 0, 0), 'a square token keeps its corners');
        self::assertSame([255, 0, 0, 0], Images::pixel($token, 31, 31));
    }

    public function testTheCropChoosesThePartOfTheImage(): void
    {
        $image = Images::halves(100, 50);
        $token = Images::read(new TokenMaker()->make($image, new Crop(60, 10, 30, new Dimensions(100, 50)), new Template('Mage', Shape::Square), 16));

        self::assertSame([0, 0, 255, 0], Images::pixel($token, 0, 0));
        self::assertSame([0, 0, 255, 0], Images::pixel($token, 15, 15));
    }

    public function testATransparentImageStaysTransparent(): void
    {
        $source = Images::canvas(20, 20);
        imagealphablending($source, false);
        imagesavealpha($source, true);
        imagefilledrectangle($source, 0, 0, 19, 19, (int) imagecolorallocatealpha($source, 0, 0, 0, 127));
        ob_start();
        imagepng($source);
        $image = (string) ob_get_clean();

        $token = Images::read(new TokenMaker()->make($image, Crop::centred(new Dimensions(20, 20)), new Template('Ghost', Shape::Square), 16));

        self::assertSame(127, Images::pixel($token, 8, 8)[3]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadable(): iterable
    {
        yield 'empty' => ['', 'An image is 1 to 20971520 bytes, not 0.'];
        yield 'too heavy' => [str_repeat('a', 20_971_521), 'An image is 1 to 20971520 bytes, not 20971521.'];
        yield 'the heaviest' => [str_repeat('a', 20_971_520), 'An image is a PNG, a JPEG, a GIF or a WebP.'];
        yield 'not an image' => ['hello', 'An image is a PNG, a JPEG, a GIF or a WebP.'];
        yield 'a BMP' => [Images::halves(4, 4, 'bmp'), 'An image is a PNG, a JPEG, a GIF or a WebP.'];
    }

    #[DataProvider('unreadable')]
    public function testAnImageNotReadIsRefused(string $image, string $message): void
    {
        $this->expectException(UnreadableImage::class);
        $this->expectExceptionMessageIsOrContains($message);

        new TokenMaker()->dimensions($image);
    }

    public function testTheLargestImageIsMeasuredWithoutBeingDecoded(): void
    {
        self::assertSame(20_971_520, TokenMaker::MAX_BYTES);

        $header = substr(Images::halves(1, 1), 0, 33);
        $wide = substr_replace($header, pack('NN', 8_193, 1), 16, 8);

        try {
            new TokenMaker()->dimensions($wide);
            self::fail('An image of 8 193 pixels was measured.');
        } catch (UnreadableImage $unreadableImage) {
            self::assertSame('An image is 1 to 8192 pixels a side, not 8193 by 1.', $unreadableImage->getMessage());
            self::assertInstanceOf(InvalidToken::class, $unreadableImage->getPrevious());
        }
    }

    public function testAnImageOtherThanTheOneFramedIsRefused(): void
    {
        $this->expectException(UnreadableImage::class);
        $this->expectExceptionMessageIsOrContains('The crop was framed in an image of 100 by 50, not 100 by 51.');

        new TokenMaker()->make(Images::halves(100, 51), Crop::centred(new Dimensions(100, 50)), new Template('Rat'), 16);
    }

    public function testAnImageOfTheSameWidthButAnotherHeightIsRefused(): void
    {
        $this->expectException(UnreadableImage::class);
        $this->expectExceptionMessageIsOrContains('The crop was framed in an image of 101 by 50, not 100 by 50.');

        new TokenMaker()->make(Images::halves(100, 50), Crop::centred(new Dimensions(101, 50)), new Template('Rat'), 16);
    }

    public function testADamagedImageIsRefused(): void
    {
        $png = Images::halves(40, 40);
        $damaged = substr($png, 0, 40);

        $this->expectException(UnreadableImage::class);
        $this->expectExceptionMessageIsOrContains('The image is damaged.');

        new TokenMaker()->make($damaged, Crop::centred(new Dimensions(40, 40)), new Template('Rat'), 16);
    }

    public function testASquareOutOfItsBoundsIsRefusedBeforeTheImageIsRead(): void
    {
        $this->expectException(InvalidToken::class);

        new TokenMaker()->make('', Crop::centred(new Dimensions(10, 10)), new Template('Rat'), 8);
    }
}
