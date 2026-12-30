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
        yield 'a locale with a hyphen' => [['en' => 'Grit', 'fr' => 'Cran'], 'fr-CA', 'Cran', null];
        yield 'a locale with a script' => [['en' => 'Grit', 'zh' => '勇气'], 'zh_Hans', '勇气', null];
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

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function locales(): iterable
    {
        yield 'a language' => ['fr', 'fr'];
        yield 'a language of three letters' => ['moh', 'moh'];
        yield 'a country' => ['fr_CA', 'fr_CA'];
        yield 'a hyphen and small letters' => ['fr-ca', 'fr_CA'];
        yield 'capital letters and a country' => ['FR-ca', 'fr_CA'];
        yield 'a line break after the country' => ["fr-CA\n", 'fr'];
        yield 'a region in digits' => ['es-419', 'es_419'];
        yield 'capital letters' => ['FR', 'fr'];
        yield 'a script' => ['zh_Hans', 'zh'];
        yield 'a script and a country' => ['sr_Latn_RS', 'sr'];
        yield 'no language' => ['C', 'en'];
        yield 'a word' => ['french', 'en'];
    }

    /**
     * Read with `Translations`, which refuses a locale of another shape.
     */
    #[DataProvider('locales')]
    public function testTheLocaleOfAPageIsWrittenAsTheSystemsWriteTheirs(string $page, string $expected): void
    {
        self::assertSame($expected, Wording::locale($page));
        self::assertSame('Grit', new Translations(['en' => 'Grit'])->in(Wording::locale($page)));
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
        self::assertSame(['Lanterns lamp lighter', 'Far from', '2', 'Hidden'], [$labels->rules('lanterns.lamp-lighter'), $labels->field('far_from'), $labels->value(2), $labels->value('_hidden_')]);
    }
}
