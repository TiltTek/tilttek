<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Tests\Unit;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\PaintRecipes\Contract\RecipeStoreInterface;
use Tilttek\PaintRecipes\Exception\InvalidRecipe;
use Tilttek\PaintRecipes\Exception\NotAllowed;
use Tilttek\PaintRecipes\Exception\RecipeConflict;
use Tilttek\PaintRecipes\Exception\RecipeNotFound;
use Tilttek\PaintRecipes\Internal\PotNames;
use Tilttek\PaintRecipes\Mix;
use Tilttek\PaintRecipes\Origin;
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\PaintRecipes;
use Tilttek\PaintRecipes\Part;
use Tilttek\PaintRecipes\Photo;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\SamePot;
use Tilttek\PaintRecipes\Step;
use Tilttek\PaintRecipes\Store\InMemoryRecipeStore;
use Tilttek\PaintRecipes\Technique;

#[CoversClass(PaintRecipes::class)]
#[CoversClass(InMemoryRecipeStore::class)]
#[CoversClass(PotNames::class)]
#[CoversClass(NotAllowed::class)]
final class PaintRecipesTest extends TestCase
{
    private InMemoryRecipeStore $store;

    private PaintRecipes $recipes;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryRecipeStore();
        $this->recipes = new PaintRecipes($this->store);
    }

    public function testARecipeIsWrittenOnceAndKept(): void
    {
        $written = $this->recipes->write($this->recipe('r1', 'ana'));

        self::assertSame(1, $written->revision);
        self::assertSame($written, $this->store->recipe('r1'));
        self::assertSame($written, $this->recipes->recipe('r1', 'ana'));

        $this->fails(fn (): Recipe => $this->recipes->write($this->recipe('r1', 'bob')), RecipeConflict::class, 'A recipe "r1" already exists.');
        $this->fails(fn (): Recipe => $this->recipes->write(new Recipe('r2', 'ana', 'Bone', [$this->step()], revision: 1)), InvalidRecipe::class, 'A recipe is written new, never saved before.');
        $this->fails(fn (): Recipe => $this->recipes->write(new Recipe('r2', 'ana', 'Bone', [$this->step()], origin: new Origin('r1', 'ana'))), InvalidRecipe::class, 'A recipe is adapted with adapt(), which links it to its original.');
        $this->fails(fn (): Recipe => $this->recipes->recipe('r9', 'ana'), RecipeNotFound::class, 'No recipe "r9".');
        self::assertNull($this->store->recipe('r2'));
    }

    public function testAnAuthorKeepsAThousandRecipes(): void
    {
        for ($i = 1; $i < PaintRecipes::MAX_RECIPES; ++$i) {
            $this->store->saveRecipe(new Recipe('r'.$i, 'ana', 'n', [$this->step()], revision: 1));
        }

        $this->store->saveRecipe(new Recipe('other', 'bob', 'n', [$this->step()], shared: true, revision: 1));
        self::assertSame(1, $this->recipes->write($this->recipe('last', 'ana'))->revision);
        $this->fails(fn (): Recipe => $this->recipes->write($this->recipe('more', 'ana')), InvalidRecipe::class, 'An author keeps 1000 recipes at most.');
        $this->fails(fn (): Recipe => $this->recipes->adapt('other', 'more', 'ana'), InvalidRecipe::class, 'An author keeps 1000 recipes at most.');
        self::assertSame(1, $this->recipes->write($this->recipe('more', 'bob'))->revision);
    }

    public function testOthersSeeOnlyWhatIsShared(): void
    {
        $this->recipes->write($this->recipe('r1', 'ana'));
        $this->recipes->write($this->recipe('r2', 'ana'));
        $this->recipes->write($this->recipe('r3', 'bob'));

        self::assertSame(['r1', 'r2'], $this->ids($this->recipes->recipes('ana', 'ana')));
        self::assertSame([], $this->recipes->recipes('ana', 'bob'));
        $this->fails(fn (): Recipe => $this->recipes->recipe('r1', 'bob'), RecipeNotFound::class, 'No recipe "r1".');
        $this->fails(fn (): Recipe => $this->recipes->share('r1', true, 'bob'), RecipeNotFound::class, 'No recipe "r1".');

        $shared = $this->recipes->share('r2', true, 'ana');
        self::assertSame([true, 2], [$shared->shared, $shared->revision]);
        self::assertSame(['r2'], $this->ids($this->recipes->recipes('ana', 'bob')));
        self::assertSame($shared, $this->recipes->recipe('r2', 'bob'));

        $this->fails(fn (): Recipe => $this->recipes->share('r2', false, 'bob'), NotAllowed::class, 'Only the author changes a recipe.');
        $this->fails(fn (): Recipe => $this->recipes->revise('r2', 'Mine', [$this->step()], null, 2, 'bob'), NotAllowed::class, 'Only the author changes a recipe.');
        $this->fails(fn (): null => $this->recipes->remove('r2', 'bob'), NotAllowed::class, 'Only the author changes a recipe.');
        self::assertSame($shared, $this->store->recipe('r2'));

        self::assertFalse($this->recipes->share('r2', false, 'ana')->shared);
        self::assertSame([], $this->recipes->recipes('ana', 'bob'));
    }

    public function testTheAuthorRevisesOverTheRevisionRead(): void
    {
        $written = $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [$this->step()], 'Skulls', shared: true));
        $steps = [$this->step(), new Step(Technique::Wash, new Paint('Acme', 'Wash', 'Sepia'), 'In the recesses')];

        $revised = $this->recipes->revise('r1', 'Old bone', $steps, null, $written->revision, 'ana');
        self::assertSame(['Old bone', null, 2, true], [$revised->name, $revised->subject, $revised->revision, $revised->shared]);
        self::assertSame($steps, $revised->steps);
        self::assertSame($revised, $this->store->recipe('r1'));

        $this->fails(fn (): Recipe => $this->recipes->revise('r1', 'Late', $steps, null, $written->revision, 'ana'), RecipeConflict::class, 'The recipe "r1" has changed since it was read: reload it and try again.');
        $this->fails(fn (): Recipe => $this->recipes->revise('r1', 'Late', [], null, 2, 'ana'), InvalidRecipe::class, 'The steps of a recipe is between 1 and 50.');
        self::assertSame($revised, $this->store->recipe('r1'));
    }

    public function testARemovedRecipeLeavesItsAdaptationsTheirCredit(): void
    {
        $photo = new Photo('p.jpg', 'Ana', 'The finished skull');
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [new Step(Technique::Highlight, $this->paint(), 'Edges', photo: $photo)], 'Skulls', shared: true));
        $this->recipes->write($this->recipe('r2', 'ana'));

        $adapted = $this->recipes->adapt('r1', 'b1', 'bob');
        self::assertSame(['b1', 'bob', 'Bone', 'Skulls', false, 1], [$adapted->id, $adapted->author, $adapted->name, $adapted->subject, $adapted->shared, $adapted->revision]);
        self::assertEquals(new Origin('r1', 'ana'), $adapted->origin);
        self::assertNull($adapted->steps[0]->photo);
        self::assertSame($adapted, $this->store->recipe('b1'));

        $own = $this->recipes->adapt('r2', 'a2', 'ana');
        self::assertEquals(new Origin('r2', 'ana'), $own->origin);

        $this->fails(fn (): Recipe => $this->recipes->adapt('r2', 'b2', 'bob'), RecipeNotFound::class, 'No recipe "r2".');
        $this->fails(fn (): Recipe => $this->recipes->adapt('r1', 'r2', 'bob'), RecipeConflict::class, 'A recipe "r2" already exists.');
        $this->fails(fn (): Recipe => $this->recipes->adapt('r1', '2', 'bob'), InvalidRecipe::class, 'The identifier of a recipe is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        self::assertSame([], $this->recipes->adaptations('r1', 'ana'));
        self::assertSame(['b1'], $this->ids($this->recipes->adaptations('r1', 'bob')));
        $this->recipes->share('b1', true, 'bob');
        self::assertSame(['b1'], $this->ids($this->recipes->adaptations('r1', 'ana')));
        $this->fails(fn (): array => $this->recipes->adaptations('r2', 'bob'), RecipeNotFound::class, 'No recipe "r2".');

        $this->recipes->remove('r1', 'ana');
        self::assertNull($this->store->recipe('r1'));
        self::assertEquals(new Origin('r1', 'ana'), $this->recipes->recipe('b1', 'ana')->origin);
        $this->fails(fn (): Recipe => $this->recipes->recipe('r1', 'ana'), RecipeNotFound::class, 'No recipe "r1".');
    }

    public function testTheShelfSaysWhatARecipeLacks(): void
    {
        $sepia = new Paint('Acme', 'Wash', 'Sepia');
        $brown = new Paint('Other', 'Ink', 'Brown');
        $white = new Paint('Acme', 'Layer', 'White');
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [
            $this->step(),
            new Step(Technique::Wash, $sepia, 'Recesses', alternatives: [$brown]),
            new Step(Technique::Highlight, $white, 'Edges'),
            new Step(Technique::Glaze, $this->paint(), 'Again'),
        ], shared: true));

        self::assertSame([], $this->recipes->shelf('bob'));
        self::assertSame([$this->paint()->key, $sepia->key, $white->key], $this->keys($this->recipes->missing('r1', 'bob')));

        $this->recipes->addPaint('bob', $brown);
        $this->recipes->addPaint('bob', new Paint(' acme ', 'BASE', 'bone white', '#EEEEEE'));
        self::assertSame([$white->key], $this->keys($this->recipes->missing('r1', 'bob')));
        self::assertSame([$brown->key, $this->paint()->key], $this->keys($this->recipes->shelf('bob')));
        self::assertSame('#EEEEEE', $this->recipes->shelf('bob')[1]->colour);

        $this->recipes->addPaint('bob', $this->paint());
        self::assertNull($this->recipes->shelf('bob')[1]->colour);
        self::assertCount(2, $this->recipes->shelf('bob'));
        self::assertSame([], $this->recipes->shelf('ana'));

        $this->recipes->removePaint('bob', $brown);
        $this->recipes->removePaint('bob', $white);
        self::assertSame([$sepia->key, $white->key], $this->keys($this->recipes->missing('r1', 'bob')));

        $this->recipes->write($this->recipe('r2', 'ana'));
        $this->fails(fn (): array => $this->recipes->missing('r2', 'bob'), RecipeNotFound::class, 'No recipe "r2".');
        $this->fails(fn (): null => $this->recipes->addPaint('bob@x', $brown), InvalidRecipe::class, 'The identifier of a member is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testAPaintIsOwnedHoweverItsAccentsWereTyped(): void
    {
        $composed = new Paint('Acme', 'Base', 'Écarlate');
        $decomposed = new Paint('Acme', 'Base', "E\u{301}carlate");
        $this->recipes->write(new Recipe('r1', 'ana', 'Cloak', [new Step(Technique::BaseCoat, $composed, 'All over')]));

        $this->recipes->addPaint('ana', $decomposed);
        self::assertSame([], $this->recipes->missing('r1', 'ana'));

        $this->recipes->addPaint('ana', $composed);
        self::assertSame([$composed], $this->recipes->shelf('ana'));

        $this->recipes->markLow('ana', $decomposed);
        self::assertSame([$composed], $this->recipes->toBuyAgain('ana'));

        $this->recipes->removePaint('ana', $decomposed);
        self::assertSame([], $this->recipes->shelf('ana'));
    }

    public function testAPaintAStoreKeptDecomposedIsReadComposed(): void
    {
        $store = self::createStub(RecipeStoreInterface::class);
        $store->method('recipe')->willReturn(new Recipe('r1', 'ana', 'Cloak', [new Step(Technique::BaseCoat, new Paint('Acme', 'Base', 'Écarlate'), 'All over')]));
        $store->method('paints')->willReturnCallback(static fn (): array => [new Paint('Acme', 'Base', "E\u{301}carlate")]);
        $recipes = new PaintRecipes($store);

        self::assertSame([], $recipes->missing('r1', 'ana'));
        self::assertSame('Écarlate', $recipes->shelf('ana')[0]->name);
    }

    public function testAShelfHoldsTwoThousandPaints(): void
    {
        for ($i = 1; $i < PaintRecipes::MAX_PAINTS; ++$i) {
            $this->store->savePaint('ana', new Paint('A', 'B', 'p'.$i));
        }

        $this->recipes->addPaint('ana', new Paint('A', 'B', 'last'));
        $this->recipes->addPaint('ana', new Paint('A', 'B', 'LAST', '#000000'));
        self::assertCount(PaintRecipes::MAX_PAINTS, $this->recipes->shelf('ana'));
        $this->fails(fn (): null => $this->recipes->addPaint('ana', new Paint('A', 'B', 'more')), InvalidRecipe::class, 'A shelf holds 2000 paints at most.');
        $this->recipes->addPaint('bob', new Paint('A', 'B', 'more'));
        self::assertCount(1, $this->recipes->shelf('bob'));
    }

    public function testAnIdentifierTakenAgainBringsNoAdaptation(): void
    {
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [$this->step()], shared: true));
        $this->recipes->adapt('r1', 'b1', 'bob');
        $this->recipes->share('b1', true, 'bob');
        $this->recipes->remove('r1', 'ana');

        $this->recipes->write($this->recipe('r1', 'eve'));
        self::assertSame([], $this->recipes->adaptations('r1', 'eve'));

        $this->recipes->remove('r1', 'eve');
        $this->recipes->write($this->recipe('r1', 'ana'));
        self::assertSame(['b1'], $this->ids($this->recipes->adaptations('r1', 'ana')));
    }

    public function testAnIdentifierOfAPrivateRecipeIsTaken(): void
    {
        $private = $this->recipes->write($this->recipe('r1', 'ana'));
        $this->recipes->write($this->recipe('b1', 'bob'));

        $this->fails(fn (): Recipe => $this->recipes->write($this->recipe('r1', 'bob')), RecipeConflict::class, 'A recipe "r1" already exists.');
        $this->fails(fn (): Recipe => $this->recipes->adapt('b1', 'r1', 'bob'), RecipeConflict::class, 'A recipe "r1" already exists.');
        self::assertSame($private, $this->store->recipe('r1'));
    }

    public function testARevisionReadOutOfBoundsIsRefused(): void
    {
        $written = $this->recipes->write($this->recipe('r1', 'ana'));

        $this->fails(fn (): Recipe => $this->recipes->revise('r1', 'Late', [$this->step()], null, \PHP_INT_MAX, 'ana'), InvalidRecipe::class, 'The revision of a recipe to save is between 0 and 9223372036854775806.');
        self::assertSame($written, $this->store->recipe('r1'));
    }

    public function testSharingDuringAnotherWriteIsRefused(): void
    {
        $store = self::createStub(RecipeStoreInterface::class);
        $store->method('recipe')->willReturn($this->recipe('r1', 'ana')->saved());
        $this->store->saveRecipe($this->recipe('r1', 'ana')->saved());
        $this->store->saveRecipe($this->recipe('r1', 'ana')->saved()->saved());
        // The service reads the first revision, and the store has kept a second one since.
        $store->method('saveRecipe')->willReturnCallback($this->store->saveRecipe(...));

        $this->fails(static fn (): Recipe => new PaintRecipes($store)->share('r1', true, 'ana'), RecipeConflict::class, 'The recipe "r1" has changed since it was read: reload it and try again.');
        self::assertFalse($this->store->recipe('r1')?->shared);
    }

    public function testWhatAMixLacksIsMissing(): void
    {
        [$a, $b, $c, $d, $e] = array_map(static fn (string $name): Paint => new Paint('M', 'R', $name), ['a', 'b', 'c', 'd', 'e']);
        $mix = new Mix([new Part($b, 2), new Part($a)]);
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [new Step(Technique::Layer, $mix, 'Edges', alternatives: [$c, new Mix([new Part($d), new Part($e)])])]));
        $missing = fn (): array => $this->recipes->missing('r1', 'ana');

        self::assertSame([$b, $a], $missing());
        $this->recipes->addPaint('ana', $d);
        self::assertSame([$b, $a], $missing());
        $this->recipes->addPaint('ana', $b);
        self::assertSame([$a], $missing());
        $this->recipes->addPaint('ana', $a);
        self::assertSame([], $missing());

        $this->recipes->removePaint('ana', $a);
        $this->recipes->addPaint('ana', $c);
        self::assertSame([], $missing());
        $this->recipes->removePaint('ana', $c);
        $this->recipes->addPaint('ana', $e);
        self::assertSame([], $missing());
    }

    public function testAPotRenamedIsOwnedUnderEitherName(): void
    {
        [$a, $b, $c] = array_map(static fn (string $maker): Paint => new Paint($maker, 'Base', 'Bone'), ['A', 'B', 'C']);
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [new Step(Technique::BaseCoat, $a, 'Coat'), new Step(Technique::Glaze, $c, 'Glaze')], shared: true));
        $this->recipes->declareSamePot('ana', $ab = new SamePot($a, $b));
        $this->recipes->declareSamePot('ana', $bc = new SamePot($b, $c));
        self::assertSame([$ab, $bc], $this->recipes->samePots('ana'));

        self::assertSame([$a], $this->recipes->missing('r1', 'ana'));
        self::assertSame([$a, $c], $this->recipes->missing('r1', 'bob'));

        // A loop of names is one pot still.
        $this->recipes->declareSamePot('ana', $ca = new SamePot($c, $a));

        foreach ([$a, $b, $c] as $owned) {
            $this->recipes->addPaint('ana', $owned);
            self::assertSame([], $this->recipes->missing('r1', 'ana'));
            $this->recipes->removePaint('ana', $owned);
        }

        $this->recipes->forgetSamePot('ana', new SamePot($a, $c));
        self::assertSame([$ab, $bc], $this->recipes->samePots('ana'));
        $this->recipes->addPaint('ana', $c);
        self::assertSame([], $this->recipes->missing('r1', 'ana'));
        $this->recipes->forgetSamePot('ana', new SamePot($b, $a));
        self::assertSame([$a], $this->recipes->missing('r1', 'ana'));
        self::assertNotSame($ca->key, $bc->key);
    }

    public function testAMemberDeclaresTwoThousandPairs(): void
    {
        $pair = static fn (string $name): SamePot => new SamePot(new Paint('Old', 'Base', $name), new Paint('New', 'Base', $name));

        for ($i = 1; $i < PaintRecipes::MAX_SAME_POTS; ++$i) {
            $this->store->saveSamePot('ana', $pair('p'.$i));
        }

        $this->recipes->declareSamePot('ana', $pair('last'));
        $this->fails(fn (): null => $this->recipes->declareSamePot('ana', $pair('more')), InvalidRecipe::class, 'A member declares 2000 pairs of names at most.');
        $this->recipes->declareSamePot('ana', $again = $pair('LAST'));
        self::assertCount(PaintRecipes::MAX_SAME_POTS, $this->recipes->samePots('ana'));
        self::assertContains($again, $this->recipes->samePots('ana'));

        $this->recipes->declareSamePot('bob', $pair('more'));
        self::assertCount(1, $this->recipes->samePots('bob'));
        $this->fails(fn (): null => $this->recipes->declareSamePot('bob@x', $pair('more')), InvalidRecipe::class, 'The identifier of a member is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    public function testAPotAlmostEmptyIsStillOwned(): void
    {
        $bone = $this->paint();
        $sepia = new Paint('Acme', 'Wash', 'Sepia');
        $this->recipes->write($this->recipe('r1', 'ana'));
        $this->recipes->addPaint('ana', $sepia);
        $this->fails(fn (): null => $this->recipes->markLow('ana', $bone), InvalidRecipe::class, 'Only a paint on the shelf is marked almost empty.');
        $this->recipes->declareSamePot('ana', new SamePot($bone, $sepia));
        $this->fails(fn (): null => $this->recipes->markLow('ana', $bone), InvalidRecipe::class, 'Only a paint on the shelf is marked almost empty.');

        $this->recipes->addPaint('ana', $bone);
        $this->recipes->markLow('ana', $bone);
        self::assertSame([$bone], $this->recipes->lowPaints('ana'));
        self::assertSame([], $this->recipes->lowPaints('bob'));
        self::assertSame([], $this->recipes->missing('r1', 'ana'));

        $this->recipes->addPaint('ana', $repainted = new Paint('ACME', 'Base', 'Bone White', '#EEEEEE'));
        self::assertSame([$repainted], $this->recipes->lowPaints('ana'));
        $this->recipes->markLow('ana', $bone, false);
        self::assertSame([], $this->recipes->lowPaints('ana'));

        $this->recipes->markLow('ana', $bone);
        $this->recipes->removePaint('ana', $bone);
        $this->recipes->addPaint('ana', $bone);
        self::assertSame([], $this->recipes->lowPaints('ana'));
    }

    public function testTheStoreMarksOnlyAPaintOnTheShelf(): void
    {
        $this->store->markPaint('ana', $this->paint()->key, true);
        $this->store->savePaint('ana', $this->paint());

        self::assertSame([], $this->store->lowPaints('ana'));
    }

    public function testThePaintsToBuyAgainAreListedByPot(): void
    {
        [$a, $b, $c, $d, $e] = array_map(static fn (string $name): Paint => new Paint('M', 'R', $name), ['a', 'b', 'c', 'd', 'e']);

        foreach ([$a, $b, $c, $d, $e] as $paint) {
            $this->recipes->addPaint('ana', $paint);
        }

        self::assertSame([], $this->recipes->toBuyAgain('ana'));

        foreach ([$d, $b, $a] as $paint) {
            $this->recipes->markLow('ana', $paint);
        }

        self::assertSame([$a, $b, $d], $this->recipes->toBuyAgain('ana'));
        $this->recipes->declareSamePot('ana', new SamePot($b, $a));
        self::assertSame([$a, $d], $this->recipes->toBuyAgain('ana'));
        $this->recipes->declareSamePot('ana', new SamePot($d, $e));
        self::assertSame([$a], $this->recipes->toBuyAgain('ana'));
        self::assertSame([], $this->recipes->toBuyAgain('bob'));
    }

    public function testAnAuthorWhoLeavesMayTakeTheirNameOutOfTheAdaptations(): void
    {
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [$this->step()], 'Skulls', shared: true));
        $this->recipes->write(new Recipe('r2', 'eve', 'Rust', [$this->step()], shared: true));

        $adapted = $this->recipes->adapt('r1', 'b1', 'bob');
        $own = $this->recipes->write($this->recipe('b0', 'bob'));
        $credited = $this->recipes->adapt('r2', 'b2', 'bob');
        $this->recipes->adapt('r1', 'e1', 'eve');
        $this->recipes->remove('r1', 'ana');

        $this->recipes->anonymizeCredit('ana');

        $anonymous = $this->recipes->recipe('b1', 'bob');
        self::assertTrue($anonymous->origin?->isAnonymous());
        self::assertSame([2, $adapted->steps, 'Skulls'], [$anonymous->revision, $anonymous->steps, $anonymous->subject]);
        self::assertTrue($this->recipes->recipe('e1', 'eve')->origin?->isAnonymous());
        self::assertSame([$own, $credited], [$this->recipes->recipe('b0', 'bob'), $this->recipes->recipe('b2', 'bob')]);

        // Who read the recipe before cannot bring the name back.
        $this->fails(fn (): null => $this->store->saveRecipe($adapted->sharedAs(true)->saved()), RecipeConflict::class, 'The recipe "b1" has changed since it was read: reload it and try again.');
        self::assertTrue($this->recipes->share('b1', true, 'bob')->origin?->isAnonymous());

        $this->recipes->write($this->recipe('r1', 'ana'));
        self::assertSame([], $this->recipes->adaptations('r1', 'ana'));

        $this->recipes->anonymizeCredit('ana');
        self::assertSame(3, $this->recipes->recipe('b1', 'bob')->revision);
        $this->fails(fn (): null => $this->recipes->anonymizeCredit('ana@x'), InvalidRecipe::class, 'The identifier of an author is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
    }

    /** The steps of "A member's data" in doc/recipes.md. */
    public function testAMemberIsExportedAndErased(): void
    {
        $sepia = new Paint('Acme', 'Wash', 'Sepia');
        $this->recipes->write(new Recipe('r1', 'ana', 'Bone', [$this->step()], shared: true));
        $this->recipes->write($this->recipe('r2', 'ana'));
        $this->recipes->adapt('r1', 'b1', 'bob');
        $this->recipes->addPaint('ana', $this->paint());
        $this->recipes->markLow('ana', $this->paint());
        $this->recipes->declareSamePot('ana', new SamePot($this->paint(), $sepia));

        foreach ($this->recipes->recipes('ana', 'ana') as $recipe) {
            $this->recipes->remove($recipe->id, 'ana');
        }

        foreach ($this->recipes->shelf('ana') as $paint) {
            $this->recipes->removePaint('ana', $paint);
        }

        foreach ($this->recipes->samePots('ana') as $same) {
            $this->recipes->forgetSamePot('ana', $same);
        }

        self::assertSame([[], [], [], []], [$this->recipes->recipes('ana', 'ana'), $this->recipes->shelf('ana'), $this->recipes->lowPaints('ana'), $this->recipes->samePots('ana')]);
        self::assertEquals(new Origin('r1', 'ana'), $this->recipes->recipe('b1', 'bob')->origin);
    }

    /** One chain through all the pairs a member may declare, declared from either end. */
    public function testTheLongestChainOfNamesIsOnePot(): void
    {
        $paints = array_map(static fn (int $i): Paint => new Paint('M', 'R', 'p'.$i), range(0, PaintRecipes::MAX_SAME_POTS));
        $pairs = array_map(static fn (Paint $one, Paint $other): SamePot => new SamePot($one, $other), \array_slice($paints, 0, -1), \array_slice($paints, 1));

        foreach (['ana' => $pairs, 'bob' => array_reverse($pairs)] as $member => $declared) {
            $this->recipes->write(new Recipe('r-'.$member, $member, 'Bone', [new Step(Technique::Wash, $paints[0], 'Wash')]));

            foreach ($declared as $pair) {
                $this->store->saveSamePot($member, $pair);
            }

            foreach (\array_slice($paints, 1) as $paint) {
                $this->store->savePaint($member, $paint);
                $this->store->markPaint($member, $paint->key, true);
            }

            self::assertSame([], $this->recipes->missing('r-'.$member, $member));
            self::assertSame([$paints[1]], $this->recipes->toBuyAgain($member));
        }
    }

    public function testTheStoreListsRecipesInOrder(): void
    {
        $ana = $this->recipes->write($this->recipe('r1', 'ana'));
        $bob = $this->recipes->write($this->recipe('r2', 'bob'));
        $this->recipes->share('r1', true, 'ana');
        $first = $this->recipes->adapt('r1', 'b1', 'bob');
        $second = $this->recipes->adapt('r1', 'b2', 'bob');

        self::assertSame([$bob, $first, $second], $this->store->recipes('bob'));
        self::assertSame([$first, $second], $this->store->adaptationsOf('r1'));
        self::assertSame([], $this->store->adaptationsOf($ana->id.'x'));
    }

    private function paint(): Paint
    {
        return new Paint('Acme', 'Base', 'Bone White');
    }

    private function step(): Step
    {
        return new Step(Technique::BaseCoat, $this->paint(), 'Two thin coats');
    }

    private function recipe(string $id, string $author): Recipe
    {
        return new Recipe($id, $author, 'Bone', [$this->step()]);
    }

    /**
     * @param list<Recipe> $recipes
     *
     * @return list<string>
     */
    private function ids(array $recipes): array
    {
        return array_map(static fn (Recipe $recipe): string => $recipe->id, $recipes);
    }

    /**
     * @param list<Paint> $paints
     *
     * @return list<string>
     */
    private function keys(array $paints): array
    {
        return array_map(static fn (Paint $paint): string => $paint->key, $paints);
    }

    /**
     * @param Closure(): mixed        $act
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $act, string $class, string $message): void
    {
        try {
            $act();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
