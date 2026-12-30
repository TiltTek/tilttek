<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit;

use MessageFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Symfony\Component\Yaml\Yaml;
use Tilttek\GameCatalog\PlayerCountChoice;
use Tilttek\GameNight\Vote\VoteOutcome;
use Tilttek\GameNightBundle\Infrastructure\Http\Screens;

/**
 * The keys the code makes from a value: nothing else says that one has no text.
 */
#[CoversNothing]
final class TranslationsTest extends TestCase
{
    public function testEveryValueShownHasItsText(): void
    {
        $reasons = new ReflectionClassConstant(Screens::class, 'REASONS')->getValue();
        self::assertIsArray($reasons);
        self::assertContainsOnlyString($reasons);
        $keys = [
            ...array_map(static fn (string $reason): string => 'refusals.'.$reason, $reasons),
            ...array_map(static fn (VoteOutcome $outcome): string => 'vote.'.$outcome->value, VoteOutcome::cases()),
            ...array_map(static fn (PlayerCountChoice $choice): string => 'suggestions.'.$choice->value, PlayerCountChoice::cases()),
            'status.draft', 'status.cancelled',
            ...array_merge(...array_map(static fn (string $part): array => [$part.'.title', $part.'.help', $part.'.confirm'], ['delete', 'cancel_night'])),
            ...array_merge(...array_map(static fn (string $list): array => [$list.'.title', $list.'.none', 'nav.'.$list], ['index', 'mine', 'hosted'])),
            'nav.plan', 'plan.title', 'invalid.past', 'invalid.end',
        ];

        foreach (['en', 'fr'] as $locale) {
            self::assertSame([], array_values(array_diff($keys, array_keys($this->texts($locale)))), $locale);
        }
    }

    public function testTheTwoLanguagesHaveTheSameKeysAndEachTextIsRead(): void
    {
        self::assertSame(array_keys($this->texts('en')), array_keys($this->texts('fr')));

        foreach (['en', 'fr'] as $locale) {
            foreach ($this->texts($locale) as $key => $text) {
                self::assertNotFalse(MessageFormatter::formatMessage($locale, $text, array_fill_keys(['at', 'count', 'game', 'guest', 'max', 'min', 'minutes', 'name', 'names', 'number', 'page', 'pages', 'percent', 'players', 'rank', 'rating', 'reserved', 'seats', 'taken', 'title'], 1)), $locale.' '.$key);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        $catalogue = Yaml::parseFile(\dirname(__DIR__, 2).'/translations/tilttek_game_night+intl-icu.'.$locale.'.yaml');
        self::assertIsArray($catalogue);

        return self::flat($catalogue);
    }

    /**
     * @param array<mixed> $catalogue
     *
     * @return array<string, string>
     */
    private static function flat(array $catalogue, string $under = ''): array
    {
        $texts = [];

        foreach ($catalogue as $key => $text) {
            $texts += \is_array($text) ? self::flat($text, $under.$key.'.') : [$under.$key => \is_string($text) ? $text : ''];
        }

        return $texts;
    }
}
