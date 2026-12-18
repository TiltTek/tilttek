<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Group;
use Tilttek\LarpCharacters\Line;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\Sheet;
use Tilttek\LarpCharacters\SheetSection;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(Batch::class)]
#[CoversClass(Copy::class)]
#[CoversClass(Group::class)]
#[CoversClass(Line::class)]
#[CoversClass(Sheet::class)]
#[CoversClass(SheetSection::class)]
final class BatchTest extends TestCase
{
    /**
     * @return array{Character, Character, Character, Character}
     */
    private function cast(): array
    {
        $template = Passes::template();

        return [
            $template->character('elan', 'Elan')->with('faction', 'North')->with('hit-points', 5)->with('title', 'captain')->with('background', 'A sailor.'),
            $template->character('brienne', 'Brienne', 'Zoé')->with('faction', 'Free cities')->with('hit-points', 9)->with('secret', 'A spy.'),
            $template->character('dara', 'Dara')->with('title', 'Ash'),
            $template->character('aldric', 'aldric', 'marie')->with('faction', 'South')->with('hit-points', 3)->with('title', 'Lord'),
        ];
    }

    /**
     * @param list<Sheet> $sheets
     *
     * @return list<string>
     */
    private function ids(array $sheets): array
    {
        return array_map(static fn (Sheet $sheet): string => $sheet->character->id, $sheets);
    }

    public function testTheIncompleteSheetsAreHeldBack(): void
    {
        $batch = Batch::of(Passes::template(), Copy::Player, ...$this->cast());

        self::assertSame(['elan', 'brienne', 'aldric'], $this->ids($batch->sheets()));
        self::assertSame([0, 1, 2], array_keys($batch->groups()[0]->sheets));
        self::assertSame(['dara'], array_map(static fn (Character $character): string => $character->id, $batch->held()));
        self::assertSame(['elan', 'brienne', 'dara', 'aldric'], $this->ids($batch->withIncomplete()->sheets()));
        self::assertSame([], $batch->withIncomplete()->held());
        self::assertSame(['elan', 'brienne', 'aldric'], $this->ids($batch->withIncomplete()->withIncomplete(false)->sheets()));
        self::assertSame(Copy::Player, $batch->copy);
        self::assertSame('passes', $batch->template->game);
        self::assertFalse($batch->isGrouped());
    }

    /**
     * @return iterable<string, array{Order, ?string, list<string>}>
     */
    public static function orders(): iterable
    {
        yield 'given' => [Order::Given, null, ['elan', 'brienne', 'dara', 'aldric']];
        yield 'name, ignoring case' => [Order::Name, null, ['aldric', 'brienne', 'dara', 'elan']];
        yield 'player, ignoring case, not cast last' => [Order::Player, null, ['aldric', 'brienne', 'elan', 'dara']];
        yield 'number, no value last' => [Order::Field, 'hit-points', ['aldric', 'elan', 'brienne', 'dara']];
        yield 'choice, in the order of the options' => [Order::Field, 'faction', ['elan', 'aldric', 'brienne', 'dara']];
        yield 'text, ignoring case, no value last' => [Order::Field, 'title', ['dara', 'elan', 'aldric', 'brienne']];
        yield 'long text, no value last' => [Order::Field, 'background', ['elan', 'brienne', 'dara', 'aldric']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('orders')]
    public function testTheSheetsAreSorted(Order $order, ?string $field, array $expected): void
    {
        $batch = Batch::of(Passes::template(), Copy::Team, ...$this->cast())->withIncomplete()->sortedBy($order, $field);

        self::assertSame($expected, $this->ids($batch->sheets()));
    }

    public function testTheOrderDoesNotDependOnTheOrderGivenWhenTheKeysDiffer(): void
    {
        $reversed = Batch::of(Passes::template(), Copy::Team, ...array_reverse($this->cast()))->withIncomplete();

        self::assertSame(['aldric', 'brienne', 'dara', 'elan'], $this->ids($reversed->sortedBy(Order::Name)->sheets()));
        self::assertSame(['aldric', 'brienne', 'dara', 'elan'], $this->ids($reversed->sortedBy(Order::Player)->sheets()));
        self::assertSame(['aldric', 'elan', 'brienne', 'dara'], $this->ids($reversed->sortedBy(Order::Field, 'hit-points')->sheets()));
        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($reversed->sortedBy(Order::Field, 'faction')->sheets()));
        self::assertSame(['dara', 'elan', 'aldric', 'brienne'], $this->ids($reversed->sortedBy(Order::Field, 'title')->sheets()));
        self::assertSame(['elan', 'aldric', 'dara', 'brienne'], $this->ids($reversed->sortedBy(Order::Field, 'background')->sheets()));
        self::assertSame(['aldric', 'dara', 'brienne', 'elan'], $this->ids($reversed->sortedBy(Order::Given)->sheets()));
    }

