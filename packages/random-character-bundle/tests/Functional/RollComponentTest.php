<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

#[CoversNothing]
final class RollComponentTest extends PagesTestCase
{
    public function testTheButtonOfOneSetOfRulesAsksNothing(): void
    {
        $this->browser();
        $form = new Crawler($this->draw("{rules: 'lanterns.wanderer', class: 'mine'}"))->filter('form.mine[method="post"][action="/random/"]');

        self::assertCount(1, $form);
        self::assertSame('lanterns.wanderer', $form->filter('input[name="rules"]')->attr('value'));
        self::assertCount(0, $form->filter('select'));
        self::assertCount(1, $form->filter('button[type="submit"]'));
    }

    public function testNothingIsDrawnForUnknownRulesOrWhileThePagesAreOff(): void
    {
        $this->browser();
        self::assertSame('', $this->draw("{rules: 'lanterns.nobody'}"));
        self::ensureKernelShutdown();

        $this->browser(['pages' => ['enabled' => false]]);
        self::assertSame('', $this->draw('{}'));
    }

    private function draw(string $props): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate('{{ component("TilttekRandomCharacter:Roll", '.$props.') }}')->render();
    }
}
