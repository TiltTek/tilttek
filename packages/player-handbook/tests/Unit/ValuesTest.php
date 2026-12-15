<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\PlayerHandbook\Attribution;
use Tilttek\PlayerHandbook\Audience;
use Tilttek\PlayerHandbook\Change;
use Tilttek\PlayerHandbook\ChangeKind;
use Tilttek\PlayerHandbook\Changes;
use Tilttek\PlayerHandbook\Edition;
use Tilttek\PlayerHandbook\Exception\InvalidHandbook;
use Tilttek\PlayerHandbook\Internal\Guard;
use Tilttek\PlayerHandbook\PlayerView;
use Tilttek\PlayerHandbook\Section;
use Tilttek\PlayerHandbook\SectionKind;

#[CoversClass(Audience::class)]
#[CoversClass(Attribution::class)]
#[CoversClass(Section::class)]
#[CoversClass(Edition::class)]
#[CoversClass(PlayerView::class)]
#[CoversClass(Change::class)]
#[CoversClass(Changes::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidHandbook::class)]
final class ValuesTest extends TestCase
{
    private const string LINE = ' is one line of UTF-8 text, %d bytes at most, not blank, without control or bidirectional characters.';

    private const string TEXT = ' is UTF-8 text, %d bytes at most, not blank, without control characters but line feeds and tabs, nor bidirectional ones.';

