<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Sticker;

#[CoversClass(Element::class)]
#[CoversClass(Sticker::class)]
#[CoversClass(Occasion::class)]
#[CoversClass(Envelope::class)]
#[CoversClass(PermanentChange::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidLegacyCampaign::class)]
final class ValuesTest extends TestCase
{
    public function testAnElementKeepsItsValues(): void
    {
        $element = new Element('city-7', 'campaign-1', 'city', 'Port Alder', true);

        self::assertSame('city-7', $element->id);
        self::assertSame('campaign-1', $element->campaign);
        self::assertSame('city', $element->kind);
        self::assertSame('Port Alder', $element->name);
        self::assertTrue($element->unlockedFromStart);
        self::assertFalse(new Element('e', 'c', 'rule', 'R')->unlockedFromStart);
        self::assertSame(['id' => 'city-7', 'kind' => 'city', 'name' => 'Port Alder', 'unlockedFromStart' => true], $element->jsonSerialize());
    }

    public function testIdentifiersFollowTheShapeOfPlayerKnowledge(): void
    {
        $longest = 'a'.str_repeat('B9_.:-', 21).'x';
        self::assertSame(128, \strlen($longest));
        self::assertSame($longest, new Element($longest, 'c', 'k', 'n')->id);

        foreach (['', '9a', 'a b', 'a@b', $longest.'x', "a\n"] as $refused) {
            $this->refused(static fn (): Element => new Element($refused, 'c', 'k', 'n'), 'The identifier of an element is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        }

        $this->refused(static fn (): Element => new Element('e', 'c 1', 'k', 'n'), 'The identifier of a campaign is');
    }

    public function testKindsAndStickersAreSlugs(): void
    {
        $longest = str_repeat('a', 64);
        self::assertSame($longest, new Element('e', 'c', $longest, 'n')->kind);
        self::assertSame('scar-2', new Sticker('scar-2')->slug);

        foreach (['', 'A', 'a--b', '-a', 'a-', 'a_b', $longest.'a'] as $refused) {
            $this->refused(static fn (): Element => new Element('e', 'c', $refused, 'n'), 'The kind of an element is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.');
        }

        $this->refused(static fn (): Sticker => new Sticker('Scar'), 'The slug of a sticker is lowercase');
    }

    public function testNamesAreBoundedTextNeverBlank(): void
    {
        $longest = str_repeat('é', 127).'a';
        self::assertSame(255, \strlen($longest));
        self::assertSame($longest, new Element('e', 'c', 'k', $longest)->name);

        foreach (['', '   ', $longest.'a', "a\tb", "a\nb", "\xff"] as $refused) {
            $this->refused(static fn (): Element => new Element('e', 'c', 'k', $refused), 'The name of an element is UTF-8 text without control characters, 255 bytes at most, not blank.');
        }
    }

    public function testAStickerMayCarryAText(): void
    {
        $sticker = new Sticker('scarred', 'Burnt in the siege');

        self::assertSame('Burnt in the siege', $sticker->text);
        self::assertSame('', new Sticker('scarred')->text);
        self::assertSame(['slug' => 'scarred', 'text' => 'Burnt in the siege'], $sticker->jsonSerialize());
        self::assertSame(str_repeat('a', 255), new Sticker('s', str_repeat('a', 255))->text);
        self::assertSame(' ', new Sticker('s', ' ')->text);
        $this->refused(static fn (): Sticker => new Sticker('s', str_repeat('a', 256)), 'The text of a sticker is UTF-8 text without control characters, 255 bytes at most.');
    }

    public function testAnOccasionSaysWhenWhoWhereAndWhy(): void
    {
        $at = new DateTimeImmutable('2026-12-10 20:00 UTC');
        $occasion = new Occasion($at, 'member-gm', 'session-4', 'The siege.');

        self::assertSame($at, $occasion->at);
        self::assertSame('member-gm', $occasion->by);
        self::assertSame('session-4', $occasion->session);
        self::assertSame('The siege.', $occasion->note);

        $quiet = $occasion->forConsequences();
        self::assertSame($at, $quiet->at);
        self::assertSame('member-gm', $quiet->by);
        self::assertSame('session-4', $quiet->session);
        self::assertSame('', $quiet->note);

        $bare = new Occasion($at, 'member-gm');
        self::assertNull($bare->session);
        self::assertSame('', $bare->note);
        self::assertSame(str_repeat('a', 2_000), new Occasion($at, 'm', note: str_repeat('a', 2_000))->note);

        $this->refused(static fn (): Occasion => new Occasion($at, 'm 1'), 'The identifier of a member is');
        $this->refused(static fn (): Occasion => new Occasion($at, 'm', 's 1'), 'The identifier of a session is');
        $this->refused(static fn (): Occasion => new Occasion($at, 'm', note: str_repeat('a', 2_001)), 'The note of a change is UTF-8 text without control characters, 2000 bytes at most.');
    }

    public function testAnEnvelopeHoldsAHiddenTextAndTheElementsItUnlocks(): void
    {
        $condition = Condition::destroyed('city');
        $envelope = new Envelope('env-1', 'campaign-1', 'Open when the city falls', $condition, "Ash.\nThe old gods wake.", ['tomb', 'tomb', 'cult']);

        self::assertSame('env-1', $envelope->id);
        self::assertSame('campaign-1', $envelope->campaign);
        self::assertSame('Open when the city falls', $envelope->label);
        self::assertSame($condition, $envelope->condition);
        self::assertSame("Ash.\nThe old gods wake.", $envelope->content);
        self::assertSame(['tomb', 'cult'], $envelope->unlocks);

        $plain = new Envelope('e', 'c', 'L', $condition);
        self::assertSame('', $plain->content);
        self::assertSame([], $plain->unlocks);
    }

    public function testAnEnvelopeChecksItsValues(): void
    {
        $condition = Condition::manual();
        $sixtyFour = array_map(static fn (int $i): string => 'e'.$i, range(1, 64));

        self::assertCount(64, new Envelope('e', 'c', 'L', $condition, unlocks: $sixtyFour)->unlocks);
        self::assertSame(20_000, \strlen(new Envelope('e', 'c', 'L', $condition, str_repeat('a', 20_000))->content));

        $this->refused(static fn (): Envelope => new Envelope('e 1', 'c', 'L', $condition), 'The identifier of an envelope is');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c 1', 'L', $condition), 'The identifier of a campaign is');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', ' ', $condition), 'The label of an envelope is UTF-8 text without control characters, 255 bytes at most, not blank.');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', "L\n", $condition), 'The label of an envelope is');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', $condition, str_repeat('a', 20_001)), 'The content of an envelope is UTF-8 text without control characters, 20000 bytes at most.');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', $condition, "a\tb"), 'The content of an envelope is');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', $condition, "a\rb"), 'The content of an envelope is');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', $condition, unlocks: [...$sixtyFour, 'e65']), 'An envelope names 64 elements at most.');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', $condition, unlocks: ['a b']), 'The identifier of an element is');
    }

    public function testAPermanentChangeIsNumberedAndSerialized(): void
    {
        $occasion = new Occasion(new DateTimeImmutable('2026-12-10 20:00:00.250 UTC'), 'member-gm', 'session-4', 'Burnt.');
        $sticker = new Sticker('scarred');
        $change = new PermanentChange('campaign-1', 3, ChangeKind::Marked, 'city', $occasion, $sticker, 2);

        self::assertSame('campaign-1', $change->campaign);
        self::assertSame(3, $change->sequence);
        self::assertSame(ChangeKind::Marked, $change->kind);
        self::assertSame('city', $change->subject);
        self::assertSame($occasion, $change->occasion);
        self::assertSame($sticker, $change->sticker);
        self::assertSame(2, $change->cause);
        self::assertSame([
            'sequence' => 3,
            'kind' => 'marked',
            'subject' => 'city',
            'sticker' => $sticker,
            'cause' => 2,
            'week' => null,
            'at' => '2026-12-10T20:00:00.250+00:00',
            'by' => 'member-gm',
            'session' => 'session-4',
            'dueSession' => null,
            'note' => 'Burnt.',
        ], $change->jsonSerialize());

        $first = new PermanentChange('c', 1, ChangeKind::Unlocked, 'e', $occasion);
        self::assertNull($first->sticker);
        self::assertNull($first->cause);
        self::assertSame(1, new PermanentChange('c', 2, ChangeKind::Unlocked, 'e', $occasion, cause: 1)->cause);
    }

    public function testAPermanentChangeChecksItsValues(): void
    {
        $occasion = new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'm');
        $sticker = new Sticker('s');

        $this->refused(static fn (): PermanentChange => new PermanentChange('c 1', 1, ChangeKind::Unlocked, 'e', $occasion), 'The identifier of a campaign is');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::Destroyed, 'e 1', $occasion), 'The identifier of an element is');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::EnvelopeOpened, 'e 1', $occasion), 'The identifier of an envelope is');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 0, ChangeKind::Unlocked, 'e', $occasion), 'The sequence of a change is 1 or more, not 0.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::Marked, 'e', $occasion), 'A change carries a sticker when it marks an element, and only then.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::Unlocked, 'e', $occasion, $sticker), 'A change carries a sticker when it marks an element, and only then.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 2, ChangeKind::Unlocked, 'e', $occasion, cause: 2), 'A change follows from an earlier change of its journal.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 2, ChangeKind::Unlocked, 'e', $occasion, cause: 0), 'A change follows from an earlier change of its journal.');
    }

    public function testAWeekStartsForItsCampaignOnly(): void
    {
        $occasion = new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'm');

        self::assertSame(3, new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c', $occasion, week: 3)->jsonSerialize()['week']);
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::Unlocked, 'e', $occasion, week: 1), 'A change carries a week when it starts one, and only then.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c', $occasion), 'A change carries a week when it starts one, and only then.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::WeekStarted, 'd', $occasion, week: 1), 'A week starts for the campaign of its journal.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c', $occasion, week: 0), 'A week of the calendar is numbered from 1 to 1000.');
        $this->refused(static fn (): PermanentChange => new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c 1', $occasion, week: 1), 'The identifier of a campaign is');
    }

    public function testADateIsOneAnExportCanWrite(): void
    {
        $date = new DateTimeImmutable('2026-12-10 UTC');

        foreach ([0, 9_999] as $year) {
            self::assertSame($year, (int) new Occasion($date->setDate($year, 1, 1), 'm')->at->format('Y'));
        }

        foreach ([-1, 10_000] as $year) {
            $this->refused(static fn (): Occasion => new Occasion($date->setDate($year, 1, 1), 'm'), 'The date of a change is in the years 0 to 9999.');
        }

        self::assertSame(19_800, new Occasion(new DateTimeImmutable('2026-12-10 20:00+05:30'), 'm')->at->getOffset());
        $this->refused(static fn (): Occasion => new Occasion(new DateTimeImmutable('1880-01-01 20:00-05:17:32'), 'm'), 'The date of a change has an offset in whole minutes.');
        $this->refused(static fn (): Occasion => new Occasion(new DateTimeImmutable('1880-01-01 20:00-05:17:01'), 'm'), 'The date of a change has an offset in whole minutes.');
    }

    public function testANameShowsSomething(): void
    {
        foreach (["\u{200B}", "\u{FEFF}", "\u{3000}", "\u{A0}", "\u{3164}", "\u{115F}", "\u{1160}", "\u{FFA0}", "\u{2800}", "\u{301}", " \u{200B}\u{A0}"] as $invisible) {
            $this->refused(static fn (): Element => new Element('e', 'c', 'k', $invisible), 'The name of an element is');
            $this->refused(static fn (): Envelope => new Envelope('e', 'c', $invisible, Condition::manual()), 'The label of an envelope is');
        }

        foreach (["\u{1F469}\u{200D}\u{1F680}", "e\u{301}", '용사', '도시 1'] as $name) {
            self::assertSame($name, new Element('e', 'c', 'k', $name)->name);
        }
    }

    public function testTheLineBreaksOfABrowserAreKeptAsLineFeeds(): void
    {
        self::assertSame("a\nb\n\nc", new Envelope('e', 'c', 'L', Condition::manual(), "a\r\nb\r\n\r\nc")->content);
        self::assertSame(20_000, \strlen(new Envelope('e', 'c', 'L', Condition::manual(), str_repeat("\r\n", 20_000))->content), 'The bound counts what is kept.');
        $this->refused(static fn (): Envelope => new Envelope('e', 'c', 'L', Condition::manual(), str_repeat("\r\n", 20_001)), 'The content of an envelope is');
    }

    /**
     * @param Closure(): mixed $make
     * @param non-empty-string $message
     */
    private function refused(Closure $make, string $message): void
    {
        try {
            $make();
            self::fail('Accepted: '.$message);
        } catch (InvalidLegacyCampaign $invalidLegacyCampaign) {
            self::assertStringStartsWith($message, $invalidLegacyCampaign->getMessage());
        }
    }
}
