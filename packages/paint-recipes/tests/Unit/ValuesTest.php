<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Exception\RecipeConflict;
use Tilttek\PaintRecipes\Exception\RecipeNotFound;
use Tilttek\PaintRecipes\Internal\Guard;
use Tilttek\PaintRecipes\Mix;
use Tilttek\PaintRecipes\Origin;
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\Part;
use Tilttek\PaintRecipes\Photo;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\SamePot;
use Tilttek\PaintRecipes\Step;
use Tilttek\PaintRecipes\Technique;

#[CoversClass(Paint::class)]
#[CoversClass(Mix::class)]
#[CoversClass(Part::class)]
#[CoversClass(SamePot::class)]
#[CoversClass(Photo::class)]
#[CoversClass(Origin::class)]
#[CoversClass(Step::class)]
#[CoversClass(Recipe::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidRecipe::class)]
#[CoversClass(RecipeConflict::class)]
#[CoversClass(RecipeNotFound::class)]
final class ValuesTest extends TestCase
{
    private const string INSTRUCTION = 'The instruction of a step is UTF-8 text without control characters other than line breaks, 2000 bytes at most, not blank.';

    public function testTheTechniquesAreStoredByName(): void
    {
        self::assertSame(['primer', 'base-coat', 'wash', 'drybrush', 'layer', 'highlight', 'glaze', 'varnish'], array_column(Technique::cases(), 'value'));
    }

    public function testAnInstructionTakesSeveralLines(): void
    {
        $instruction = fn (string $text): string => new Step(Technique::Wash, $this->paint(), $text)->instruction;

        self::assertSame("One\nTwo\n\nThree", $instruction("One\nTwo\r\n\r\nThree"));
        // 2 000 bytes once the line breaks are converted, 2 999 as sent.
        $lines = str_repeat("i\r\n", 999).'ii';
        self::assertSame(2_999, \strlen($lines));
        self::assertSame(2_000, \strlen($instruction($lines)));

        foreach (["One\rTwo", "One\tTwo", "One\0", "One\u{85}Two", "\xFF", "\n\r\n", "\u{A0}\u{A0}", '', $lines.'i'] as $refused) {
            $this->fails(static fn (): string => $instruction($refused), self::INSTRUCTION);
        }

        $step = new Step(Technique::Wash, $this->paint(), "One\nTwo", photo: new Photo('p.jpg', 'Ana', 'Done'));
        self::assertSame("One\nTwo", $step->withoutPhoto()->instruction);
        self::assertSame("One\nTwo", new Recipe('r1', 'ana', 'Bone', [$step])->adaptedBy('b1', 'bob')->steps[0]->instruction);
    }

    public function testTheOtherTextsHoldOnOneLine(): void
    {
        $texts = [
            'The maker of a paint' => static fn (string $text): Paint => new Paint($text, 'B', 'C'),
            'The range of a paint' => static fn (string $text): Paint => new Paint('A', $text, 'C'),
            'The name of a paint' => static fn (string $text): Paint => new Paint('A', 'B', $text),
            'The location of a photo' => static fn (string $text): Photo => new Photo($text, 'Ana', 'Bone'),
            'The credit of a photo' => static fn (string $text): Photo => new Photo('p.jpg', $text, 'Bone'),
            'The description of a photo' => static fn (string $text): Photo => new Photo('p.jpg', 'Ana', $text),
            'The tool of a step' => fn (string $text): Step => new Step(Technique::Wash, $this->paint(), 'Wash', $text),
            'The name of a recipe' => fn (string $text): Recipe => new Recipe('r1', 'ana', $text, [$this->step()]),
            'The subject of a recipe' => fn (string $text): Recipe => new Recipe('r1', 'ana', 'Bone', [$this->step()], $text),
        ];
        $bytes = [100, 100, 100, 2_048, 200, 500, 100, 200, 200];

        foreach (array_keys($texts) as $i => $what) {
            foreach (["One\nTwo", "\u{A0}\u{A0}"] as $refused) {
                $this->fails(static fn (): object => $texts[$what]($refused), \sprintf('%s is UTF-8 text without control characters, %d bytes at most, not blank.', $what, $bytes[$i]));
            }
        }
    }

