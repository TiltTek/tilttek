<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Domain;

use DateTimeZone;
use Phil\MatchmakingBundle\Domain\PartnerQuery;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(OnboardingAnswers::class)]
#[UsesClass(TableSearch::class)]
final class OnboardingAnswersTest extends TestCase
{
    public function testTheAnswersKeepEachValueOnce(): void
    {
        $answers = new OnboardingAnswers(['fr_CA', 'fr-ca'], Seats::of(2), PlacePreference::online(), ['fate-core', 'fate-core'], safetyTools: [SafetyTool::XCard, SafetyTool::XCard]);

        self::assertSame(['fr-ca'], $answers->languages);
        self::assertSame(2, $answers->party->count);
        self::assertSame(['fate-core'], $answers->systems);
        self::assertSame([SafetyTool::XCard], $answers->safetyTools);
        self::assertNull($answers->availability);
        self::assertNull($answers->format);
    }

    public function testTheAnswersSearchTheTablesForBeginners(): void
    {
        $evening = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(4, '19:00', '23:00')]);
        $place = PlacePreference::nearOrOnline('Montréal');
        $answers = new OnboardingAnswers(['fr'], Seats::of(3), $place, ['srd-5.2'], $evening, [SafetyTool::LinesAndVeils], GameFormat::OneShot);

        $search = $answers->search(5);

        self::assertSame(PostKind::Table, $search->sought);
        self::assertSame($place, $search->place);
        self::assertSame(['srd-5.2'], $search->systems);
        self::assertSame(['fr'], $search->languages);
        self::assertSame(3, $search->seats?->count);
        self::assertTrue($search->forBeginners);
        self::assertSame([SafetyTool::LinesAndVeils], $search->safetyTools);
        self::assertSame($evening, $search->availability);
        self::assertSame(GameFormat::OneShot, $search->format);
        self::assertSame(5, $search->limit);
        self::assertSame(PartnerQuery::DEFAULT_RESULTS, $answers->search()->limit);
    }

    public function testTheAnswersBecomeTheReverseRequest(): void
    {
        $evening = Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(4, '19:00', '23:00')]);
        $answers = new OnboardingAnswers(['fr', 'en'], Seats::of(3), PlacePreference::online(), ['srd-5.2'], $evening, [SafetyTool::LinesAndVeils], GameFormat::Campaign);

        $request = $answers->reverseRequest();

        self::assertSame(PostKind::Players, $request->kind);
        self::assertSame(['srd-5.2'], $request->systems);
        self::assertSame(['fr', 'en'], $request->languages);
        self::assertSame(3, $request->seats->count);
        self::assertTrue($request->forBeginners);
        self::assertSame([SafetyTool::LinesAndVeils], $request->safetyTools);
        self::assertSame($evening, $request->availability);
        self::assertSame(GameFormat::Campaign, $request->format);
        self::assertNull($request->template);
    }

    public function testAReverseRequestNamesASystem(): void
    {
        $answers = new OnboardingAnswers(['fr'], Seats::of(1), PlacePreference::online());

        self::assertSame([], $answers->search()->systems);
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains('A post or a search names 1 to 8 distinct game systems.');

        $answers->reverseRequest();
    }

    public function testAnswersWithoutALanguageAreRefused(): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains('A post or a search names 1 to 8 distinct languages.');

        new OnboardingAnswers([], Seats::of(1), PlacePreference::online());
    }
}
