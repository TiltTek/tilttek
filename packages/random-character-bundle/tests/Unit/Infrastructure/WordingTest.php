<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Wording;
use Tilttek\RpgSystems\Translations;

#[CoversClass(Labels::class)]
#[CoversClass(Wording::class)]
final class WordingTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>, string, string, ?string}>
     */
    public static function texts(): iterable
    {
        yield 'the locale' => [['en' => 'Grit', 'fr_CA' => 'Cran'], 'fr_CA', 'Cran', null];
        yield 'its language' => [['en' => 'Grit', 'fr' => 'Cran'], 'fr_CA', 'Cran', null];
        yield 'English instead' => [['es' => 'Agallas', 'en' => 'Grit'], 'fr', 'Grit', 'en'];
        yield 'the first text instead' => [['pt_BR' => 'Garra'], 'fr', 'Garra', 'pt-BR'];
        yield 'the same word in both' => [['en' => 'Force', 'fr' => 'Force'], 'fr', 'Force', null];
    }

    /**
     * @param array<string, string> $texts
     */
    #[DataProvider('texts')]
    public function testATextSaysItsLanguageWhenItIsNotThatOfThePage(array $texts, string $locale, string $text, ?string $lang): void
    {
        $wording = Wording::of(new Translations($texts), $locale);

        self::assertInstanceOf(Wording::class, $wording);
        self::assertSame([$text, $lang], [$wording->text, $wording->lang]);
    }

    public function testNoTextIsNoWording(): void
    {
        self::assertNotInstanceOf(Wording::class, Wording::of(new Translations(), 'fr'));
        self::assertNull(Wording::language('fr_CA', 'fr-CA'));
        self::assertSame('fr-CA', Wording::language('fr_CA', 'en'));
    }

    public function testTheApplicationNamesItsKeys(): void
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['rules.lanterns.wanderer' => 'A wanderer', 'fields.age' => 'Years', 'values.kind' => 'Sort'], 'en', Labels::DOMAIN);

        $labels = new Labels($translator);

        self::assertSame(['A wanderer', 'Years', 'Sort'], [$labels->rules('lanterns.wanderer'), $labels->field('age'), $labels->value('kind')]);
        self::assertSame(['Lanterns lamp lighter', 'Far from', '2'], [$labels->rules('lanterns.lamp-lighter'), $labels->field('far_from'), $labels->value(2)]);
    }
}
