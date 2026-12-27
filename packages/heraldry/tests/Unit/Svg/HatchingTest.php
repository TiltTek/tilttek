<?php

declare(strict_types=1);

namespace Tilttek\Heraldry\Tests\Unit\Svg;

use Phil\SvgSanitizer\Policy;
use Phil\SvgSanitizer\SvgSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Heraldry\Brisure;
use Tilttek\Heraldry\BrisureMark;
use Tilttek\Heraldry\Charge;
use Tilttek\Heraldry\ChargeGroup;
use Tilttek\Heraldry\Coat;
use Tilttek\Heraldry\Field;
use Tilttek\Heraldry\Generator\CoatGenerator;
use Tilttek\Heraldry\Generator\Seed;
use Tilttek\Heraldry\Ordinary;
use Tilttek\Heraldry\Partition;
use Tilttek\Heraldry\Piece;
use Tilttek\Heraldry\ShieldShape;
use Tilttek\Heraldry\Svg\Hatching;
use Tilttek\Heraldry\Svg\Palette;
use Tilttek\Heraldry\Svg\Style;
use Tilttek\Heraldry\Svg\SvgRenderer;
use Tilttek\Heraldry\Tincture;

#[CoversClass(Hatching::class)]
#[CoversClass(SvgRenderer::class)]
#[CoversClass(Style::class)]
final class HatchingTest extends TestCase
{
    /**
     * @return iterable<string, array{Tincture, string}>
     */
    public static function patterns(): iterable
    {
        $ground = static fn (int $side): string => ' width="'.$side.'" height="'.$side.'" patternUnits="userSpaceOnUse"><rect width="'.$side.'" height="'.$side.'" fill="#ffffff"/>';
        $lines = ' fill="none" stroke="#123456" stroke-width="1"/></pattern>';

        yield 'Or: dots' => [Tincture::Or, $ground(8).'<path d="M1.1,2 a0.9,0.9 0 1 0 1.8,0 a0.9,0.9 0 1 0 -1.8,0 Z M5.1,6 a0.9,0.9 0 1 0 1.8,0 a0.9,0.9 0 1 0 -1.8,0 Z" fill="#123456"/></pattern>'];
        yield 'gules: upright' => [Tincture::Gules, $ground(6).'<path d="M3,0 V6"'.$lines];
        yield 'azure: level' => [Tincture::Azure, $ground(6).'<path d="M0,3 H6"'.$lines];
        yield 'vert: from dexter' => [Tincture::Vert, $ground(8).'<path d="M0,0 L8,8 M-2,6 L2,10 M6,-2 L10,2"'.$lines];
        yield 'purpure: from sinister' => [Tincture::Purpure, $ground(8).'<path d="M0,8 L8,0 M-2,2 L2,-2 M6,10 L10,6"'.$lines];
        yield 'sable: crossed' => [Tincture::Sable, $ground(4).'<path d="M2,0 V4 M0,2 H4"'.$lines];
    }

    #[DataProvider('patterns')]
    public function testEachTinctureHasItsPattern(Tincture $tincture, string $pattern): void
    {
        $svg = $this->render(new Coat(Field::plain($tincture)));

        self::assertStringContainsString('</clipPath><pattern id="a-'.$tincture->value.'"'.$pattern.'</defs>', $svg);
        self::assertStringContainsString(' fill="url(#a-'.$tincture->value.')"/></g>', $svg);
    }

    public function testArgentIsLeftPlain(): void
    {
        $svg = $this->render(new Coat(Field::plain(Tincture::Argent)));

        self::assertStringNotContainsString('<pattern', $svg);
        self::assertStringContainsString(' fill="#ffffff"/></g>', $svg);
    }

    public function testAPatternIsWrittenOnceForAllThatWearsIt(): void
    {
        $svg = $this->render(new Coat(
            Field::divided(Partition::PerPale, Tincture::Argent, Tincture::Gules),
            new Piece(Ordinary::Fess, Tincture::Azure),
            brisure: new Brisure(BrisureMark::Label, Tincture::Gules),
        ));

        self::assertSame(1, substr_count($svg, '<pattern id="a-gules"'));
        self::assertSame(1, substr_count($svg, '<pattern id="a-azure"'));
        self::assertSame(2, substr_count($svg, '<pattern'));
    }

