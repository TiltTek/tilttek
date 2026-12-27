<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit;

use MessageFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Symfony\Component\Yaml\Yaml;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\ImportMode;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Application\SyncRefusal;
use Tilttek\GameShelfBundle\Infrastructure\Http\Screens;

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
            'refusals.game', 'refusals.file', 'level.none',
            ...array_map(static fn (CopyStatus $status): string => 'status.'.$status->value, CopyStatus::cases()),
            ...array_map(static fn (WishKind $kind): string => 'kind.'.$kind->value, WishKind::cases()),
            ...array_map(static fn (WishLevel $level): string => 'level.'.$level->value, WishLevel::cases()),
            ...array_map(static fn (Visibility $visibility): string => 'visibility.'.$visibility->value, Visibility::cases()),
            ...array_map(static fn (ImportMode $mode): string => 'import.'.$mode->value, ImportMode::cases()),
            ...array_map(static fn (SyncRefusal $refusal): string => 'imported.'.$refusal->value, SyncRefusal::cases()),
            'import.boardgamegeek', 'import.rpggeek',
            ...array_map(static fn (string $page): string => 'nav.'.$page, ['mine', 'wishes', 'notes', 'games', 'import', 'sharing']),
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
                foreach ([0, 1, 2] as $value) {
                    self::assertNotFalse(MessageFormatter::formatMessage($locale, $text, array_fill_keys(['added', 'count', 'edition', 'game', 'games', 'location', 'more', 'name', 'page', 'pages', 'rating', 'row', 'rows', 'status', 'tags', 'updated'], $value)), $locale.' '.$key);
                }
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        $catalogue = Yaml::parseFile(\dirname(__DIR__, 2).'/translations/tilttek_game_shelf+intl-icu.'.$locale.'.yaml');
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
