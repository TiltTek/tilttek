<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Build;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\Build\Application;
use Tilttek\Progression\Build\Build;
use Tilttek\Progression\Build\Draft;
use Tilttek\Progression\Build\Drafts;
use Tilttek\Progression\Build\Flaw;
use Tilttek\Progression\Build\Problem;
use Tilttek\Progression\Exception\DraftRefused;
use Tilttek\Progression\Exception\InvalidProgression;

#[CoversClass(Drafts::class)]
#[CoversClass(Draft::class)]
#[CoversClass(Application::class)]
#[CoversClass(Problem::class)]
#[CoversClass(Flaw::class)]
#[CoversClass(DraftRefused::class)]
final class DraftsTest extends TestCase
{
    private DateTimeImmutable $now;

    private ResourceReference $character;

    private ResourceReference $master;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-16 20:00 UTC');
        $this->character = ResourceReference::of('character', 'aldric');
        $this->master = ResourceReference::of('user', '7');
    }

    private function drafts(bool $refunds = false): Drafts
    {
        return Drafts::of(CatalogTest::catalog($refunds), $this->character)
            ->save('fighter', 'Fighter', Build::of(['sword' => 2, 'herbs' => 1]), $this->now)
            ->save('healer', 'Healer', Build::of(['herbs' => 1, 'healing' => 2]), $this->now);
    }

    public function testSeveralDraftsSpendTheSameExperience(): void
    {
        $drafts = $this->drafts();

        self::assertSame($this->character, $drafts->subject);
        self::assertSame([], $drafts->applied->ranks);
        self::assertNull($drafts->application);
        self::assertSame(['fighter', 'healer'], array_map(static fn (Draft $draft): string => $draft->name, $drafts->drafts()));
        self::assertSame([], $drafts->problems('fighter', 12));
        self::assertSame([], $drafts->problems('healer', 12));
        self::assertSame(12, $drafts->unspent(12));
        self::assertTrue($drafts->has('healer'));
        self::assertFalse($drafts->has('rogue'));
    }

    public function testEachSaveIsTheNextVersion(): void
    {
        $later = $this->now->modify('+1 hour');
        $drafts = $this->drafts()->save('fighter', 'Fighter, sharper', Build::of(['sword' => 3, 'herbs' => 1]), $later);
        $fighter = $drafts->draft('fighter');

        self::assertSame(2, $fighter->version);
        self::assertSame('Fighter, sharper', $fighter->label);
        self::assertSame(3, $fighter->build->rank('sword'));
        self::assertSame($later, $fighter->savedAt);
        self::assertFalse($fighter->isTrial());
        self::assertNull($fighter->trialBudget);
        self::assertSame(1, $drafts->draft('healer')->version);
        self::assertSame(1, $drafts->discard('fighter')->save('fighter', 'Again', Build::empty(), $later)->draft('fighter')->version);
        self::assertSame(['healer'], array_map(static fn (Draft $draft): string => $draft->name, $drafts->discard('fighter')->discard('rogue')->drafts()));
    }

    public function testTheGameMasterAppliesADraftThatHoldsTogether(): void
    {
        $drafts = $this->drafts()->save('fighter', 'Fighter', Build::of(['sword' => 2, 'herbs' => 1]), $this->now)->apply('fighter', 8, $this->master, $this->now);

        self::assertSame(['herbs' => 1, 'sword' => 2], $drafts->applied->ranks);
        self::assertEquals(new Application('fighter', 2, $this->master, $this->now), $drafts->application);
        self::assertFalse($drafts->has('fighter'));
        self::assertTrue($drafts->has('healer'));
        self::assertSame(0, $drafts->unspent(8));
        self::assertSame(4, $drafts->unspent(12));
    }

    public function testAGameWithoutRefundsKeepsTheRanksApplied(): void
    {
        $drafts = $this->drafts()->apply('fighter', 8, $this->master, $this->now);

        self::assertEquals([
            new Problem(Flaw::Refund, 'sword', '"sword" keeps the 2 ranks applied: the game does not refund.'),
        ], $drafts->problems('healer', 20));
        self::assertSame([], $drafts->save('more', 'More', Build::of(['sword' => 3, 'herbs' => 1]), $this->now)->problems('more', 20));
        self::assertSame([], $this->drafts(true)->apply('fighter', 8, $this->master, $this->now)->problems('healer', 20));
    }

    public function testTheProblemsOfADraftAreNamed(): void
    {
        $drafts = Drafts::of(CatalogTest::catalog(), $this->character)->save('wild', 'Wild', Build::of(['magic' => 1, 'sword' => 4, 'duel' => 1, 'healing' => 1]), $this->now);

        self::assertEquals([
            new Problem(Flaw::Unmet, 'duel', '"duel" requires "herbs".'),
            new Problem(Flaw::Unmet, 'healing', '"healing" requires "herbs".'),
            new Problem(Flaw::Unknown, 'magic', 'The catalog of "larp" has no "magic".'),
            new Problem(Flaw::TooManyRanks, 'sword', '"sword" has 3 ranks at most, not 4.'),
            new Problem(Flaw::OverBudget, null, 'The build costs 21, more than the 20 experience it spends.'),
        ], $drafts->problems('wild', 20));
        self::assertCount(4, $drafts->problems('wild', 21));
    }

    public function testAFlawedDraftIsRefused(): void
    {
        try {
            $this->drafts()->apply('fighter', 7, $this->master, $this->now);
            self::fail('The draft was applied.');
        } catch (DraftRefused $draftRefused) {
            self::assertSame('Draft "fighter" does not hold together: The build costs 8, more than the 7 experience it spends.', $draftRefused->getMessage());
            self::assertEquals([new Problem(Flaw::OverBudget, null, 'The build costs 8, more than the 7 experience it spends.')], $draftRefused->problems);
        }
    }

    public function testATrialCharacterSpendsItsOwnBudgetAndIsNeverApplied(): void
    {
        $drafts = $this->drafts()->apply('fighter', 8, $this->master, $this->now)->save('trial', 'Try the healer', Build::of(['herbs' => 1, 'healing' => 2]), $this->now, 12);
        $trial = $drafts->draft('trial');

        self::assertTrue($trial->isTrial());
        self::assertSame(12, $trial->trialBudget);
        self::assertSame([], $drafts->problems('trial', 0));
        self::assertEquals([new Problem(Flaw::OverBudget, null, 'The build costs 12, more than the 11 experience it spends.')], $drafts->save('trial', 'Short', $trial->build, $this->now, 11)->problems('trial', 1_000));

        try {
            $drafts->apply('trial', 1_000, $this->master, $this->now);
            self::fail('The trial character was applied.');
        } catch (DraftRefused $draftRefused) {
            self::assertSame('Draft "trial" is a trial character: it is never applied.', $draftRefused->getMessage());
            self::assertSame([], $draftRefused->problems);
        }
    }

    public function testTheBoundsOfTheDraftsAreKept(): void
    {
        $drafts = Drafts::of(CatalogTest::catalog(), $this->character);

        foreach (range(1, Drafts::MAX_DRAFTS) as $index) {
            $drafts = $drafts->save('d'.$index, str_repeat('é', Drafts::MAX_LABEL), Build::empty(), $this->now, 1 === $index % 2 ? 0 : Drafts::MAX_TRIAL_BUDGET);
        }

        self::assertCount(Drafts::MAX_DRAFTS, $drafts->save('d1', 'Again', Build::empty(), $this->now)->drafts());

        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('A character has 10 drafts at most: discard one first.');

        $drafts->save('extra', 'Extra', Build::empty(), $this->now);
    }

    /**
     * @return iterable<string, array{string, string, ?int, string}>
     */
    public static function badDrafts(): iterable
    {
        yield 'name' => ['Fighter', 'F', null, 'is not a draft name'];
        yield 'blank label' => ['f', ' ', null, 'The label of draft "f" is one line of 1 to 200 characters, not blank.'];
        yield 'long label' => ['f', str_repeat('a', Drafts::MAX_LABEL + 1), null, 'The label of draft "f"'];
        yield 'not UTF-8' => ['f', "\xFF", null, 'The label of draft "f"'];
        yield 'two lines' => ['f', "A\nB", null, 'The label of draft "f"'];
        yield 'negative budget' => ['f', 'F', -1, 'The budget of trial character "f" is 0 to 1000000000.'];
        yield 'high budget' => ['f', 'F', Drafts::MAX_TRIAL_BUDGET + 1, 'The budget of trial character "f"'];
    }

    #[DataProvider('badDrafts')]
    public function testADraftOutOfItsShapeIsRefused(string $name, string $label, ?int $budget, string $message): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains($message);

        Drafts::of(CatalogTest::catalog(), $this->character)->save($name, $label, Build::empty(), $this->now, $budget);
    }

    public function testAnUnknownDraftIsRefused(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('There is no draft "rogue".');

        $this->drafts()->apply('rogue', 10, $this->master, $this->now);
    }

    public function testDraftsAreRestoredAsTheyWere(): void
    {
        $drafts = $this->drafts()->save('fighter', 'Fighter', Build::of(['sword' => 1]), $this->now)->apply('healer', 12, $this->master, $this->now);
        $restored = Drafts::restored($drafts->catalog, $drafts->subject, $drafts->applied, $drafts->application, ...$drafts->drafts());

        self::assertEquals($drafts, $restored);
        self::assertSame(2, $restored->draft('fighter')->version);
        self::assertSame([], Drafts::restored($drafts->catalog, $drafts->subject, Build::empty(), $drafts->application)->applied->ranks);
    }

    public function testRanksWithoutAnApplicationAreRefused(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('Only a build the game master applied holds ranks.');

        Drafts::restored(CatalogTest::catalog(), $this->character, Build::of(['sword' => 1]), null);
    }

    public function testADraftTwiceIsRefused(): void
    {
        $draft = new Draft('a', 'A', 1, Build::empty(), $this->now);

        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('Draft "a" comes twice.');

        Drafts::restored(CatalogTest::catalog(), $this->character, Build::empty(), null, $draft, $draft);
    }

    public function testAVersionBelowOneIsRefused(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('The version of draft "a" is 1 or more.');

        Drafts::restored(CatalogTest::catalog(), $this->character, Build::empty(), null, new Draft('a', 'A', 0, Build::empty(), $this->now));
    }

    public function testARestoredDraftIsChecked(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('The label of draft "a"');

        Drafts::restored(CatalogTest::catalog(), $this->character, Build::empty(), null, new Draft('a', '', 1, Build::empty(), $this->now));
    }
}