    public function testAPaintIsTheSameInAnyCaseOfAnyAlphabet(): void
    {
        $same = static fn (string $one, string $other): bool => new Paint('A', 'B', $one)->isSameAs(new Paint('A', 'B', $other));
        $encoding = mb_internal_encoding();

        try {
            // The key does not depend on the encoding the application works in.
            mb_internal_encoding('ISO-8859-1');

            foreach ([['Écarlate', 'ÉCARLATE'], ['ΛΕΥΚΌΣ', 'λευκός'], ['Белый', 'БЕЛЫЙ'], ['Weiß', 'WEISS'], ['Écarlate', "E\u{301}CARLATE"], ["\u{390}", "\u{3AA}\u{301}"], ['Bone', "\u{A0}Bone\u{3000}"]] as [$one, $other]) {
                self::assertTrue($same($one, $other), $one);
            }

            self::assertFalse($same('Ecarlate', 'Écarlate'));
            // Folding this letter doubles its bytes, the most a composed letter grows: the longest key there is.
            $longest = str_repeat("\u{587}", 50);
            self::assertSame(602, \strlen(new Paint($longest, $longest, $longest)->key));
        } finally {
            mb_internal_encoding($encoding);
        }

        $this->fails(static fn (): Step => new Step(Technique::Wash, new Paint('A', 'B', 'Écarlate'), 'Wash', alternatives: [new Paint('A', 'B', 'ÉCARLATE')]), 'A step names each paint or mix once, its alternatives included.');
    }

    public function testAnAccentIsKeptComposedHoweverItWasTyped(): void
    {
        $typed = "E\u{301}carlate";
        $kept = 'Écarlate';
        $paint = new Paint($typed, $typed, $typed);
        $photo = new Photo($typed, $typed, $typed);
        $step = new Step(Technique::Wash, $paint, $typed."\r\n".$typed, $typed, photo: $photo);
        $recipe = new Recipe('r1', 'ana', $typed, [$step], $typed);

        self::assertSame([$kept, $kept, $kept], [$paint->maker, $paint->range, $paint->name]);
        self::assertSame([$kept, $kept], [$photo->credit, $photo->description]);
        self::assertSame([$kept."\n".$kept, $kept], [$step->instruction, $step->tool]);
        self::assertSame([$kept, $kept], [$recipe->name, $recipe->subject]);
        // The key of a storage designates a file byte for byte: composed, it would no longer find it.
        self::assertSame($typed, $photo->location);

        $this->fails(static fn (): Mix => new Mix([new Part(new Paint('A', 'B', $typed)), new Part(new Paint('A', 'B', $kept))]), 'A mix names each paint once.');
        $this->fails(static fn (): SamePot => new SamePot(new Paint('A', 'B', $typed), new Paint('A', 'B', $kept)), 'The two names of a pot differ by more than the case of their letters.');
    }

