<?php

declare(strict_types=1);

namespace Tilttek\GmTips\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\GmTips\Advice;
use Tilttek\GmTips\Advisor;
use Tilttek\GmTips\BuiltInTips;
use Tilttek\GmTips\Exception\InvalidTip;
use Tilttek\GmTips\Moment;
use Tilttek\GmTips\Situation;
use Tilttek\GmTips\Tag;
use Tilttek\GmTips\Tip;
use Tilttek\GmTips\TipBook;

#[CoversClass(Advisor::class)]
#[CoversClass(Advice::class)]
final class AdvisorTest extends TestCase
{
    public function testATipIsPickedWhenItSharesATagAndFitsTheMoment(): void
    {
        $advisor = new Advisor(TipBook::of(
            new Tip('quiet', 'Quiet', 'Advice.', ['quiet-player'], [Moment::Play]),
            new Tip('prep', 'Prep', 'Advice.', ['quiet-player'], [Moment::Preparation]),
            new Tip('fight', 'Fight', 'Advice.', ['dragging-fight']),
        ));

        $advice = $advisor->advise(Situation::at(Moment::Play, 'quiet-player'));

        self::assertCount(1, $advice);
        self::assertSame('quiet', $advice[0]->tip->id);
        self::assertSame(['quiet-player'], $advice[0]->matchedTags);
        self::assertSame([], $advisor->advise(Situation::at(Moment::Closing, 'quiet-player')));
    }

    public function testTheTipsThatShareMoreTagsComeFirst(): void
    {
        $advisor = new Advisor(TipBook::of(
            new Tip('one', 'One', 'Advice.', ['dragging-fight']),
            new Tip('two', 'Two', 'Advice.', ['low-energy', 'dragging-fight']),
            new Tip('other', 'Other', 'Advice.', ['low-energy']),
        ));

        $advice = $advisor->advise(Situation::at(Moment::Play, 'dragging-fight', 'low-energy'), 1);

        self::assertCount(1, $advice);
        self::assertSame('two', $advice[0]->tip->id);
        self::assertSame(['low-energy', 'dragging-fight'], $advice[0]->matchedTags);
    }

    public function testTheSameSeedGivesTheSameOrderAndAnotherSeedVariesIt(): void
    {
        $advisor = new Advisor($this->bookOfTies());
        $situation = Situation::at(Moment::Play, 'off-script');

        self::assertSame(['b', 'd', 'a', 'e', 'c'], $this->ids($advisor->advise($situation, 5)));
        self::assertSame(['b', 'd', 'a', 'e', 'c'], $this->ids($advisor->advise($situation, 5)));
        self::assertSame(['c', 'd', 'b', 'a', 'e'], $this->ids($advisor->advise($situation, 5, 'session-2')));
        self::assertSame(['b', 'd'], $this->ids($advisor->advise($situation, 2)));
    }

    public function testAHashThatReadsAsANumberIsOrderedAsText(): void
    {
        $advice = new Advisor(BuiltInTips::english())->advise(Situation::at(Moment::Play, Tag::OFF_SCRIPT), 3, '895');

        self::assertSame(['let-the-dice-answer', 'yes-with-a-cost', 'prepare-situations'], $this->ids($advice));
    }

    public function testTheTipsAlreadyShownAreLeftOut(): void
    {
        $advisor = new Advisor($this->bookOfTies());

        self::assertSame(['a', 'c'], $this->ids($advisor->advise(Situation::at(Moment::Play, 'off-script'), 3, '', ['b', 'd', 'e'])));
    }

    public function testTheDefaultLimitIsThree(): void
    {
        self::assertCount(3, new Advisor($this->bookOfTies())->advise(Situation::at(Moment::Play, 'off-script')));
    }

    public function testAnAdvisorGivesUpToFiftyTips(): void
    {
        $tips = array_map(static fn (int $i): Tip => new Tip('tip-'.$i, 'Tip', 'Advice.', ['off-script']), range(1, Advisor::MAX_LIMIT + 1));
        $advisor = new Advisor(TipBook::of(...$tips));

        self::assertCount(Advisor::MAX_LIMIT, $advisor->advise(Situation::at(Moment::Play, 'off-script'), Advisor::MAX_LIMIT));
    }

    #[TestWith([0])]
    #[TestWith([51])]
    public function testALimitOutOfItsBoundsIsRefused(int $limit): void
    {
        $this->expectExceptionObject(InvalidTip::because(\sprintf('An advisor gives 1 to 50 tips, not %d.', $limit)));

        new Advisor($this->bookOfTies())->advise(Situation::at(Moment::Play, 'off-script'), $limit);
    }

    public function testTheLimitIsCheckedEvenWhenNoTipMatches(): void
    {
        $this->expectException(InvalidTip::class);

        new Advisor(TipBook::empty())->advise(Situation::at(Moment::Play, 'off-script'), 0);
    }

    private function bookOfTies(): TipBook
    {
        return TipBook::of(...array_map(static fn (string $id): Tip => new Tip($id, strtoupper($id), 'Advice.', ['off-script']), ['a', 'b', 'c', 'd', 'e']));
    }

    /**
     * @param list<Advice> $advice
     *
     * @return list<string>
     */
    private function ids(array $advice): array
    {
        return array_map(static fn (Advice $one): string => $one->tip->id, $advice);
    }
}
