<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\ContentWarnings\Display;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\TableSafety\Boundary;
use Tilttek\TableSafety\ConsentChecklist;
use Tilttek\TableSafety\ConsentLevel;
use Tilttek\TableSafety\Exception\InvalidAnswer;
use Tilttek\TableSafety\Exception\NotGameMaster;
use Tilttek\TableSafety\Exception\StaleCheckIn;
use Tilttek\TableSafety\Exception\ToolNotEnabled;
use Tilttek\TableSafety\Feedback\StarsAndWishes;
use Tilttek\TableSafety\LinesAndVeils;
use Tilttek\TableSafety\SafetyTool;
use Tilttek\TableSafety\SessionZero\Question;
use Tilttek\TableSafety\SessionZero\QuestionKind;
use Tilttek\TableSafety\SessionZero\Template;
use Tilttek\TableSafety\SessionZero\Templates;
use Tilttek\TableSafety\Signal\AlertPage;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\CheckInTally;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafety\Store\InMemoryFeedbackStore;
use Tilttek\TableSafety\Store\InMemoryParticipationStore;
use Tilttek\TableSafety\Store\InMemorySignalStore;
use Tilttek\TableSafety\Store\InMemoryTableStore;
use Tilttek\TableSafety\TableSafety;
use Tilttek\TableSafety\TableSettings;
use Tilttek\TableSafety\Tests\Unit\Fixture\Catalogues;
use Tilttek\TableSafety\Tests\Unit\Fixture\RecordingObserver;

#[CoversClass(TableSafety::class)]
#[CoversClass(ToolNotEnabled::class)]
#[CoversClass(NotGameMaster::class)]
#[CoversClass(StaleCheckIn::class)]
final class TableSafetyTest extends TestCase
{
    private InMemoryParticipationStore $participations;

    private InMemorySignalStore $signals;

    private InMemoryTableStore $tables;

    private RecordingObserver $observer;

    private TableSafety $safety;

    private ResourceReference $table;

    private ResourceReference $ana;

    private ResourceReference $bo;

    private DateTimeImmutable $now;

