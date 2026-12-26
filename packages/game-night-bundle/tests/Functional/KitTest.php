<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\GameNightBundle\Tests\Functional\App\TestKernel;

#[CoversNothing]
final class KitTest extends ScreensTestCase
{
    public function testAPageIsDrawnWithEachRecipeOfTheKit(): void
    {
        $this->night(members: ['ada']);
        $this->as('ada');
        $this->open('/night/one?saved=1');

        foreach (TestKernel::recipes() as $recipe) {
            self::assertSelectorExists('main [data-slot="'.$recipe.'"]', $recipe);
        }
    }

    public function testTheRecipesDeclaredAreThoseTheTemplatesCall(): void
    {
        $called = [];

        foreach ((array) glob(__DIR__.'/../../templates/*.twig') as $template) {
            preg_match_all("/phil_ux_kit\\('(\\w+)/", (string) file_get_contents((string) $template), $matches);
            $called = [...$called, ...array_map(strtolower(...), $matches[1])];
        }

        $called = array_values(array_unique($called));
        sort($called);
        self::assertSame($called, TestKernel::recipes());
    }
}
