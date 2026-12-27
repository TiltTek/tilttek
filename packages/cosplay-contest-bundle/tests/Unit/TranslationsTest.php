<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit;

use MessageFormatter;
use Phil\ProposalReview\Criterion;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Symfony\Component\Yaml\Yaml;
use Tilttek\CosplayContest\AwardKind;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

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
            ...array_map(static fn (Status $status): string => 'status.'.$status->value, Status::cases()),
            ...array_map(static fn (PhotoConsent $consent): string => 'photos.'.$consent->value, PhotoConsent::cases()),
            ...array_map(static fn (AwardKind $kind): string => 'awards.'.$kind->value, AwardKind::cases()),
            ...array_map(static fn (Criterion $criterion): string => 'criteria.'.$criterion->id, Jury::criteria()),
            'people.unnamed',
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
                    self::assertNotFalse(MessageFormatter::formatMessage($locale, $text, array_fill_keys(['at', 'character', 'closes', 'contest', 'count', 'division', 'max', 'min', 'minutes', 'names', 'opens', 'page', 'pages', 'score', 'seed', 'weight', 'work'], $value)), $locale.' '.$key);
                }
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        $catalogue = Yaml::parseFile(\dirname(__DIR__, 2).'/translations/tilttek_cosplay_contest+intl-icu.'.$locale.'.yaml');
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
