<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit;

use MessageFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Symfony\Component\Yaml\Yaml;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Repeat;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\Screens;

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
            ...array_map(static fn (Reply $reply): string => 'own.'.$reply->value, Reply::cases()),
            ...array_map(static fn (Reply $reply): string => 'attendance.'.$reply->value, Reply::cases()),
            'attendance.none',
            ...array_map(static fn (SessionStatus $status): string => 'status.'.$status->value, array_filter(SessionStatus::cases(), static fn (SessionStatus $status): bool => SessionStatus::Planned !== $status)),
            ...array_map(static fn (Repeat $repeat): string => 'repeat.'.$repeat->value, Repeat::cases()),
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
                self::assertNotFalse(MessageFormatter::formatMessage($locale, $text, array_fill_keys(['hours', 'present', 'players', 'quorum', 'notice', 'count', 'number', 'page', 'pages'], 1)), $locale.' '.$key);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        $catalogue = Yaml::parseFile(\dirname(__DIR__, 2).'/translations/tilttek_session_scheduler+intl-icu.'.$locale.'.yaml');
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