    public function testTheCaseOfAccentedLettersIsIgnored(): void
    {
        $template = Passes::template();
        $upper = $template->character('upper', 'Émilf')->with('faction', 'North')->with('hit-points', 1)->with('title', 'Émilf');
        $lower = $template->character('lower', 'émile')->with('faction', 'North')->with('hit-points', 1)->with('title', 'émile');

        foreach ([[$upper, $lower], [$lower, $upper]] as $given) {
            self::assertSame(['lower', 'upper'], $this->ids(Batch::of($template, Copy::Player, ...$given)->sortedBy(Order::Name)->sheets()));
            self::assertSame(['lower', 'upper'], $this->ids(Batch::of($template, Copy::Player, ...$given)->sortedBy(Order::Field, 'title')->sheets()));
        }
    }

    public function testTheEnvelopesFollowTheOptionsAndLeaveOutTheEmptyOnes(): void
    {
        [$elan, $brienne, $dara, $aldric] = $this->cast();
        $fen = Passes::template()->character('fen', 'Fen')->with('faction', 'North')->with('hit-points', 1);
        $batch = Batch::of(Passes::template(), Copy::Player, $fen, $aldric, $dara, $elan)->sortedBy(Order::Name)->groupedBy('faction');

        self::assertTrue($batch->isGrouped());
        $groups = $batch->groups();
        self::assertSame(['North', 'South'], array_map(static fn (Group $group): ?string => $group->option, $groups));
        self::assertSame(['elan', 'fen'], $this->ids($groups[0]->sheets));
        self::assertSame(['aldric'], $this->ids($groups[1]->sheets));
        self::assertSame(['elan', 'fen', 'aldric'], $this->ids($batch->sheets()));

        $all = $batch->withIncomplete()->groups();
        self::assertSame(['North', 'South', null], array_map(static fn (Group $group): ?string => $group->option, $all));
        self::assertSame(['dara'], $this->ids($all[2]->sheets));

        $ungrouped = $batch->groupedBy(null)->groups();
        self::assertCount(1, $ungrouped);
        self::assertNull($ungrouped[0]->option);
        self::assertSame(['aldric', 'elan', 'fen'], $this->ids($ungrouped[0]->sheets));
        self::assertSame(['elan', 'fen', 'aldric', 'brienne'], $this->ids(Batch::of(Passes::template(), Copy::Player, $fen, $aldric, $brienne, $elan)->sortedBy(Order::Name)->groupedBy('faction')->sheets()));
    }

    public function testAnEmptyBatchHasNoEnvelope(): void
    {
        self::assertSame([], Batch::of(Passes::template(), Copy::Player)->groups());
        self::assertSame([], Batch::of(Passes::template(), Copy::Player)->sheets());
        self::assertSame([], Batch::of(Passes::template(), Copy::Player, $this->cast()[2])->groups());
    }

    public function testEachCopyShowsItsFieldsAndLeavesOutTheEmptyOnes(): void
    {
        [, $brienne] = $this->cast();
        $player = Batch::of(Passes::template(), Copy::Player, $brienne)->sheets()[0];

        self::assertSame($brienne, $player->character);
        self::assertCount(1, $player->sections);
        self::assertSame('identity', $player->sections[0]->section->key);
        self::assertSame(['faction', 'hit-points'], array_map(static fn (Line $line): string => $line->field->key, $player->sections[0]->lines));
        self::assertSame(['Free cities', 9], array_map(static fn (Line $line): mixed => $line->value, $player->sections[0]->lines));
        self::assertFalse($player->sections[0]->lines[0]->isBlank());

        $team = Batch::of(Passes::template(), Copy::Team, $brienne)->sheets()[0];
        self::assertSame(['identity', 'team'], array_map(static fn (SheetSection $section): string => $section->section->key, $team->sections));
        self::assertSame('A spy.', $team->sections[1]->lines[0]->value);
    }

    public function testBlankLinesAreLeftToFillByHand(): void
    {
        [, $brienne] = $this->cast();
        $player = Batch::of(Passes::template(), Copy::Player, $brienne)->withBlanks()->sheets()[0];

        self::assertSame(['identity', 'story'], array_map(static fn (SheetSection $section): string => $section->section->key, $player->sections));
        self::assertSame(['faction', 'title', 'hit-points', 'killable'], array_map(static fn (Line $line): string => $line->field->key, $player->sections[0]->lines));
        self::assertTrue($player->sections[0]->lines[1]->isBlank());
        self::assertNull($player->sections[1]->lines[0]->value);
        self::assertCount(1, Batch::of(Passes::template(), Copy::Player, $brienne)->withBlanks()->withBlanks(false)->sheets()[0]->sections);
    }