    public function testTheLinesOfAChargeAreAsWideAsThoseOfTheField(): void
    {
        $svg = $this->render(new Coat(Field::plain(Tincture::Gules), charges: new ChargeGroup(Charge::Mullet, Tincture::Or, 3)));

        self::assertStringContainsString('<pattern id="a-gules" width="6" height="6" patternUnits="userSpaceOnUse"><', $svg);
        self::assertStringContainsString('scale(0.52)" fill="url(#a-or-charge)"', $svg);
        self::assertStringContainsString('<pattern id="a-or-charge" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="scale(1.92)"><', $svg);
    }

    public function testTheTwoSidesOfADividedFieldAreParted(): void
    {
        $coat = new Coat(Field::divided(Partition::PerPale, Tincture::Argent, Tincture::Gules));

        self::assertStringContainsString('<path d="M100,0 H200 V240 H100 Z" fill="url(#a-gules)" stroke="#123456" stroke-width="1.5"/>', $this->render($coat));
        self::assertStringContainsString('<path d="M100,0 H200 V240 H100 Z" fill="#c4161c"/>', new SvgRenderer()->render($coat, id: 'a'));
    }

    public function testTheFursAreDrawnInInk(): void
    {
        $ermine = $this->render(new Coat(Field::plain(Tincture::Ermine)));
        $vair = $this->render(new Coat(Field::plain(Tincture::Vair)));

        self::assertStringContainsString('<pattern id="a-ermine" width="40" height="44" patternUnits="userSpaceOnUse"><rect width="40" height="44" fill="#ffffff"/>', $ermine);
        self::assertSame(2, substr_count($ermine, 'fill="#123456" transform="translate('));
        self::assertStringContainsString('<rect width="40" height="40" fill="#ffffff"/><path d="M0,2.5 H40 ', $vair);
        self::assertStringContainsString(' M0,37.5 H40" fill="none" stroke="#123456" stroke-width="1"/>', $vair);
        self::assertStringContainsString(' L50,40 Z" fill="#ffffff" stroke="#123456" stroke-width="1"/></pattern>', $vair);
    }

    public function testTheSameArmsInBothStylesShareNoId(): void
    {
        $coat = new Coat(Field::plain(Tincture::Vair));
        $hatched = new SvgRenderer(style: Style::Hatching);

        preg_match('/<title id="([^"]+)-title"/', new SvgRenderer()->render($coat), $colours);
        preg_match('/<title id="([^"]+)-title"/', $hatched->render($coat), $hatching);

        self::assertNotSame($colours[1] ?? '', $hatching[1] ?? '');
        self::assertSame($hatched->render($coat), $hatched->render($coat));
        self::assertNotSame($hatched->render($coat), $hatched->render($coat, ShieldShape::French));
    }

    /**
     * Every hatched image holds no colour but its ink and its paper, refers only to patterns it defines, and passes the
     * sanitizer whole.
     */
    public function testEveryHatchedDrawingIsInOneInkAndPassesTheSanitizer(): void
    {
        $sanitizer = new SvgSanitizer(new Policy()->withIdPrefix(null)->withAttributes('role', 'aria-labelledby'));
        $generator = new CoatGenerator();
        $shapes = ShieldShape::cases();

        for ($i = 0; $i < 400; ++$i) {
            $svg = $this->render($generator->generate(Seed::fromHex(hash('sha256', 'hatching '.$i))), $shapes[$i % 4]);
            $sanitized = $sanitizer->sanitize($svg);
            preg_match_all('/"(#[^"]*)"/', $svg, $colours);
            preg_match_all('/url\(#([^)]+)\)/', $svg, $used);
            preg_match_all('/<(?:pattern|clipPath) id="([^"]+)"/', $svg, $defined);

            self::assertTrue($sanitized->isClean(), $svg.' lost '.json_encode($sanitized->removals));
            self::assertSame([], array_diff($colours[1], ['#ffffff', '#123456']));
            self::assertSame([], array_diff($used[1], $defined[1]));
            self::assertSame([], array_diff($defined[1], $used[1]));
            self::assertSame($defined[1], array_unique($defined[1]));
        }
    }

    public function testTheHatchingsAreDefinedBeforeTheFurs(): void
    {
        $svg = $this->render(new Coat(Field::divided(Partition::PerPale, Tincture::Ermine, Tincture::Gules)));

        preg_match_all('/<pattern id="([^"]+)"/', $svg, $patterns);
        self::assertSame(['a-gules', 'a-ermine'], $patterns[1]);
    }

    private function render(Coat $coat, ShieldShape $shape = ShieldShape::Heater): string
    {
        return new SvgRenderer(new Palette(['azure' => '#2255aa'], '#123456'), style: Style::Hatching)->render($coat, $shape, id: 'a');
    }
}
