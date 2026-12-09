<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Tests\Benchmark;

use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Crop;
use Tilttek\TokenMaker\Dimensions;
use Tilttek\TokenMaker\Layout;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Shape;
use Tilttek\TokenMaker\Span;
use Tilttek\TokenMaker\Template;
use Tilttek\TokenMaker\Tests\Unit\Fixture\Images;
use Tilttek\TokenMaker\TokenMaker;

/**
 * What the hot paths cost: the layout of the largest round token, 2 048 pixels with its ring, and a token of four
 * squares of 140 pixels made from a portrait of 1 200 by 1 600.
 */
final readonly class TokenMakerBench
{
    private string $image;

    private Template $template;

    public function __construct()
    {
        $portrait = Images::canvas(1_200, 1_600);
        imagefilledellipse($portrait, 600, 700, 900, 1_100, (int) imagecolorallocate($portrait, 200, 150, 90));
        ob_start();
        imagepng($portrait);
        $this->image = (string) ob_get_clean();
        $this->template = new Template('Dragon', Shape::Circle, new Ring(Colour::fromHex('#aa0000'), 6), 4);
    }

    /**
     * @return list<list<Span>>
     */
    public function benchLayoutOfTheLargestToken(): array
    {
        return Layout::of(2_048, Shape::Circle, 102)->rows();
    }

    public function benchMakeAToken(): void
    {
        new TokenMaker()->make($this->image, Crop::centred(new Dimensions(1_200, 1_600))->zoom(150), $this->template, 140);
    }
}