    /**
     * @return iterable<string, array{Closure(): mixed, class-string<Throwable>, string}>
     */
    public static function refusals(): iterable
    {
        $batch = Batch::of(Passes::template(), Copy::Player);
        $character = Passes::template()->character('aldric', 'Aldric');

        yield 'other version' => [static fn (): Batch => Batch::of(Passes::template(2), Copy::Player, $character), InvalidLarpCharacters::class, 'Character "aldric" is written against "passes" version 1, not version 2 of "passes": rebase it first.'];
        yield 'other game' => [static fn (): Batch => Batch::of(SheetTemplate::of('other', 1, Section::of('s', 'S', Field::yesNo('y', 'Y'))), Copy::Player, $character), InvalidLarpCharacters::class, 'not version 1 of "other"'];
        yield 'twice' => [static fn (): Batch => Batch::of(Passes::template(), Copy::Player, $character, $character->withName('B')), InvalidLarpCharacters::class, 'The batch holds the character "aldric" twice.'];
        yield 'too many' => [static fn (): Batch => Batch::of(Passes::template(), Copy::Player, ...array_map(static fn (int $i): Character => $character, range(0, 5_000))), InvalidLarpCharacters::class, 'A batch prints 5000 sheets at most.'];
        yield 'field without key' => [static fn (): Batch => $batch->sortedBy(Order::Field), InvalidLarpCharacters::class, 'A batch is sorted by a field with Order::Field, and only then.'];
        yield 'key without field' => [static fn (): Batch => $batch->sortedBy(Order::Name, 'title'), InvalidLarpCharacters::class, 'A batch is sorted by a field with Order::Field, and only then.'];
        yield 'unknown order field' => [static fn (): Batch => $batch->sortedBy(Order::Field, 'nope'), UnknownField::class, 'declares no field "nope"'];
        yield 'yes-no order' => [static fn (): Batch => $batch->sortedBy(Order::Field, 'killable'), InvalidLarpCharacters::class, 'Field "killable" has no order: sort by a text, a number or a choice.'];
        yield 'choices order' => [static fn (): Batch => $batch->sortedBy(Order::Field, 'skills'), InvalidLarpCharacters::class, 'Field "skills" has no order'];
        yield 'list order' => [static fn (): Batch => $batch->sortedBy(Order::Field, 'contacts'), InvalidLarpCharacters::class, 'Field "contacts" has no order'];
        yield 'group by a text' => [static fn (): Batch => $batch->groupedBy('title'), InvalidLarpCharacters::class, 'Field "title" is not a choice: group by a choice.'];
        yield 'unknown group field' => [static fn (): Batch => $batch->groupedBy('nope'), UnknownField::class, 'declares no field "nope"'];
    }

    /**
     * @param Closure(): mixed        $build
     * @param class-string<Throwable> $class
     */
    #[DataProvider('refusals')]
    public function testWhatTheBatchRefuses(Closure $build, string $class, string $message): void
    {
        $this->expectException($class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testABatchPrintsUpTo5000Sheets(): void
    {
        $template = Passes::template();
        $characters = array_map(static fn (int $i): Character => $template->character('c'.$i, 'C')->with('faction', 'North')->with('hit-points', 1), range(1, 5_000));

        self::assertCount(5_000, Batch::of($template, Copy::Player, ...$characters)->sheets());
    }

    public function testTheSettingsSurviveEachOther(): void
    {
        [$elan, $brienne, $dara, $aldric] = $this->cast();
        $batch = Batch::of(Passes::template(), Copy::Player, $elan, $brienne, $dara, $aldric)
            ->sortedBy(Order::Name)
            ->groupedBy('faction')
            ->withBlanks()
            ->withIncomplete();

        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($batch->sheets()));
        self::assertTrue($batch->sortedBy(Order::Given)->isGrouped());
        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($batch->withBlanks(false)->sheets()));
        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($batch->withIncomplete()->sheets()));
        self::assertSame(['elan', 'aldric', 'brienne'], $this->ids($batch->withIncomplete(false)->sheets()));
        self::assertSame(['aldric', 'brienne', 'dara', 'elan'], $this->ids($batch->groupedBy(null)->sheets()));
        self::assertCount(2, $batch->withIncomplete(false)->groupedBy(null)->sortedBy(Order::Given)->sheets()[0]->sections);
        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($batch->withBlanks(false)->withIncomplete()->sheets()));
        self::assertSame(['elan', 'aldric', 'brienne', 'dara'], $this->ids($batch->sortedBy(Order::Field, 'hit-points')->sortedBy(Order::Name)->sheets()));
        self::assertCount(4, $batch->groupedBy(null)->sheets()[0]->sections[0]->lines);
        self::assertCount(4, $batch->sortedBy(Order::Name)->sheets()[0]->sections[0]->lines);
    }
}