    public function testATextIsMeasuredOnceComposed(): void
    {
        self::assertSame(str_repeat('é', 50), new Paint(str_repeat("e\u{301}", 50), 'B', 'C')->maker);
        // Seven bytes composed into two: no text shrinks more.
        self::assertSame(str_repeat("\u{390}", 50), new Paint(str_repeat("\u{1FBE}\u{308}\u{301}", 50), 'B', 'C')->maker);
        $this->fails(static fn (): Paint => new Paint(str_repeat("e\u{301}", 51), 'B', 'C'), 'The maker of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
        // This letter is composed into six bytes, twice as many as typed.
        $this->fails(static fn (): Paint => new Paint(str_repeat("\u{958}", 17), 'B', 'C'), 'The maker of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
    }

    public function testAMixNamesTwoToFivePaintsAndTheirParts(): void
    {
        $paints = array_map(static fn (int $i): Paint => new Paint('B', 'B', (string) $i), range(1, 6));
        $parts = array_map(static fn (Paint $paint): Part => new Part($paint), $paints);

        self::assertSame(1, $parts[0]->parts);
        self::assertSame(100, new Part($paints[0], 100)->parts);
        $mix = new Mix(\array_slice($parts, 0, 5));
        self::assertSame(\array_slice($parts, 0, 5), $mix->parts);
        self::assertSame(\array_slice($paints, 0, 5), $mix->paints());
        self::assertSame(\array_slice($paints, 0, 2), new Mix(\array_slice($parts, 0, 2))->paints());

        foreach ([0, -1, 101] as $count) {
            $this->fails(static fn (): Part => new Part($paints[0], $count), 'The parts of a paint in a mix is between 1 and 100.');
        }

        foreach ([0, 1, 6] as $count) {
            $this->fails(static fn (): Mix => new Mix(\array_slice($parts, 0, $count)), 'The paints of a mix is between 2 and 5.');
        }

        $this->fails(static fn (): Mix => new Mix([new Part(new Paint('A', 'B', 'Écru')), new Part(new Paint('a', 'b', 'ÉCRU'), 2)]), 'A mix names each paint once.');
    }

    public function testAMixIsKnownByItsPaintsAndTheirProportion(): void
    {
        $bone = $this->paint();
        $sepia = new Paint('Acme', 'Wash', 'Sepia');
        $mix = static fn (int $a, int $b): Mix => new Mix([new Part($bone, $a), new Part($sepia, $b)]);

        self::assertSame("2\x1F{$bone->key}\x1E1\x1F{$sepia->key}", $mix(2, 1)->key);
        self::assertSame($mix(2, 1)->key, new Mix([new Part($sepia), new Part($bone, 2)])->key);
        self::assertSame($mix(2, 1)->key, $mix(4, 2)->key);
        self::assertSame($mix(2, 1)->key, $mix(100, 50)->key);
        self::assertSame($mix(3, 2)->key, $mix(6, 4)->key);
        self::assertNotSame($mix(2, 1)->key, $mix(1, 2)->key);
    }

    public function testAStepLaysAMixLikeAPaint(): void
    {
        $bone = $this->paint();
        $sepia = new Paint('Acme', 'Wash', 'Sepia');
        $brown = new Paint('Other', 'Ink', 'Brown');
        $mix = new Mix([new Part($bone, 2), new Part($sepia)]);
        $other = new Mix([new Part($brown), new Part($sepia)]);
        $step = new Step(Technique::Layer, $mix, 'Edges', alternatives: [$bone, $other], photo: new Photo('p.jpg', 'Ana', 'Edges'));

        self::assertSame([$mix, $bone, $other], $step->choices());
        self::assertSame([$bone, $sepia, $brown], $step->paints());
        // Named twice, a paint is given as the step first spells it.
        self::assertSame([$bone, $sepia], new Step(Technique::Layer, $mix, 'Edges', alternatives: [new Paint('ACME', 'WASH', 'SEPIA')])->paints());
        self::assertSame([$mix, $bone, $other], $step->withoutPhoto()->choices());
        self::assertSame($mix, new Recipe('r1', 'ana', 'Bone', [$step])->adaptedBy('b1', 'bob')->steps[0]->paint);

        $this->fails(static fn (): Step => new Step(Technique::Layer, $mix, 'Edges', alternatives: [new Mix([new Part($sepia, 2), new Part($bone, 4)])]), 'A step names each paint or mix once, its alternatives included.');
    }

    public function testTwoNamesOfAPotAreAPairInEitherOrder(): void
    {
        $old = new Paint('Old', 'Base', 'Bone');
        $new = new Paint('New', 'Base', 'Bone');
        $same = new SamePot($old, $new);

        self::assertSame([$old, $new], [$same->paint, $same->other]);
        self::assertSame($new->key."\x1E".$old->key, $same->key);
        self::assertSame($same->key, new SamePot($new, $old)->key);
        $this->fails(static fn (): SamePot => new SamePot($old, new Paint('OLD', 'base', 'bone ')), 'The two names of a pot differ by more than the case of their letters.');
    }

    public function testAPaintIsKnownByItsMakerRangeAndName(): void
    {
        $paint = new Paint('Acme', 'Base', 'Bone White', '#F0e8D0');

        self::assertSame(['Acme', 'Base', 'Bone White', '#F0e8D0'], [$paint->maker, $paint->range, $paint->name, $paint->colour]);
        self::assertSame("acme\x1Fbase\x1Fbone white", $paint->key);
        self::assertTrue($paint->isSameAs(new Paint(' ACME', 'base ', 'bone white')));
        self::assertFalse($paint->isSameAs(new Paint('Other', 'Base', 'Bone White', '#F0E8D0')));
        self::assertFalse($paint->isSameAs(new Paint('Acme', 'Layer', 'Bone White')));
        self::assertFalse($paint->isSameAs(new Paint('Acme', 'Base', 'Bone')));
        self::assertNull(new Paint('A', 'B', 'C')->colour);
        self::assertSame(str_repeat('é', 50), new Paint(str_repeat('é', 50), 'B', 'C')->maker);

        $this->fails(static fn (): Paint => new Paint(str_repeat('a', 101), 'B', 'C'), 'The maker of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->fails(static fn (): Paint => new Paint('A', str_repeat('a', 101), 'C'), 'The range of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->fails(static fn (): Paint => new Paint('A', 'B', ' '), 'The name of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->fails(static fn (): Paint => new Paint('A', 'B', "C\x1FD"), 'The name of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->fails(static fn (): Paint => new Paint('A', 'B', "\xFF"), 'The name of a paint is UTF-8 text without control characters, 100 bytes at most, not blank.');

        foreach (['F0E8D0', '#F0E8D', '#F0E8D00', '#G0E8D0', "#F0E8D0\n", ' #F0E8D0'] as $colour) {
            $this->fails(static fn (): Paint => new Paint('A', 'B', 'C', $colour), 'The colour of a paint is "#" and six hexadecimal digits.');
        }
    }

    public function testAPhotoSaysWhoTookItAndWhatItShows(): void
    {
        $photo = new Photo(str_repeat('p', 2_048), str_repeat('c', 200), str_repeat('d', 500));
        self::assertSame(2_048, \strlen($photo->location));
        self::assertSame(200, \strlen($photo->credit));
        self::assertSame(500, \strlen($photo->description));

        $this->fails(static fn (): Photo => new Photo(str_repeat('p', 2_049), 'Ana', 'Bone'), 'The location of a photo is UTF-8 text without control characters, 2048 bytes at most, not blank.');
        $this->fails(static fn (): Photo => new Photo('p.jpg', str_repeat('c', 201), 'Bone'), 'The credit of a photo is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(static fn (): Photo => new Photo('p.jpg', 'Ana', str_repeat('d', 501)), 'The description of a photo is UTF-8 text without control characters, 500 bytes at most, not blank.');
        $this->fails(static fn (): Photo => new Photo('p.jpg', 'Ana', ''), 'The description of a photo is UTF-8 text without control characters, 500 bytes at most, not blank.');
    }

    public function testAnOriginNamesARecipeAndItsAuthor(): void
    {
        $origin = new Origin('r'.str_repeat('1', 127), 'ana.b:c_d-e');
        self::assertSame(128, \strlen((string) $origin->recipe));
        self::assertSame('ana.b:c_d-e', $origin->author);

        $this->fails(static fn (): Origin => new Origin('r'.str_repeat('1', 128), 'ana'), 'The identifier of a recipe is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        foreach (['', '1ana', 'ana@x', 'ana b', "ana\n", '_ana'] as $author) {
            $this->fails(static fn (): Origin => new Origin('r1', $author), 'The identifier of an author is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        }
    }

    public function testAnAnonymousOriginNamesNeitherTheRecipeNorItsAuthor(): void
    {
        self::assertFalse(new Origin('r1', 'ana')->isAnonymous());

        $anonymous = Origin::anonymous();
        self::assertTrue($anonymous->isAnonymous());
        self::assertSame([null, null], [$anonymous->recipe, $anonymous->author]);

        foreach ([['r1', null], [null, 'ana']] as [$recipe, $author]) {
            $this->fails(static fn (): Origin => new Origin($recipe, $author), 'An origin names both the recipe and its author, or neither when it is anonymous.');
        }

        $steps = [$this->step()];
        $recipe = new Recipe('b1', 'bob', 'Bone', $steps, 'Skulls', new Origin('r1', 'ana'), true, 4)->withAnonymousOrigin();
        self::assertEquals(new Recipe('b1', 'bob', 'Bone', $steps, 'Skulls', $anonymous, true, 4), $recipe);
    }

    public function testAStepNamesEachPaintOnce(): void
    {
        $photo = new Photo('p.jpg', 'Ana', 'The bone, washed');
        $alternatives = [new Paint('B', 'B', '1'), new Paint('B', 'B', '2'), new Paint('B', 'B', '3'), new Paint('B', 'B', '4'), new Paint('B', 'B', '5')];
        $step = new Step(Technique::Wash, $this->paint(), str_repeat('i', 2_000), str_repeat('t', 100), $alternatives, $photo);

        self::assertSame(Technique::Wash, $step->technique);
        self::assertSame(2_000, \strlen($step->instruction));
        self::assertSame(100, \strlen((string) $step->tool));
        self::assertSame($photo, $step->photo);
        self::assertSame([$step->paint, ...$alternatives], $step->paints());

        $bare = $step->withoutPhoto();
        self::assertNull($bare->photo);
        self::assertSame([Technique::Wash, $step->paint, $step->instruction, $step->tool, $alternatives], [$bare->technique, $bare->paint, $bare->instruction, $bare->tool, $bare->alternatives]);

        $simple = new Step(Technique::Primer, $this->paint(), 'All over');
        self::assertNull($simple->tool);
        self::assertSame([], $simple->alternatives);
        self::assertNull($simple->photo);

        $this->fails(fn (): Step => new Step(Technique::Wash, $this->paint(), str_repeat('i', 2_001)), self::INSTRUCTION);
        $this->fails(fn (): Step => new Step(Technique::Wash, $this->paint(), 'Wash', str_repeat('t', 101)), 'The tool of a step is UTF-8 text without control characters, 100 bytes at most, not blank.');
        $this->fails(fn (): Step => new Step(Technique::Wash, $this->paint(), 'Wash', null, [...$alternatives, new Paint('B', 'B', '6')]), 'The alternatives of a step is between 0 and 5.');
        $this->fails(fn (): Step => new Step(Technique::Wash, $this->paint(), 'Wash', null, [new Paint('acme', 'base', 'bone white')]), 'A step names each paint or mix once, its alternatives included.');
        $this->fails(static fn (): Step => new Step(Technique::Wash, new Paint('B', 'B', '9'), 'Wash', null, [new Paint('B', 'B', '1'), new Paint('B', 'B', '1')]), 'A step names each paint or mix once, its alternatives included.');
    }

    public function testARecipeIsBounded(): void
    {
        $steps = array_fill(0, 50, $this->step());
        $origin = new Origin('r0', 'bob');
        $recipe = new Recipe('r1', 'ana', str_repeat('n', 200), $steps, str_repeat('s', 200), $origin, true, 7);

        self::assertSame(['r1', 'ana', 200, 50, 200, $origin, true, 7], [$recipe->id, $recipe->author, \strlen($recipe->name), \count($recipe->steps), \strlen((string) $recipe->subject), $recipe->origin, $recipe->shared, $recipe->revision]);

        $plain = new Recipe('r1', 'ana', 'Bone', [$this->step()]);
        self::assertSame([null, null, false, 0], [$plain->subject, $plain->origin, $plain->shared, $plain->revision]);

        $this->fails(fn (): Recipe => new Recipe('1', 'ana', 'Bone', [$this->step()]), 'The identifier of a recipe is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana@x', 'Bone', [$this->step()]), 'The identifier of an author is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana', str_repeat('n', 201), [$this->step()]), 'The name of a recipe is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana', 'Bone', [$this->step()], str_repeat('s', 201)), 'The subject of a recipe is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(static fn (): Recipe => new Recipe('r1', 'ana', 'Bone', []), 'The steps of a recipe is between 1 and 50.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana', 'Bone', [...$steps, $this->step()]), 'The steps of a recipe is between 1 and 50.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana', 'Bone', [$this->step()], origin: new Origin('r1', 'bob')), 'A recipe is not adapted from itself.');
        $this->fails(fn (): Recipe => new Recipe('r1', 'ana', 'Bone', [$this->step()], revision: -1), 'The revision of a recipe is between 0 and '.\PHP_INT_MAX.'.');
    }

    public function testARecipeChangesIntoANewValue(): void
    {
        $photographed = new Step(Technique::Highlight, $this->paint(), 'Edges', photo: new Photo('p.jpg', 'Ana', 'Edges'));
        $recipe = new Recipe('r1', 'ana', 'Bone', [$photographed], 'Skulls', null, false, 3);

        $saved = $recipe->saved();
        self::assertSame([4, 'Bone', false], [$saved->revision, $saved->name, $saved->shared]);
        self::assertSame(3, $recipe->revision);

        $last = new Recipe('r1', 'ana', 'Bone', [$photographed], revision: \PHP_INT_MAX - 1)->saved();
        self::assertSame(\PHP_INT_MAX, $last->revision);
        $this->fails(static fn (): Recipe => $last->saved(), 'The revision of a recipe to save is between 0 and 9223372036854775806.');

        $shared = $recipe->sharedAs(true);
        self::assertSame([true, 3, [$photographed], 'Skulls'], [$shared->shared, $shared->revision, $shared->steps, $shared->subject]);

        $kept = new Recipe('r2', 'ana', 'Rust', [$photographed], origin: new Origin('r0', 'bob'), shared: true, revision: 5);
        $revised = $kept->revisedAs('Old rust', [$this->step()], null, 2);
        self::assertSame(['r2', 'ana', 'Old rust', ['Two thin coats'], null, $kept->origin, true, 2], [$revised->id, $revised->author, $revised->name, array_map(static fn (Step $step): string => $step->instruction, $revised->steps), $revised->subject, $revised->origin, $revised->shared, $revised->revision]);

        $adapted = $shared->adaptedBy('r9', 'bob');
        self::assertSame(['r9', 'bob', 'Bone', 'Skulls', false, 0], [$adapted->id, $adapted->author, $adapted->name, $adapted->subject, $adapted->shared, $adapted->revision]);
        self::assertEquals(new Origin('r1', 'ana'), $adapted->origin);
        self::assertEquals([$photographed->withoutPhoto()], $adapted->steps);
        self::assertNotNull($shared->steps[0]->photo);

        self::assertTrue($recipe->isSeenBy('ana'));
        self::assertFalse($recipe->isSeenBy('bob'));
        self::assertTrue($shared->isSeenBy('bob'));
    }

    private function paint(): Paint
    {
        return new Paint('Acme', 'Base', 'Bone White');
    }

    private function step(): Step
    {
        return new Step(Technique::BaseCoat, $this->paint(), 'Two thin coats');
    }

    /**
     * @param Closure(): mixed $act
     */
    private function fails(Closure $act, string $message): void
    {
        try {
            $act();
        } catch (Throwable $throwable) {
            self::assertInstanceOf(InvalidRecipe::class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
