<?php

declare(strict_types=1);

/*
 * The fuzz target of the painting recipes, run by `phil-dev fuzz`. Each group of three bytes writes, revises, shares,
 * adapts or removes a recipe, adds, removes or marks a paint on a shelf, declares or forgets two names of a pot, or
 * takes an author's name out of the adaptations, as the author or as another member. Any input
 * gives results or the library's own exception, never another error, and the recipes keep their promises: a refused
 * change writes nothing, nobody else changes a recipe, another member sees only what is shared, an adaptation keeps
 * the credit of its original until that author takes it back, what a recipe lacks is never on the shelf, and what is to
 * buy again is always marked almost empty.
 */
use Tilttek\PaintRecipes\Exception\PaintRecipesExceptionInterface;
use Tilttek\PaintRecipes\Mix;
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\PaintRecipes;
use Tilttek\PaintRecipes\Part;
use Tilttek\PaintRecipes\Photo;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\SamePot;
use Tilttek\PaintRecipes\Step;
use Tilttek\PaintRecipes\Store\InMemoryRecipeStore;
use Tilttek\PaintRecipes\Technique;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $store = new InMemoryRecipeStore();
    $recipes = new PaintRecipes($store);
    $members = ['ana', 'bob'];
    $techniques = Technique::cases();
    $paints = [new Paint('Acme', 'Base', 'Écru'), new Paint('Acme', 'Wash', 'Sepia'), new Paint('Other', 'Ink', 'Écarlate'), new Paint('acme', 'BASE', "e\u{301}CRU")];
    $mixes = [new Mix([new Part($paints[0], 2), new Part($paints[1])]), new Mix([new Part($paints[2]), new Part($paints[0])])];
    $steps = static fn (int $a, int $b): array => array_map(
        static fn (int $i): Step => new Step($techniques[($a + $i) % 8], 0 === ($a + $b + $i) % 3 ? $mixes[$b % 2] : $paints[($b + $i) % 4], "Paint\r\nthen dry", alternatives: 0 === $i % 2 ? [] : [$paints[($a + $i + 1) % 4]], photo: 0 === $b % 3 ? new Photo('p.jpg', 'Ana', 'Done') : null),
        range(0, $a % 4),
    );

    foreach (str_split($input, 3) as $chunk) {
        if (3 !== strlen($chunk)) {
            break;
        }

        [$a, $b, $c] = array_map(ord(...), str_split($chunk));
        $member = $members[$b % 2];
        $recipe = 'r'.($c % 4);
        $before = $store->recipe($recipe);
        $target = 'r'.($a % 4);
        $targetBefore = $store->recipe($target);

        try {
            match ($a % 13) {
                0 => $recipes->write(new Recipe($recipe, $member, 'Recipe', $steps($a, $b), shared: 0 === $c % 3)),
                1 => $recipes->revise($recipe, 'Revised', $steps($b, $c), null, $before->revision ?? $b % 3, $member),
                2 => $recipes->share($recipe, 0 === $b % 2, $member),
                3 => $recipes->adapt($recipe, $target, $member),
                4 => $recipes->addPaint($member, $paints[$c % 4]),
                5 => $recipes->removePaint($member, $paints[$c % 4]),
                6 => $recipes->remove($recipe, $member),
                7 => $recipes->markLow($member, $paints[$c % 4], 0 === $b % 4),
                8 => $recipes->declareSamePot($member, new SamePot($paints[$b % 4], $paints[$c % 4])),
                9 => $recipes->forgetSamePot($member, new SamePot($paints[$b % 4], $paints[$c % 4])),
                10 => $recipes->anonymizeCredit($member),
                default => $recipes->toBuyAgain($member),
            };
        } catch (PaintRecipesExceptionInterface) {
            if ($before !== $store->recipe($recipe) || $targetBefore !== $store->recipe($target)) {
                throw new LogicException('A refused change wrote a recipe.');
            }

            continue;
        }

        $after = $store->recipe($recipe);
        $adapted = $store->recipe($target);

        if (3 === $a % 13 && $before instanceof Recipe && (!$adapted instanceof Recipe || $adapted->origin?->recipe !== $before->id || $adapted->origin->author !== $before->author || [] !== array_filter($adapted->steps, static fn (Step $step): bool => $step->photo instanceof Photo))) {
            throw new LogicException('An adaptation lost the credit of its original, or kept its photos.');
        }

        if (10 === $a % 13) {
            foreach ($members as $author) {
                if (array_any($store->recipes($author), static fn (Recipe $kept): bool => $kept->origin?->author === $member)) {
                    throw new LogicException('An adaptation still names an author who took their name out.');
                }
            }
        } elseif ($before instanceof Recipe && $after !== $before && $before->author !== $member) {
            throw new LogicException('A member changed a recipe that is not theirs.');
        }

        foreach ($members as $author) {
            $other = 'ana' === $author ? 'bob' : 'ana';

            foreach ($recipes->recipes($author, $other) as $seen) {
                if (!$seen->shared) {
                    throw new LogicException('Another member sees a recipe that is not shared.');
                }
            }

            foreach ($recipes->toBuyAgain($author) as $again) {
                if (!in_array($again, $recipes->lowPaints($author), true)) {
                    throw new LogicException('A paint to buy again is not marked almost empty.');
                }
            }

            foreach ($recipes->recipes($author, $author) as $kept) {
                foreach ($recipes->missing($kept->id, $author) as $lacking) {
                    foreach ($recipes->shelf($author) as $owned) {
                        if ($owned->isSameAs($lacking)) {
                            throw new LogicException('A recipe lacks a paint on the shelf.');
                        }
                    }
                }
            }
        }
    }
});
