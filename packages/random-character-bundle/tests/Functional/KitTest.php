<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use Tilttek\RandomCharacterBundle\Tests\Functional\App\TestKernel;

#[CoversNothing]
final class KitTest extends PagesTestCase
{
    public function testAPageIsDrawnWithEachRecipeOfTheKit(): void
    {
        $this->browser()->request('GET', self::WANDERER.'?seed=');

        foreach (TestKernel::recipes() as $recipe) {
            self::assertSelectorExists('main [data-slot="'.$recipe.'"]', $recipe);
        }
    }

    public function testTheRecipesDeclaredAreThoseTheTemplatesCall(): void
    {
        $called = [];
        $templates = __DIR__.'/../../templates';

        foreach ([...(array) glob($templates.'/*.twig'), ...(array) glob($templates.'/components/*.twig')] as $template) {
            preg_match_all("/phil_ux_kit\\('(\\w+)/", (string) file_get_contents((string) $template), $matches);
            $called = [...$called, ...array_map(strtolower(...), $matches[1])];
        }

        $called = array_values(array_unique($called));
        sort($called);
        self::assertSame($called, TestKernel::recipes());
    }
}
