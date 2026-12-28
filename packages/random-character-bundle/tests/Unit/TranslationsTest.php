<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Tests\Unit;

use MessageFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

#[CoversNothing]
final class TranslationsTest extends TestCase
{
    public function testBothLanguagesHaveTheSameTexts(): void
    {
        self::assertSame(array_keys($this->texts('en')), array_keys($this->texts('fr')));
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function points(): iterable
    {
        yield 'none' => ['en', 0, 'Every point is spent.'];
        yield 'one' => ['en', 1, '1 point is left, which no step could spend.'];
        yield 'several' => ['en', 3, '3 points are left, which no step could spend.'];
        yield 'none in French' => ['fr', 0, 'Tous les points sont dépensés.'];
        yield 'several in French' => ['fr', 3, 'Il reste 3 points, qu’aucun pas n’a pu dépenser.'];
    }

    #[DataProvider('points')]
    public function testThePointsLeftAreCounted(string $locale, int $points, string $expected): void
    {
        self::assertSame($expected, MessageFormatter::formatMessage($locale, $this->texts($locale)['character.points_left'], ['points' => $points]));
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        /** @var array<string, string> $texts */
        $texts = Yaml::parseFile(\dirname(__DIR__, 2).'/translations/tilttek_random_character+intl-icu.'.$locale.'.yaml');

        return $texts;
    }
}
