<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Unit\Fixture;

use GdImage;
use LogicException;

/**
 * Images drawn for the tests, and the pixels of a PNG read back.
 */
final class Images
{
    /**
     * An image whose left half is red and right half blue, in the format asked.
     */
    public static function halves(int $width, int $height, string $format = 'png'): string
    {
        $image = self::canvas($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height - 1, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, (int) imagecolorallocate($image, 0, 0, 255));

        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image),
            'gif' => imagegif($image),
            'webp' => imagewebp($image),
            'bmp' => imagebmp($image),
            default => imagepng($image),
        };

        return (string) ob_get_clean();
    }

    public static function canvas(int $width, int $height): GdImage
    {
        $image = $width > 0 && $height > 0 ? imagecreatetruecolor($width, $height) : false;

        if (false === $image) {
            throw new LogicException('The canvas is not made.');
        }

        return $image;
    }

    public static function read(string $png): GdImage
    {
        $image = imagecreatefromstring($png);
        \assert($image instanceof GdImage);

        return $image;
    }

    /**
     * The red, green, blue and alpha of a pixel, alpha 0 opaque to 127 transparent.
     *
     * @return array{int, int, int, int}
     */
    public static function pixel(GdImage $image, int $x, int $y): array
    {
        $colour = imagecolorsforindex($image, (int) imagecolorat($image, $x, $y));

        return [$colour['red'], $colour['green'], $colour['blue'], $colour['alpha']];
    }
}