    #[Override]
    protected function setUp(): void
    {
        $this->tables = new InMemoryTableStore();
        $this->participations = new InMemoryParticipationStore();
        $this->signals = new InMemorySignalStore();
        $this->observer = new RecordingObserver();
        $this->safety = new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), $this->observer);
        $this->table = ResourceReference::of('table', '7');
        $this->ana = ResourceReference::of('member', 'ana');
        $this->bo = ResourceReference::of('member', 'bo');
        $this->now = new DateTimeImmutable('2026-11-12 20:00:00 UTC');
    }

    public function testATableWithoutSettingsHasTheDefaults(): void
    {
        self::assertEquals(TableSettings::defaults(), $this->safety->settings($this->table));
    }

    public function testTheDefaultsAreGiven(): void
    {
        $defaults = TableSettings::defaults()->withTools([SafetyTool::XCard]);
        $safety = new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), defaults: $defaults);

        self::assertSame($defaults, $safety->settings($this->table));

        $this->tables->save($this->table, TableSettings::defaults());
        self::assertEquals(TableSettings::defaults(), $safety->settings($this->table));
    }

    public function testATableIsConfigured(): void
    {
        $settings = TableSettings::defaults()->withCustomThemes(['clowns' => 'Clowns']);
        $this->safety->configure($this->table, $settings);

        self::assertEquals($settings, $this->safety->settings($this->table));
        self::assertTrue($this->safety->themes($this->table)->has('clowns'));
        self::assertTrue($this->safety->themes($this->table)->has('gore'));
        self::assertFalse($this->safety->themes(ResourceReference::of('table', '8'))->has('clowns'));
    }

    public function testAnAddedThemeMustNotShadowTheCatalogue(): void
    {
        try {
            $this->safety->configure($this->table, TableSettings::defaults()->withCustomThemes(['gore' => 'Blood']));
            self::fail('The theme is refused.');
        } catch (InvalidAnswer) {
            self::assertNull($this->tables->settings($this->table));
        }
    }

    public function testAParticipantAnswersAndChangesTheirAnswers(): void
    {
        self::assertTrue($this->safety->participation($this->table, $this->ana, $this->now)->isEmpty());
        self::assertSame($this->now, $this->safety->participation($this->table, $this->ana, $this->now)->updatedAt);

        $later = new DateTimeImmutable('2026-11-12 21:00:00 UTC');
        $lines = $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('gore', Boundary::Line), $this->now);
        $consent = $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('spiders', ConsentLevel::Yellow), $later);

        self::assertSame(['gore'], $lines->linesAndVeils->lines());
        self::assertSame(['gore'], $consent->linesAndVeils->lines());
        self::assertSame($later, $consent->updatedAt);
        self::assertEquals($consent, $this->safety->participation($this->table, $this->ana, $this->now));

        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $later);
        self::assertSame('dark', $this->safety->participation($this->table, $this->ana, $this->now)->sessionZero->of('tone'));
        self::assertSame(ConsentLevel::Yellow, $this->safety->participation($this->table, $this->ana, $this->now)->consent->level('spiders'));
    }

    public function testEmptyAnswersLeaveNothingBehind(): void
    {
        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('gore', Boundary::Line), $this->now);
        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none(), $this->now);

        self::assertNull($this->participations->find($this->table, $this->ana));

        $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('gore', ConsentLevel::Red), $this->now);
        self::assertNotNull($this->participations->find($this->table, $this->ana));

        $this->safety->leave($this->table, $this->ana);
        self::assertNull($this->participations->find($this->table, $this->ana));
    }

    public function testAnUnknownThemeIsRefused(): void
    {
        $this->expectException(InvalidAnswer::class);
        $this->expectExceptionMessageIsOrContains('The table does not know the theme "clowns".');

        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('clowns', Boundary::Line), $this->now);
    }

    public function testAnUnknownThemeIsRefusedInTheChecklist(): void
    {
        $this->expectException(InvalidAnswer::class);

        $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('clowns', ConsentLevel::Red), $this->now);
    }

    public function testAnAddedThemeIsAnswered(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withCustomThemes(['clowns' => 'Clowns']));

        self::assertSame(['clowns'], $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('clowns', Boundary::Line), $this->now)->linesAndVeils->lines());
    }

    public function testAToolTheTableDoesNotUseTakesNoAnswer(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withTools([SafetyTool::XCard]));

        foreach ([
            fn (): mixed => $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none(), $this->now),
            fn (): mixed => $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none(), $this->now),
            fn (): mixed => $this->safety->answerSessionZero($this->table, $this->ana, [], $this->now),
            fn (): mixed => $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['a']), $this->now),
            fn (): mixed => $this->safety->raise($this->table, $this->ana, SignalKind::Pause, false, $this->now),
        ] as $i => $answer) {
            try {
                $answer();
                self::fail('The answer is refused.');
            } catch (ToolNotEnabled $toolNotEnabled) {
                self::assertSame(\sprintf('The table does not use the tool "%s".', ['lines-and-veils', 'consent-checklist', 'session-zero', 'stars-and-wishes', 'script-change'][$i]), $toolNotEnabled->getMessage());
            }
        }
    }

    public function testTheSessionZeroIsCheckedAgainstTheTablesTemplate(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withSessionZero(Templates::get('online')));

        $this->expectException(InvalidAnswer::class);
        $this->expectExceptionMessageIsOrContains('The question "recording" needs an answer.');

        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $this->now);
    }

    public function testTheAgreementAndThePactSayNotWho(): void
    {
        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('gore', Boundary::Line), $this->now);
        $this->safety->answerConsent($this->table, $this->bo, ConsentChecklist::none()->with('spiders', ConsentLevel::Red), $this->now);
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark', 'comfort' => 'Breaks'], $this->now);
        $this->safety->answerSessionZero($this->table, $this->bo, ['tone' => 'light'], $this->now);
        $this->safety->answerSessionZero(ResourceReference::of('table', '8'), $this->bo, ['tone' => 'light'], $this->now);

        $agreement = $this->safety->agreement($this->table);
        self::assertSame(0, $agreement->respondents);
        self::assertFalse($agreement->hasEnoughAnswers());
        self::assertSame([], $agreement->shown()->lines());
        self::assertSame(['gore'], $agreement->lines());
        self::assertSame(ConsentLevel::Red, $agreement->consent('spiders'));
        self::assertSame(Display::Hide, $agreement->preferences()->theme('spiders')?->display);

        $pact = $this->safety->pact($this->table);
        self::assertSame(0, $pact->respondents);
        self::assertSame(['light' => 0, 'mixed' => 0, 'serious' => 0, 'dark' => 0], $pact->tally('tone'));
        self::assertSame([], $pact->texts('comfort'));
        self::assertSame(Templates::CAMPAIGN, $pact->template->key);

        $cy = ResourceReference::of('member', 'cy');
        $this->safety->answerLinesAndVeils($this->table, $cy, LinesAndVeils::none()->with('spiders', Boundary::Veil), $this->now);
        $this->safety->answerSessionZero($this->table, $cy, ['tone' => 'dark'], $this->now);

        $agreement = $this->safety->agreement($this->table);
        self::assertSame(3, $agreement->respondents);
        self::assertSame(['gore'], $agreement->shown()->lines());
        self::assertSame(['spiders'], $agreement->shown()->veils());
        self::assertSame(ConsentLevel::Red, $agreement->shown()->consent('spiders'));

        $pact = $this->safety->pact($this->table);
        self::assertSame(3, $pact->respondents);
        self::assertSame(['light' => 1, 'mixed' => 0, 'serious' => 0, 'dark' => 2], $pact->tally('tone'));
        self::assertSame(['Breaks'], $pact->texts('comfort'));
    }

    public function testANewAnswerWaitsForItsGroup(): void
    {
        $dee = ResourceReference::of('member', 'dee');
        $cy = ResourceReference::of('member', 'cy');
        // "aa" comes first in the store's order of references, but it answers last.
        $aa = ResourceReference::of('member', 'aa');
        $this->safety->answerLinesAndVeils($this->table, $dee, LinesAndVeils::none()->with('torture', Boundary::Veil), $this->now);
        $this->safety->answerSessionZero($this->table, $dee, ['tone' => 'serious'], $this->now);
        $this->safety->answerLinesAndVeils($this->table, $cy, LinesAndVeils::none()->with('torture', Boundary::Veil), $this->now->modify('+1 minute'));
        $this->safety->answerSessionZero($this->table, $cy, ['tone' => 'serious'], $this->now->modify('+1 minute'));
        $this->safety->answerLinesAndVeils($this->table, $this->bo, LinesAndVeils::none()->with('torture', Boundary::Veil), $this->now->modify('+2 minutes'));
        $this->safety->answerSessionZero($this->table, $this->bo, ['tone' => 'serious'], $this->now->modify('+2 minutes'));
        $this->safety->answerLinesAndVeils($this->table, $aa, LinesAndVeils::none()->with('torture', Boundary::Line), $this->now->modify('+3 minutes'));
        $this->safety->answerSessionZero($this->table, $aa, ['tone' => 'dark'], $this->now->modify('+3 minutes'));

        $agreement = $this->safety->agreement($this->table);
        self::assertSame(3, $agreement->respondents);
        self::assertSame(['torture'], $agreement->shown()->veils());
        self::assertSame(['torture'], $agreement->lines());

        $pact = $this->safety->pact($this->table);
        self::assertSame(3, $pact->respondents);
        self::assertSame(['light' => 0, 'mixed' => 0, 'serious' => 3, 'dark' => 0], $pact->tally('tone'));
    }

    public function testChangingOnesAnswersKeepsOnesPlaceInTheGroups(): void
    {
        $cy = ResourceReference::of('member', 'cy');
        $dee = ResourceReference::of('member', 'dee');
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'serious'], $this->now);
        $this->safety->answerSessionZero($this->table, $this->bo, ['tone' => 'serious'], $this->now->modify('+1 minute'));
        $this->safety->answerSessionZero($this->table, $cy, ['tone' => 'serious'], $this->now->modify('+2 minutes'));
        $this->safety->answerSessionZero($this->table, $dee, ['tone' => 'dark'], $this->now->modify('+3 minutes'));

        self::assertSame(['light' => 0, 'mixed' => 0, 'serious' => 3, 'dark' => 0], $this->safety->pact($this->table)->tally('tone'));

        // Ana changes her answer after the others: she keeps her place in the first group, and the answer of Dee still
        // waits for its own.
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'light'], $this->now->modify('+4 minutes'));

        self::assertSame(['light' => 1, 'mixed' => 0, 'serious' => 2, 'dark' => 0], $this->safety->pact($this->table)->tally('tone'));
        self::assertSame($this->now, $this->safety->participation($this->table, $this->ana, $this->now)->firstAnsweredAt);
        self::assertEquals($this->now->modify('+4 minutes'), $this->safety->participation($this->table, $this->ana, $this->now)->updatedAt);
    }

    public function testParticipantsWhoAnsweredAtTheSameMomentAreTakenInTheOrderTheyArrived(): void
    {
        $cy = ResourceReference::of('member', 'cy');
        $dee = ResourceReference::of('member', 'dee');
        $this->safety->answerSessionZero($this->table, $dee, ['tone' => 'dark'], $this->now);
        $this->safety->answerSessionZero($this->table, $cy, ['tone' => 'serious'], $this->now);
        $this->safety->answerSessionZero($this->table, $this->bo, ['tone' => 'serious'], $this->now);

        $pact = $this->safety->pact($this->table);
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'light'], $this->now);

        self::assertSame(['light' => 0, 'mixed' => 0, 'serious' => 2, 'dark' => 1], $pact->tally('tone'));
        self::assertEquals($pact, $this->safety->pact($this->table));
    }

    public function testAnsweringTheSessionZeroFirstGivesNoPlaceInTheAgreement(): void
    {
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $this->now);

        foreach (['bo' => 'gore', 'cy' => 'torture', 'dee' => 'gore'] as $participant => $theme) {
            $this->now = $this->now->modify('+1 day');
            $this->safety->answerLinesAndVeils($this->table, ResourceReference::of('member', $participant), LinesAndVeils::none()->with($theme, Boundary::Line), $this->now);
        }

        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('spiders', Boundary::Line), $this->now->modify('+1 day'));

        self::assertSame(['gore', 'torture'], $this->safety->agreement($this->table)->shown()->lines());
        self::assertSame(['gore', 'spiders', 'torture'], $this->safety->agreement($this->table)->lines());
    }

    public function testAnsweringTheAgreementFirstGivesNoPlaceInThePact(): void
    {
        $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('spiders', ConsentLevel::Red), $this->now);

        foreach (['bo', 'cy', 'dee'] as $participant) {
            $this->now = $this->now->modify('+1 day');
            $this->safety->answerSessionZero($this->table, ResourceReference::of('member', $participant), ['tone' => 'serious'], $this->now);
        }

        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $this->now->modify('+1 day'));

        self::assertSame(['light' => 0, 'mixed' => 0, 'serious' => 3, 'dark' => 0], $this->safety->pact($this->table)->tally('tone'));
    }

    public function testAnAnswerToAThemeThatWentIsKeptOrTakenBackButNeverGiven(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withCustomThemes(['table-clowns' => 'Clowns']));
        $line = LinesAndVeils::none()->with('table-clowns', Boundary::Line);
        $red = ConsentChecklist::none()->with('table-clowns', ConsentLevel::Red);
        $this->safety->answerLinesAndVeils($this->table, $this->ana, $line, $this->now);
        $this->safety->answerConsent($this->table, $this->ana, $red, $this->now);
        $this->safety->configure($this->table, TableSettings::defaults()->withCustomThemes(['table-mimes' => 'Mimes']));

        $this->safety->answerLinesAndVeils($this->table, $this->ana, $line->with('gore', Boundary::Veil), $this->now);
        $this->safety->answerConsent($this->table, $this->ana, $red->with('gore', ConsentLevel::Green), $this->now);

        self::assertSame(['gore' => 'veil', 'table-clowns' => 'line'], $this->sorted($this->safety->participation($this->table, $this->ana, $this->now)->linesAndVeils->toArray()));
        self::assertSame(['gore' => 'green', 'table-clowns' => 'red'], $this->sorted($this->safety->participation($this->table, $this->ana, $this->now)->consent->toArray()));

        foreach ([
            fn (): mixed => $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('table-clowns', Boundary::Veil), $this->now),
            fn (): mixed => $this->safety->answerLinesAndVeils($this->table, $this->bo, $line, $this->now),
            fn (): mixed => $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('table-clowns', ConsentLevel::Yellow), $this->now),
            fn (): mixed => $this->safety->answerConsent($this->table, $this->bo, $red, $this->now),
        ] as $refused) {
            try {
                $refused();
                self::fail('An answer to a theme that went was taken.');
            } catch (InvalidAnswer $invalidAnswer) {
                self::assertSame('The table does not know the theme "table-clowns".', $invalidAnswer->getMessage());
            }
        }

        self::assertTrue($this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none(), $this->now)->linesAndVeils->isEmpty());
    }

    public function testANameNeverGoesFurtherThanAnnounced(): void
    {
        $raisedBy = fn (?Audience $namedTo, SignalKind $kind = SignalKind::XCard): ?string => $this->safety->raise($this->table, $this->ana, $kind, false, $this->now, namedTo: $namedTo)->raisedBy?->toString();
        $this->safety->configure($this->table, TableSettings::defaults()->withNamedSignals(true));

        self::assertNull($raisedBy(null));
        self::assertNull($raisedBy(Audience::GameMaster));
        self::assertSame('member:ana', $raisedBy(Audience::Table));
        self::assertSame('member:ana', $raisedBy(Audience::GameMaster, SignalKind::OpenDoor));
        self::assertSame('member:ana', $raisedBy(Audience::Table, SignalKind::OpenDoor));

        $this->safety->configure($this->table, TableSettings::defaults());

        self::assertNull($raisedBy(Audience::Table));
    }

    public function testTheApplicationChoosesTheAnswersThreshold(): void
    {
        $safety = new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), answersThreshold: 1);
        $safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('gore', Boundary::Line), $this->now);
        $safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $this->now);

        self::assertSame(1, $safety->agreement($this->table)->respondents);
        self::assertSame(1, $safety->agreement($this->table)->threshold);
        self::assertSame(['gore'], $safety->agreement($this->table)->shown()->lines());
        self::assertSame(1, $safety->pact($this->table)->respondents);
        self::assertSame(1, $safety->pact($this->table)->threshold);
        self::assertSame(3, $this->safety->agreement($this->table)->threshold);
        self::assertSame(3, $this->safety->pact($this->table)->threshold);

        $this->expectException(InvalidAnswer::class);
        $this->expectExceptionMessageIsOrContains('A summary waits for at least 1 answer, not 0.');

        new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), answersThreshold: 0);
    }

    public function testASignalIsAnonymousByDefault(): void
    {
        $signal = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);

        self::assertTrue($signal->isAnonymous());
        self::assertSame(Audience::Table, $signal->audience);
        self::assertSame(SignalKind::XCard, $signal->kind);
        self::assertSame($this->now, $signal->raisedAt);
        self::assertSame($this->table, $signal->table);
        self::assertEquals([$signal], $this->signals->recent($this->table));
        self::assertSame([['raised', $signal]], $this->observer->told);
    }

    public function testANamedSignalAtATableThatChoseThem(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withNamedSignals(true)->withSignalsSeenBy(Audience::GameMaster));

        $signal = $this->safety->raise($this->table, $this->ana, SignalKind::Rewind, false, $this->now);
        self::assertSame($this->ana, $signal->raisedBy);
        self::assertSame(Audience::GameMaster, $signal->audience);

        $checkIn = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        self::assertTrue($this->safety->raise($this->table, $this->ana, SignalKind::NotOkay, false, $this->now, $checkIn->id)->isAnonymous());
    }

    public function testOnlyTheGameMasterAsksForACheckIn(): void
    {
        $asked = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        self::assertSame(Audience::Table, $asked->audience);

        $this->expectException(NotGameMaster::class);
        $this->expectExceptionMessageIsOrContains('Only the game master raises the signal "check-in".');

        $this->safety->raise($this->table, $this->ana, SignalKind::CheckIn, false, $this->now);
    }

    public function testTheGameMasterSeesEverySignalAndTheTableItsOwn(): void
    {
        $xCard = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);
        $door = $this->safety->raise($this->table, $this->ana, SignalKind::OpenDoor, false, new DateTimeImmutable('2026-11-12 20:01:00 UTC'));
        $later = $this->safety->raise($this->table, $this->ana, SignalKind::Pause, false, new DateTimeImmutable('2026-11-12 20:02:00 UTC'));

        self::assertEquals([$xCard, $door, $later], $this->safety->signals($this->table, true));
        self::assertEquals([$xCard, $later], $this->safety->signals($this->table, false));
        self::assertEquals([$door, $later], $this->safety->signals($this->table, true, $this->now));
        self::assertEquals([$later], $this->safety->signals($this->table, false, $this->now));
    }

    public function testAScreenReadsTheLastSignalsOnly(): void
    {
        for ($i = 0; $i <= TableSafety::SIGNALS_LIMIT; ++$i) {
            $this->safety->raise($this->table, $this->ana, SignalKind::Pause, false, $this->now->modify('+'.$i.' seconds'));
        }

        $signals = $this->safety->signals($this->table, true);

        self::assertCount(TableSafety::SIGNALS_LIMIT, $signals);
        self::assertEquals($this->now->modify('+1 second'), $signals[0]->raisedAt);
    }

    public function testDiscreetSignalsNeverPushTheTablesOwnOutOfItsScreen(): void
    {
        $xCard = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);

        for ($i = 1; $i <= TableSafety::SIGNALS_LIMIT; ++$i) {
            $this->safety->raise($this->table, $this->ana, SignalKind::OpenDoor, false, $this->now->modify(\sprintf('+%d seconds', $i)));
        }

        self::assertEquals([$xCard], $this->safety->signals($this->table, false));
        self::assertEquals([$xCard], $this->safety->signals($this->table, false, $this->now->modify('-1 second')));
        self::assertNotContains($xCard, $this->safety->signals($this->table, true));
    }

    public function testAnAlertWaitsForTheGameMasterHoweverManySignalsFollowIt(): void
    {
        $xCard = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);

        for ($i = 1; $i <= TableSafety::SIGNALS_LIMIT; ++$i) {
            $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now->modify(\sprintf('+%d seconds', $i)));
        }

        self::assertNotContains($xCard, $this->safety->signals($this->table, true));
        self::assertEquals(new AlertPage([$xCard]), $this->safety->unacknowledged($this->table));
        self::assertSame(1, $this->safety->countUnacknowledged($this->table));

        $this->safety->acknowledge($this->table, $xCard->id, $this->now->modify('+1 hour'));

        self::assertSame([], $this->safety->unacknowledged($this->table)->signals);
        self::assertSame(0, $this->safety->countUnacknowledged($this->table));
    }

    public function testTheAlertsWaitingAreReadByPage(): void
    {
        $alerts = [];

        for ($i = 0; $i < TableSafety::UNACKNOWLEDGED_PAGE + 2; ++$i) {
            $alerts[] = $this->safety->raise($this->table, $this->ana, SignalKind::Pause, false, $this->now->modify(\sprintf('+%d seconds', $i)));
        }

        $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now->modify('+1 hour'));

        $last = $alerts[TableSafety::UNACKNOWLEDGED_PAGE - 1]->id;

        self::assertEquals(new AlertPage(\array_slice($alerts, 0, TableSafety::UNACKNOWLEDGED_PAGE), $last), $this->safety->unacknowledged($this->table));
        self::assertEquals(new AlertPage(\array_slice($alerts, TableSafety::UNACKNOWLEDGED_PAGE)), $this->safety->unacknowledged($this->table, $last));
        self::assertSame(TableSafety::UNACKNOWLEDGED_PAGE + 2, $this->safety->countUnacknowledged($this->table));

        // Seen in another window: the page after skips none of those left.
        $this->safety->acknowledge($this->table, $alerts[0]->id, $this->now);
        $this->safety->acknowledge($this->table, $last, $this->now);

        self::assertEquals(\array_slice($alerts, TableSafety::UNACKNOWLEDGED_PAGE), $this->safety->unacknowledged($this->table, $last)->signals);
        self::assertNull($this->safety->unacknowledged($this->table)->next);
    }

    public function testASignalIsAcknowledgedOnce(): void
    {
        $signal = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);
        $at = new DateTimeImmutable('2026-11-12 20:00:30 UTC');

        self::assertTrue($this->safety->acknowledge($this->table, $signal->id, $at));
        self::assertFalse($this->safety->acknowledge($this->table, $signal->id, $at));
        self::assertFalse($this->safety->acknowledge($this->table, Signal::newId(), $at));
        self::assertEquals([['raised', $signal], ['acknowledged', $signal->acknowledge($at)]], $this->observer->told);
    }

    public function testWithoutAnObserverNothingIsTold(): void
    {
        $safety = new TableSafety(Catalogues::small(), new InMemoryTableStore(), new InMemoryParticipationStore(), new InMemorySignalStore(), new InMemoryFeedbackStore());
        $signal = $safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);

        self::assertTrue($safety->acknowledge($this->table, $signal->id, $this->now));
    }

    public function testTheCheckInIsCounted(): void
    {
        self::assertNull($this->safety->lastCheckIn($this->table));
        self::assertEquals(CheckInTally::counted(null), $this->safety->checkIn($this->table));

        $asked = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        $answer = $this->safety->raise($this->table, $this->ana, SignalKind::Unsure, false, $this->now->modify('+1 second'), $asked->id);

        $tally = $this->safety->checkIn($this->table);

        self::assertSame($asked->id, $answer->checkIn);
        self::assertEquals($asked, $this->safety->lastCheckIn($this->table));
        self::assertSame(1, $tally->unsure);
        self::assertSame(1, $tally->answers());
        self::assertEquals($this->now, $tally->askedAt);
    }

    public function testAnAnswerFromAFormShownBeforeTheCheckInWasAskedAgainIsRefused(): void
    {
        $first = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        $this->safety->raise($this->table, $this->ana, SignalKind::NotOkay, false, $this->now, $first->id);
        $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);

        try {
            $this->safety->raise($this->table, $this->ana, SignalKind::NotOkay, false, $this->now, $first->id);
            self::fail('An answer to the check-in before is refused.');
        } catch (StaleCheckIn $staleCheckIn) {
            self::assertSame('The check-in answered is over: answer the last one.', $staleCheckIn->getMessage());
        }

        $tally = $this->safety->checkIn($this->table);
        self::assertSame(0, $tally->answers());
        self::assertFalse($tally->needsAttention());
        self::assertCount(3, $this->safety->signals($this->table, true));
    }

    public function testAnAnswerNamesTheLastCheckIn(): void
    {
        foreach ([null, str_repeat('a', 32)] as $checkIn) {
            try {
                $this->safety->raise($this->table, $this->ana, SignalKind::AllGood, false, $this->now, $checkIn);
                self::fail('An answer without a check-in is refused.');
            } catch (StaleCheckIn $staleCheckIn) {
                self::assertSame(null === $checkIn ? 'An answer names the check-in it answers.' : 'The check-in answered is over: answer the last one.', $staleCheckIn->getMessage());
            }
        }

        $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        $this->expectException(StaleCheckIn::class);
        $this->expectExceptionMessageIsOrContains('An answer names the check-in it answers.');

        $this->safety->raise($this->table, $this->ana, SignalKind::AllGood, false, $this->now);
    }

    public function testOnlyTheAnswersThatNameTheLastCheckInAreCounted(): void
    {
        $first = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        $last = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);
        // An answer to the first check-in kept at the very moment of the last, as a slow request would leave it.
        $this->signals->add(new Signal(Signal::newId(), $this->table, SignalKind::NotOkay, Audience::Table, $this->now, checkIn: $first->id));
        $this->signals->add(new Signal(Signal::newId(), $this->table, SignalKind::Unsure, Audience::Table, $this->now->modify('+1 second')));

        $this->safety->raise($this->table, $this->ana, SignalKind::AllGood, false, $this->now, $last->id);

        $tally = $this->safety->checkIn($this->table);

        self::assertSame(1, $tally->allGood);
        self::assertSame(0, $tally->unsure);
        self::assertSame(0, $tally->notOkay);
        self::assertFalse($tally->needsAttention());
    }

    public function testTheLastCheckInIsCountedHoweverManySignalsFollowIt(): void
    {
        $asked = $this->safety->raise($this->table, $this->bo, SignalKind::CheckIn, true, $this->now);

        for ($i = 1; $i <= TableSafety::SIGNALS_LIMIT + 5; ++$i) {
            $this->safety->raise($this->table, $this->ana, 0 === $i % 5 ? SignalKind::NotOkay : SignalKind::AllGood, false, $this->now->modify(\sprintf('+%d seconds', $i)), $asked->id);
        }

        $tally = $this->safety->checkIn($this->table);

        self::assertEquals($this->now, $tally->askedAt);
        self::assertSame(TableSafety::SIGNALS_LIMIT + 5, $tally->answers());
        self::assertSame(21, $tally->notOkay);
        self::assertCount(TableSafety::SIGNALS_LIMIT, $this->safety->signals($this->table, true));
    }

    public function testStarsAndWishesAreGatheredWithoutTheirAuthors(): void
    {
        $feedback = $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['the heist'], ['zeppelins']), $this->now);
        $this->safety->giveFeedback($this->table, 's1', $this->bo, new StarsAndWishes(['apples']), $this->now);

        self::assertSame('s1', $feedback->session);
        self::assertSame($this->ana, $feedback->participant);
        self::assertFalse($this->safety->feedback($this->table, 's1')->hasEnoughAnswers());

        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes(['Bards']), $this->now);

        $summary = $this->safety->feedback($this->table, 's1');
        self::assertSame(['apples', 'Bards', 'the heist'], $summary->stars);
        self::assertSame(['zeppelins'], $summary->wishes);
        self::assertSame(3, $summary->respondents);
    }

    public function testTheSummaryHoldsTheFirstAnswersGivenInWholeGroups(): void
    {
        $this->safety->giveFeedback($this->table, 's1', $this->bo, new StarsAndWishes(['first']), $this->now);
        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes(['second']), $this->now->modify('+1 minute'));
        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'dee'), new StarsAndWishes(['third']), $this->now);
        $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['last']), $this->now);

        self::assertSame(['first', 'second', 'third'], $this->safety->feedback($this->table, 's1')->stars);
    }

    public function testChangingOnesStarsAndWishesKeepsOnesPlaceInTheGroups(): void
    {
        $this->giveFour();
        $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['a2']), $this->now->modify('+4 minutes'));

        $summary = $this->safety->feedback($this->table, 's1');

        self::assertSame(['a2', 'b', 'c'], $summary->stars);
        self::assertSame(3, $summary->respondents);
    }

    public function testTakingBackOnesStarsAndWishesHidesTheirGroup(): void
    {
        $this->giveFour();
        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes(), $this->now->modify('+4 minutes'));
        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'eve'), new StarsAndWishes(['e']), $this->now->modify('+5 minutes'));

        self::assertSame([], $this->safety->feedback($this->table, 's1')->stars);
        self::assertSame(0, $this->safety->feedback($this->table, 's1')->respondents);

        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'fay'), new StarsAndWishes(['f']), $this->now->modify('+6 minutes'));

        self::assertSame(['d', 'e', 'f'], $this->safety->feedback($this->table, 's1')->stars);

        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes(['c2']), $this->now->modify('+7 minutes'));

        self::assertSame(['a', 'b', 'c2', 'd', 'e', 'f'], $this->safety->feedback($this->table, 's1')->stars);
        self::assertSame(6, $this->safety->feedback($this->table, 's1')->respondents);
    }

    public function testAnErasureNeverShowsTheStarsAndWishesOfTheOneWhoWaits(): void
    {
        $this->giveFour();
        $this->safety->erase($this->ana);

        self::assertSame([], $this->safety->feedback($this->table, 's1')->stars);

        foreach (['eve' => 'e', 'finn' => 'f'] as $participant => $star) {
            $this->now = $this->now->modify('+1 hour');
            $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', $participant), new StarsAndWishes([$star]), $this->now);
        }

        self::assertSame(['d', 'e', 'f'], $this->safety->feedback($this->table, 's1')->stars);
    }

    public function testEmptyStarsAndWishesGivenFirstTakeNoPlace(): void
    {
        $nothing = $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'zed'), new StarsAndWishes(), $this->now->modify('-1 minute'));
        $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['a']), $this->now);
        $this->safety->giveFeedback($this->table, 's1', $this->bo, new StarsAndWishes(['b']), $this->now);
        $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes(['c']), $this->now);

        self::assertTrue($nothing->starsAndWishes->isEmpty());
        self::assertSame(['a', 'b', 'c'], $this->safety->feedback($this->table, 's1')->stars);
    }

    public function testTheApplicationChoosesTheFeedbackThreshold(): void
    {
        $safety = new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), feedbackThreshold: 1);
        $safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['the heist']), $this->now);

        self::assertSame(['the heist'], $safety->feedback($this->table, 's1')->stars);

        $this->expectException(InvalidAnswer::class);

        new TableSafety(Catalogues::small(), $this->tables, $this->participations, $this->signals, new InMemoryFeedbackStore(), feedbackThreshold: 0);
    }

    public function testAFeedbackSessionHasAKey(): void
    {
        $this->expectException(InvalidAnswer::class);

        $this->safety->feedback($this->table, 'Session 1');
    }

    public function testAParticipantIsExportedAndErased(): void
    {
        $this->safety->configure($this->table, TableSettings::defaults()->withNamedSignals(true));
        $this->safety->answerLinesAndVeils($this->table, $this->ana, LinesAndVeils::none()->with('gore', Boundary::Line), $this->now);
        $this->safety->answerConsent($this->table, $this->ana, ConsentChecklist::none()->with('spiders', ConsentLevel::Red), $this->now);
        $this->safety->answerSessionZero($this->table, $this->ana, ['tone' => 'dark'], $this->now);

        $signal = $this->safety->raise($this->table, $this->ana, SignalKind::XCard, false, $this->now);
        $this->safety->giveFeedback($this->table, 's1', $this->ana, new StarsAndWishes(['a'], ['b']), $this->now);
        $this->safety->answerLinesAndVeils($this->table, $this->bo, LinesAndVeils::none()->with('gore', Boundary::Veil), $this->now);

        self::assertSame([
            'participations' => [[
                'table' => 'table:7',
                'lines_and_veils' => ['gore' => 'line'],
                'consent' => ['spiders' => 'red'],
                'session_zero' => ['tone' => 'dark'],
                'session_zero_questions' => [],
                'first_answered_at' => '2026-11-12T20:00:00+00:00',
                'updated_at' => '2026-11-12T20:00:00+00:00',
            ]],
            'signals' => [$signal->toArray()],
            'feedback' => [['table' => 'table:7', 'session' => 's1', 'stars' => ['a'], 'wishes' => ['b'], 'first_given_at' => '2026-11-12T20:00:00+00:00', 'given_at' => '2026-11-12T20:00:00+00:00']],
        ], $this->safety->export($this->ana));

        $this->safety->erase($this->ana);
        $this->safety->erase($this->ana);

        self::assertSame(['participations' => [], 'signals' => [], 'feedback' => []], $this->safety->export($this->ana));
        self::assertEquals([$signal->anonymous()], $this->signals->recent($this->table));
        self::assertSame(0, $this->safety->agreement($this->table)->respondents);
        self::assertSame(['gore'], $this->safety->agreement($this->table)->veils());
    }

    public function testTheExportTellsTheQuestionsAsTheyWereAsked(): void
    {
        $asks = static fn (Question $question): TableSettings => TableSettings::defaults()->withSessionZero(new Template('own', [$question, new Question('tone', QuestionKind::Text)]));
        $other = ResourceReference::of('table', '8');
        $this->safety->configure($this->table, $asks(new Question('own-1', QuestionKind::Choices, 'Which snacks?', ['chips' => 'Chips', 'fruit' => null, 'nuts' => 'Nuts'])));
        $this->safety->configure($other, $asks(new Question('own-1', QuestionKind::Text, 'Who drives?')));
        $this->safety->answerSessionZero($this->table, $this->ana, ['own-1' => ['chips', 'fruit'], 'tone' => 'dark'], $this->now);
        $this->safety->answerSessionZero($other, $this->ana, ['own-1' => 'Me'], $this->now);
        $this->safety->configure($this->table, TableSettings::defaults());

        $exported = array_column($this->safety->export($this->ana)['participations'], null, 'table');

        self::assertSame(['own-1' => ['chips', 'fruit'], 'tone' => 'dark'], $exported['table:7']['session_zero']);
        self::assertSame(['own-1' => ['prompt' => 'Which snacks?', 'options' => ['chips' => 'Chips', 'fruit' => 'fruit']]], $exported['table:7']['session_zero_questions']);
        self::assertSame(['own-1' => ['prompt' => 'Who drives?', 'options' => []]], $exported['table:8']['session_zero_questions']);
    }

    /**
     * @param array<string, string> $answers
     *
     * @return array<string, string>
     */
    private function sorted(array $answers): array
    {
        ksort($answers);

        return $answers;
    }

    /**
     * Ana, Bo, Cy and Dee give their stars a minute apart: the first three make the first group, Dee waits for hers.
     */
    private function giveFour(): void
    {
        foreach (['ana' => 'a', 'bo' => 'b', 'cy' => 'c', 'dee' => 'd'] as $participant => $star) {
            $this->safety->giveFeedback($this->table, 's1', ResourceReference::of('member', $participant), new StarsAndWishes([$star]), $this->now);
            $this->now = $this->now->modify('+1 minute');
        }

        $this->now = new DateTimeImmutable('2026-11-12 20:00:00 UTC');

        self::assertSame(['a', 'b', 'c'], $this->safety->feedback($this->table, 's1')->stars);
    }
}
