<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

use GdImage;
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\Exception\UnreadableImage;

/**
 * Makes the PNG of a token from the bytes of an image, a crop and a template, with the GD extension: the square
 * cropped is scaled to the side of the token, mirrored when the crop says so, cut to the shape of the template and
 * framed by its ring. The image is measured before it is decoded, so that an image too large is refused without being
 * held in memory. Stateless: one maker serves every request of a worker.
 */
final readonly class TokenMaker
{
    public const int MAX_BYTES = 20_971_520;

    private const array TYPES = [\IMAGETYPE_PNG, \IMAGETYPE_JPEG, \IMAGETYPE_GIF, \IMAGETYPE_WEBP];

    /**
     * The width and the height of an image, read from its header: what a crop is framed in.
     *
     * @throws UnreadableImage when the image is empty, heavier than 20 MiB, not a PNG, JPEG, GIF or WebP, or larger than
     *                         Dimensions allows
     */
    public function dimensions(string $image): Dimensions
    {
        if ('' === $image || \strlen($image) > self::MAX_BYTES) {
            throw UnreadableImage::because(\sprintf('An image is 1 to %d bytes, not %d.', self::MAX_BYTES, \strlen($image)));
        }

        $size = @getimagesizefromstring($image);

        if (false === $size || !\in_array($size[2], self::TYPES, true)) {
            throw UnreadableImage::because('An image is a PNG, a JPEG, a GIF or a WebP.');
        }

        try {
            return new Dimensions($size[0], $size[1]);
        } catch (InvalidToken $invalidToken) {
            throw UnreadableImage::because($invalidToken->getMessage(), $invalidToken);
        }
    }

    /**
     * The PNG of the token, its side the squares of the template times the pixels of a square.
     *
     * @throws UnreadableImage when the image is not read, or its dimensions are not those the crop was framed in
     * @throws InvalidToken    when a square is not 16 to 512 pixels
     */
    public function make(string $image, Crop $crop, Template $template, int $pixelsPerSquare): string
    {
        $layout = $template->layout($pixelsPerSquare);
        $dimensions = $this->dimensions($image);

        if ($dimensions->width !== $crop->image->width || $dimensions->height !== $crop->image->height) {
            throw UnreadableImage::because(\sprintf('The crop was framed in an image of %d by %d, not %d by %d.', $crop->image->width, $crop->image->height, $dimensions->width, $dimensions->height));
        }

        $source = @imagecreatefromstring($image);

        if (false === $source) {
            throw UnreadableImage::because('The image is damaged.');
        }

        $side = $layout->side;
        $token = $this->canvas($side);
        $transparent = $this->colour($token, 0, 0, 0, 127);
        imagecopyresampled($token, $source, 0, 0, $crop->x, $crop->y, $side, $side, $crop->side, $crop->side);

        if ($crop->mirrored) {
            imageflip($token, \IMG_FLIP_HORIZONTAL);
        }

        $ring = $template->ring?->colour;
        $ringColour = $ring instanceof Colour ? $this->colour($token, $ring->red, $ring->green, $ring->blue, 0) : $transparent;

        foreach ($layout->rows() as $y => $spans) {
            foreach ($spans as $span) {
                imagefilledrectangle($token, $span->from, $y, $span->to, $y, Paint::Clear === $span->paint ? $transparent : $ringColour);
            }
        }

        ob_start();
        imagepng($token);

        return (string) ob_get_clean();
    }

    /**
     * @param int<0, 255> $red
     * @param int<0, 255> $green
     * @param int<0, 255> $blue
     * @param int<0, 127> $alpha
     */
    private function colour(GdImage $token, int $red, int $green, int $blue, int $alpha): int
    {
        $colour = imagecolorallocatealpha($token, $red, $green, $blue, $alpha);

        if (false === $colour) {
            throw UnreadableImage::because('The colours of the token are not allocated.');
        }

        return $colour;
    }

    /**
     * @param int<1, 2048> $side
     */
    private function canvas(int $side): GdImage
    {
        $token = imagecreatetruecolor($side, $side);

        if (false === $token) {
            throw UnreadableImage::because('The canvas of the token is not made.');
        }

        imagealphablending($token, false);
        imagesavealpha($token, true);

        return $token;
    }
}