    public function testAnAudienceIsTheGameMasterEveryoneOrNamedPlayers(): void
    {
        $gameMaster = Audience::gameMaster();
        self::assertFalse($gameMaster->everyone);
        self::assertSame([], $gameMaster->players);
        self::assertFalse($gameMaster->includes('ana'));

        $everyone = Audience::everyone();
        self::assertTrue($everyone->everyone);
        self::assertSame([], $everyone->players);
        self::assertTrue($everyone->includes('ana'));

        $named = Audience::players(['cy', 'ana', 'bob', 'ana']);
        self::assertFalse($named->everyone);
        self::assertSame(['ana', 'bob', 'cy'], $named->players);
        self::assertTrue($named->includes('bob'));
        self::assertFalse($named->includes('dee'));
        self::assertSame(['p10', 'p9'], Audience::players(['p9', 'p10'])->players);

        $hundred = array_map(static fn (int $i): string => 'p'.$i, range(1, Audience::MAX_PLAYERS));
        self::assertCount(100, Audience::players($hundred)->players);
        self::assertCount(100, Audience::players([...$hundred, 'p1'])->players);

        $this->fails(static fn (): Audience => Audience::players([...$hundred, 'p101']), 'The players named by an audience is between 1 and 100.');
        $this->fails(static fn (): Audience => Audience::players([]), 'The players named by an audience is between 1 and 100.');
        $this->fails(static fn (): Audience => Audience::players(['ana', 'b@c']), 'The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testAnAttributionNamesItsSourceAndLicence(): void
    {
        $attribution = new Attribution(str_repeat('s', 500), str_repeat('l', 100));
        self::assertSame(500, \strlen($attribution->source));
        self::assertSame(100, \strlen($attribution->licence));

        $this->fails(static fn (): Attribution => new Attribution(str_repeat('s', 501), 'CC-BY-4.0'), 'The source of an attribution'.\sprintf(self::LINE, 500));
        $this->fails(static fn (): Attribution => new Attribution('SRD', str_repeat('l', 101)), 'The licence of an attribution'.\sprintf(self::LINE, 100));
        $this->fails(static fn (): Attribution => new Attribution('SRD', "CC\nBY"), 'The licence of an attribution'.\sprintf(self::LINE, 100));
    }

    public function testASectionKeepsItsTextWithLineFeeds(): void
    {
        $section = new Section('s'.str_repeat('1', 127), SectionKind::Setting, str_repeat('é', 100), "One\r\nTwo\rThree\n\tFour");

        self::assertSame(128, \strlen($section->key));
        self::assertSame(SectionKind::Setting, $section->kind);
        self::assertSame(200, \strlen($section->title));
        self::assertSame("One\nTwo\nThree\n\tFour", $section->body);
        self::assertFalse($section->audience->everyone);
        self::assertSame([], $section->audience->players);
        self::assertNull($section->attribution);
        self::assertSame(20_000, \strlen(new Section('s', SectionKind::HouseRules, 'T', str_repeat('b', 20_000))->body));
        // Line endings are counted once normalised: 20,001 bytes given, 10,001 kept.
        self::assertSame(10_001, \strlen(new Section('s', SectionKind::HouseRules, 'T', str_repeat("\r\n", 10_000).'b')->body));

        $this->fails(static fn (): Section => new Section('1s', SectionKind::Setting, 'T', 'B'), 'The identifier of a section is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->fails(static fn (): Section => new Section('s'.str_repeat('1', 128), SectionKind::Setting, 'T', 'B'), 'The identifier of a section is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        foreach ([str_repeat('t', 201), '', '  ', "T\nU", "T\tU", "T\u{202E}U", "T\u{2066}U", "T\u{0085}", "\xFF", "T\x7F"] as $title) {
            $this->fails(static fn (): Section => new Section('s', SectionKind::Setting, $title, 'B'), 'The title of a section'.\sprintf(self::LINE, 200));
        }

        foreach ([str_repeat('b', 20_001), "\n\t ", "B\x00", "B\x0B", "B\x1F", "B\u{202A}", "B\u{2069}", "B\u{009F}", "\xC3"] as $body) {
            $this->fails(static fn (): Section => new Section('s', SectionKind::Setting, 'T', $body), 'The body of a section'.\sprintf(self::TEXT, 20_000));
        }

        self::assertSame("A\u{200F}B", new Section('s', SectionKind::Setting, 'T', "A\u{200F}B")->body);
        self::assertSame("A\u{2065}B\u{202F}", new Section('s', SectionKind::Setting, "A\u{2065}B\u{2029}", "A\u{2065}B\u{202F}")->body);
    }

    public function testTwoSectionsReadTheSameWhateverTheirAudience(): void
    {
        $srd = new Attribution('SRD', 'CC-BY-4.0');
        $section = new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone(), $srd);

        self::assertTrue($section->readsAs(new Section('t', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::gameMaster(), new Attribution('SRD', 'CC-BY-4.0'))));
        self::assertTrue($section->isSameAs(new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone(), $srd)));

        $others = [
            new Section('s', SectionKind::Setting, 'Elves', 'Text', Audience::everyone(), $srd),
            new Section('s', SectionKind::CharacterOptions, 'Dwarves', 'Text', Audience::everyone(), $srd),
            new Section('s', SectionKind::CharacterOptions, 'Elves', 'Other', Audience::everyone(), $srd),
            new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone(), new Attribution('Other', 'CC-BY-4.0')),
            new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone(), new Attribution('SRD', 'OGL-1.0a')),
            new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone()),
        ];

        foreach ($others as $other) {
            self::assertFalse($section->readsAs($other));
            self::assertFalse($other->readsAs($section));
            self::assertFalse($section->isSameAs($other));
        }

        foreach ([new Section('t', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::everyone(), $srd), new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::gameMaster(), $srd), new Section('s', SectionKind::CharacterOptions, 'Elves', 'Text', Audience::players(['ana']), $srd)] as $other) {
            self::assertFalse($section->isSameAs($other));
        }

        $named = new Section('s', SectionKind::Setting, 'T', 'B', Audience::players(['ana']));
        self::assertFalse($named->isSameAs(new Section('s', SectionKind::Setting, 'T', 'B', Audience::players(['bob']))));
        self::assertTrue($named->isSameAs(new Section('s', SectionKind::Setting, 'T', 'B', Audience::players(['ana', 'ana']))));
    }

    public function testAnEditionHoldsItsSectionsInOrder(): void
    {
        $at = new DateTimeImmutable('2026-12-11 20:00');
        $sections = [$this->section('a'), $this->section('b', Audience::players(['ana'])), $this->section('c', Audience::gameMaster())];
        $edition = new Edition('c'.str_repeat('1', 127), Edition::MAX_NUMBER, $sections, 'gm', $at, str_repeat('n', 2_000));

        self::assertSame(128, \strlen($edition->campaign));
        self::assertSame(10_000, $edition->number);
        self::assertSame($sections, $edition->sections);
        self::assertSame('gm', $edition->publishedBy);
        self::assertSame($at, $edition->publishedAt);
        self::assertSame(2_000, \strlen((string) $edition->note));
        self::assertNull(new Edition('c', 1, $sections, 'gm', $at)->note);
        self::assertSame("Line\nLine", new Edition('c', 1, $sections, 'gm', $at, "Line\nLine")->note);
        self::assertSame($sections[1], $edition->section('b'));
        self::assertNull($edition->section('d'));
        self::assertCount(200, new Edition('c', 1, array_map($this->section(...), array_map(static fn (int $i): string => 's'.$i, range(1, 200))), 'gm', $at)->sections);

        $this->fails(static fn (): Edition => new Edition('1c', 1, $sections, 'gm', $at), 'The identifier of a campaign is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->fails(static fn (): Edition => new Edition('c', 0, $sections, 'gm', $at), 'The number of an edition is between 1 and 10000.');
        $this->fails(static fn (): Edition => new Edition('c', 10_001, $sections, 'gm', $at), 'The number of an edition is between 1 and 10000.');
        $this->fails(static fn (): Edition => new Edition('c', 1, [], 'gm', $at), 'The sections of an edition is between 1 and 200.');
        $this->fails(fn (): Edition => new Edition('c', 1, array_map($this->section(...), array_map(static fn (int $i): string => 's'.$i, range(1, 201))), 'gm', $at), 'The sections of an edition is between 1 and 200.');
        $this->fails(static fn (): Edition => new Edition('c', 1, $sections, 'g m', $at), 'The identifier of a publisher is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->fails(static fn (): Edition => new Edition('c', 1, $sections, 'gm', $at, str_repeat('n', 2_001)), 'The note of an edition'.\sprintf(self::TEXT, 2_000));
        $this->fails(fn (): Edition => new Edition('c', 1, [$this->section('a'), $this->section('b'), $this->section('a')], 'gm', $at), 'Each section of an edition has its own key.');
    }

    public function testAnEditionComparesItsSectionsInOrder(): void
    {
        $at = new DateTimeImmutable('2026-12-11');
        $edition = new Edition('c', 1, [$this->section('a'), $this->section('b')], 'gm', $at);

        self::assertTrue($edition->hasSameSectionsAs(new Edition('d', 2, [$this->section('a'), $this->section('b')], 'other', $at->modify('+1 day'), 'Note')));
        self::assertFalse($edition->hasSameSectionsAs(new Edition('c', 2, [$this->section('b'), $this->section('a')], 'gm', $at)));
        self::assertFalse($edition->hasSameSectionsAs(new Edition('c', 2, [$this->section('a')], 'gm', $at)));
        self::assertFalse($edition->hasSameSectionsAs(new Edition('c', 2, [$this->section('a'), $this->section('b'), $this->section('c')], 'gm', $at)));
        self::assertFalse($edition->hasSameSectionsAs(new Edition('c', 2, [$this->section('a'), $this->section('b', Audience::gameMaster())], 'gm', $at)));
    }

    public function testAPlayerReadsOnlyTheSectionsMeantForThem(): void
    {
        $at = new DateTimeImmutable('2026-12-11');
        $srd = new Attribution('SRD', 'CC-BY-4.0');
        $edition = new Edition('c', 3, [
            $this->section('open', Audience::everyone(), $srd),
            $this->section('secret', Audience::gameMaster(), new Attribution('Secret source', 'CC0-1.0')),
            $this->section('ana', Audience::players(['ana']), new Attribution('Other', 'CC-BY-4.0')),
            $this->section('both', Audience::players(['ana', 'bob']), new Attribution('SRD', 'CC-BY-4.0')),
            $this->section('own', Audience::everyone()),
        ], 'gm', $at);

        $ana = $edition->viewFor('ana');
        self::assertSame(['c', 3, $at, 'ana'], [$ana->campaign, $ana->edition, $ana->publishedAt, $ana->player]);
        self::assertSame(['open', 'ana', 'both', 'own'], $this->keys($ana->sections));
        self::assertSame($edition->sections[2], $ana->section('ana'));
        self::assertNull($ana->section('secret'));
        self::assertSame([$srd, $edition->sections[2]->attribution], $ana->attributions());

        $bob = $edition->viewFor('bob');
        self::assertSame(['open', 'both', 'own'], $this->keys($bob->sections));
        self::assertNull($bob->section('ana'));
        self::assertSame([$srd], $bob->attributions());
        self::assertSame(['open', 'own'], $this->keys($edition->viewFor('cy')->sections));
        self::assertSame([], new Edition('c', 1, [$this->section('own')], 'gm', $at)->viewFor('ana')->attributions());

        // Neither the source nor the licence alone tells two attributions apart, nor their bytes run together.
        $credits = [new Attribution('SRD', 'CC-BY-4.0'), new Attribution('SRD', 'OGL-1.0a'), new Attribution('SR', 'DCC-BY-4.0'), new Attribution('Other', 'OGL-1.0a')];
        $sections = [$this->section('s1', null, $credits[0]), $this->section('s2', null, $credits[1]), $this->section('s3', null, $credits[2]), $this->section('s4', null, $credits[3])];
        self::assertSame($credits, new Edition('c', 1, $sections, 'gm', $at)->viewFor('ana')->attributions());
    }

    public function testAViewIsForAPlayerWithAnIdentifier(): void
    {
        $edition = new Edition('c', 1, [$this->section('a')], 'gm', new DateTimeImmutable());

        $this->fails(static fn (): PlayerView => $edition->viewFor('a@b'), 'The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testChangesAreAddedRevisedThenRemoved(): void
    {
        $at = new DateTimeImmutable('2026-12-11');
        $before = new Edition('c', 1, [
            $this->section('kept'),
            $this->section('moved'),
            $this->section('revised'),
            $this->section('gone', title: 'Gone'),
            $this->section('hidden'),
            $this->section('secret', Audience::gameMaster()),
            $this->section('narrowed', Audience::players(['ana', 'bob'])),
        ], 'gm', $at);
        $after = new Edition('c', 2, [
            $this->section('moved'),
            $this->section('new', title: 'New'),
            $this->section('kept'),
            $this->section('revised', title: 'Revised'),
            $this->section('hidden', Audience::players(['bob'])),
            $this->section('secret', Audience::gameMaster(), title: 'Changed in secret'),
            $this->section('narrowed', Audience::players(['ana'])),
            $this->section('shown', Audience::players(['ana'])),
        ], 'gm', $at);

        $changes = Changes::between($before->viewFor('ana'), $after->viewFor('ana'));

        self::assertSame(1, $changes->since);
        self::assertSame(2, $changes->edition);
        self::assertFalse($changes->isEmpty());
        self::assertEquals([
            new Change(ChangeKind::Added, 'new', 'New'),
            new Change(ChangeKind::Revised, 'revised', 'Revised'),
            new Change(ChangeKind::Added, 'shown', 'T'),
            new Change(ChangeKind::Removed, 'gone', 'Gone'),
            new Change(ChangeKind::Removed, 'hidden', 'T'),
        ], $changes->changes);

        $first = Changes::between(null, $before->viewFor('ana'));
        self::assertNull($first->since);
        self::assertSame(1, $first->edition);
        self::assertSame(['kept', 'moved', 'revised', 'gone', 'hidden', 'narrowed'], array_map(static fn (Change $change): string => $change->key, $first->changes));
        self::assertSame([ChangeKind::Added], array_values(array_unique(array_map(static fn (Change $change): ChangeKind => $change->kind, $first->changes), \SORT_REGULAR)));

        $none = Changes::between($after->viewFor('cy'), $after->viewFor('cy'));
        self::assertTrue($none->isEmpty());
        self::assertSame([], $none->changes);
    }

    /**
     * @param list<Section> $sections
     *
     * @return list<string>
     */
    private function keys(array $sections): array
    {
        return array_map(static fn (Section $section): string => $section->key, $sections);
    }

    private function section(string $key, ?Audience $audience = null, ?Attribution $attribution = null, string $title = 'T'): Section
    {
        return new Section($key, SectionKind::HouseRules, $title, 'Body', $audience ?? Audience::everyone(), $attribution);
    }

    /**
     * @param Closure(): mixed $action
     */
    private function fails(Closure $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $throwable) {
            self::assertInstanceOf(InvalidHandbook::class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
