<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use DateTimeImmutable;
use Phil\SpacedRepetition\Card;
use Phil\SpacedRepetition\CardState;
use Phil\SpacedRepetition\Parameters;
use Phil\SpacedRepetition\Rating;
use Phil\SpacedRepetition\Scheduler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\Exception\StudyRefused;
use Tilttek\Flashcards\Exception\UnknownFlashcard;
use Tilttek\Flashcards\Study;
use Tilttek\Flashcards\StudyItem;
use Tilttek\Flashcards\StudySession;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;

#[CoversClass(Study::class)]
#[CoversClass(StudyItem::class)]
#[CoversClass(StudySession::class)]
#[CoversClass(StudyRefused::class)]
final class StudyTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-01 10:00:00 UTC');
    }

    private function deck(int $cards = 5): Deck
    {
        $list = [];

        for ($i = 1; $i <= $cards; ++$i) {
            $list[] = Material::card('custom/c'.$i, 'Front '.$i, 'Back '.$i);
        }

        return new Deck('deck', Material::text('Deck'), $list);
    }

    private function reviewed(string $id, string $due, float $stability = 10.0): Card
    {
        $dueAt = new DateTimeImmutable($due);

        return new Card($id, CardState::Review, $dueAt, $stability, 5.0, $dueAt->modify('-10 days'), reps: 3);
    }

    /**
     * @return list<string>
     */
    private function ids(StudySession $session): array
    {
        return array_map(static fn (StudyItem $item): string => $item->flashcard->id, $session->items);
    }

    public function testAFirstSessionShowsNewCardsInTheDeckOrderUpToTheLimit(): void
    {
        $session = new Study()->session($this->deck(), [], $this->now, newLimit: 3);

        self::assertSame(['custom/c1', 'custom/c2', 'custom/c3'], $this->ids($session));
        self::assertSame(5, $session->unseen);
        self::assertSame(0, $session->due);
        self::assertCount(3, $session);
        self::assertFalse($session->isEmpty());
        self::assertSame($session->items[0], $session->first());
        self::assertSame($session->items, iterator_to_array($session));
        self::assertTrue($session->items[0]->isNew());
        self::assertSame('custom/c1', $session->items[0]->schedule->id);
        self::assertEquals($this->now, $session->items[0]->schedule->due);
    }

    public function testTheDefaultLimitsShowTwentyNewCards(): void
    {
        self::assertCount(20, new Study()->session($this->deck(25), [], $this->now));
    }

    public function testTheDefaultLimitsShowTwoHundredDueReviews(): void
    {
        $schedules = [];

        for ($i = 1; $i <= 201; ++$i) {
            $schedules[] = $this->reviewed('custom/c'.$i, '2026-11-30 10:00:00 UTC');
        }

        $session = new Study()->session($this->deck(201), $schedules, $this->now);

        self::assertCount(200, $session);
        self::assertSame(201, $session->due);
    }

    public function testDueReviewsComeBeforeNewCardsTheMostLikelyForgottenFirst(): void
    {
        $schedules = [
            $this->reviewed('custom/c2', '2026-11-30 10:00:00 UTC', 30.0),
            $this->reviewed('custom/c3', '2026-11-30 10:00:00 UTC', 2.0),
            $this->reviewed('custom/c4', '2026-12-05 10:00:00 UTC'),
        ];

        $session = new Study()->session($this->deck(), $schedules, $this->now);

        self::assertSame(['custom/c3', 'custom/c2', 'custom/c1', 'custom/c5'], $this->ids($session));
        self::assertSame(2, $session->due);
        self::assertSame(2, $session->unseen);
        self::assertFalse($session->items[0]->isNew());
        self::assertSame($schedules[1], $session->items[0]->schedule);
    }

    public function testTheReviewLimitCutsTheDueReviewsButNotTheirCount(): void
    {
        $schedules = [
            $this->reviewed('custom/c1', '2026-11-30 10:00:00 UTC', 30.0),
            $this->reviewed('custom/c2', '2026-11-30 10:00:00 UTC', 2.0),
        ];

        $session = new Study()->session($this->deck(2), $schedules, $this->now, 1, 0);

        self::assertSame(['custom/c2'], $this->ids($session));
        self::assertSame(2, $session->due);
        self::assertSame(0, $session->unseen);
    }

    public function testACardDueExactlyNowIsDue(): void
    {
        $session = new Study()->session($this->deck(1), [$this->reviewed('custom/c1', '2026-12-01 10:00:00 UTC')], $this->now);

        self::assertSame(1, $session->due);
        self::assertSame(['custom/c1'], $this->ids($session));
    }

    public function testNothingDueGivesAnEmptySession(): void
    {
        $session = new Study()->session($this->deck(1), [$this->reviewed('custom/c1', '2026-12-09 10:00:00 UTC')], $this->now);

        self::assertTrue($session->isEmpty());
        self::assertNull($session->first());
        self::assertCount(0, $session);
        self::assertSame(0, $session->due);
        self::assertSame(0, $session->unseen);
    }

    public function testAScheduleOfACardNoLongerInTheDeckIsLeftOut(): void
    {
        $session = new Study()->session($this->deck(1), [$this->reviewed('custom/gone', '2026-11-30 10:00:00 UTC')], $this->now);

        self::assertSame(['custom/c1'], $this->ids($session));
        self::assertSame(0, $session->due);
    }

    public function testACardWithTwoSchedulesIsRefused(): void
    {
        $this->expectException(StudyRefused::class);
        $this->expectExceptionMessageIsOrContains('The card "custom/c1" has two schedules.');

        new Study()->session($this->deck(), [Card::new('custom/c1', $this->now), Card::new('custom/c1', $this->now)], $this->now);
    }

    public function testAScheduleOfAnotherDeckTwiceIsRefusedToo(): void
    {
        $this->expectException(StudyRefused::class);

        new Study()->session($this->deck(), [Card::new('custom/gone', $this->now), Card::new('custom/gone', $this->now)], $this->now);
    }

    public function testTheLimitsMayBeFromZeroToTheMost(): void
    {
        $study = new Study();

        self::assertCount(0, $study->session($this->deck(), [], $this->now, 0, 0));
        self::assertCount(5, $study->session($this->deck(), [], $this->now, Study::MAX_LIMIT, Study::MAX_LIMIT));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function badLimits(): iterable
    {
        yield 'negative reviews' => [-1, 0];
        yield 'too many reviews' => [10_001, 0];
        yield 'negative new cards' => [0, -1];
        yield 'too many new cards' => [0, 10_001];
    }

    #[DataProvider('badLimits')]
    public function testALimitOutOfBoundsIsRefused(int $reviews, int $new): void
    {
        $this->expectException(StudyRefused::class);
        $this->expectExceptionMessageIsOrContains('The limits of a session are from 0 to 10000.');

        new Study()->session($this->deck(), [], $this->now, $reviews, $new);
    }

    public function testASessionReadsAtMostTheMostSchedules(): void
    {
        $now = $this->now;
        $schedules = (static function () use ($now): iterable {
            for ($i = 0; $i <= Study::MAX_SCHEDULES; ++$i) {
                yield Card::new('custom/other'.$i, $now);
            }
        })();

        $this->expectException(StudyRefused::class);
        $this->expectExceptionMessageIsOrContains('A session reads at most 100000 schedules.');

        new Study()->session($this->deck(), $schedules, $this->now);
    }

    public function testASessionReadsTheMostSchedules(): void
    {
        $now = $this->now;
        $schedules = (static function () use ($now): iterable {
            for ($i = 1; $i < Study::MAX_SCHEDULES; ++$i) {
                yield Card::new('custom/other'.$i, $now);
            }

            yield Card::new('custom/c1', $now->modify('-1 day'));
        })();

        $session = new Study()->session($this->deck(1), $schedules, $this->now);

        self::assertEquals($this->now->modify('-1 day'), $session->items[0]->schedule->due);
    }

    public function testAnAnswerGivesTheNewScheduleAndItsLog(): void
    {
        $study = new Study();
        $item = $study->session($this->deck(), [], $this->now)->items[0];
        $outcome = $study->answer($item, Rating::Good, $this->now, 4_200);

        self::assertSame('custom/c1', $outcome->card->id);
        self::assertSame(CardState::Learning, $outcome->card->state);
        self::assertSame(600, $outcome->waitSeconds());
        self::assertSame(Rating::Good, $outcome->log->rating);
        self::assertSame(4_200, $outcome->log->durationMs);
        self::assertNull($study->answer($item, Rating::Good, $this->now)->log->durationMs);
    }

    public function testTheStudyUsesTheSchedulerItIsGiven(): void
    {
        $study = new Study(new Scheduler(new Parameters(learningSteps: [120])));
        $item = $study->session($this->deck(), [], $this->now)->items[0];

        self::assertSame(120, $study->answer($item, Rating::Again, $this->now)->waitSeconds());
        self::assertSame(120, $study->waits($item, $this->now)[1]);
    }

    public function testTheWaitsOfTheFourAnswers(): void
    {
        $study = new Study();
        $item = $study->session($this->deck(), [], $this->now)->items[0];
        $waits = $study->waits($item, $this->now);

        self::assertSame([1, 2, 3, 4], array_keys($waits));
        self::assertSame(60, $waits[1]);
        self::assertSame(600, $waits[3]);
        self::assertGreaterThanOrEqual(86_400, $waits[4]);
    }

    public function testForgettingSendsOnlyTheChangedCardsBackToNew(): void
    {
        $schedules = [
            $this->reviewed('custom/c1', '2026-12-05 10:00:00 UTC'),
            $this->reviewed('custom/c2', '2026-12-05 10:00:00 UTC'),
            $this->reviewed('custom/c3', '2026-12-05 10:00:00 UTC'),
        ];

        $forgotten = new Study()->forget($schedules, ['custom/c1', 'custom/c3', 'custom/unknown'], $this->now);

        self::assertCount(2, $forgotten);
        self::assertSame('custom/c1', $forgotten[0]->id);
        self::assertSame('custom/c3', $forgotten[1]->id);
        self::assertSame(CardState::New, $forgotten[0]->state);
        self::assertSame(3, $forgotten[0]->reps);
        self::assertEquals($this->now, $forgotten[1]->due);
    }

    public function testAnItemOutsideASession(): void
    {
        $study = new Study();
        $deck = $this->deck();
        $new = $study->item($deck, 'custom/c2', null, $this->now);

        self::assertSame($deck->get('custom/c2'), $new->flashcard);
        self::assertTrue($new->isNew());
        self::assertSame('custom/c2', $new->schedule->id);
        self::assertEquals($this->now, $new->schedule->due);

        $schedule = $this->reviewed('custom/c2', '2026-12-05 10:00:00 UTC');

        self::assertSame($schedule, $study->item($deck, 'custom/c2', $schedule, $this->now)->schedule);
    }

    public function testAnItemWithAnotherCardsScheduleIsRefused(): void
    {
        $this->expectException(StudyRefused::class);
        $this->expectExceptionMessageIsOrContains('The schedule "custom/c1" is not the card "custom/c2".');

        new Study()->item($this->deck(), 'custom/c2', Card::new('custom/c1', $this->now), $this->now);
    }

    public function testAnItemOfAnUnknownCardIsRefused(): void
    {
        $this->expectException(UnknownFlashcard::class);

        new Study()->item($this->deck(), 'custom/none', null, $this->now);
    }
}
