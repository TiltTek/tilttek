# The recipes

## Paints

A `Paint` is a paint as its maker sells it: the maker, the range and the name, each up to 100 bytes, and, if the
member gives one, a swatch as `#` and six hexadecimal digits.

```php
$bone = new Paint('Maker', 'Base', 'Bone White', '#E8DCC0');
```

The library ships no catalogue: members type the paints they use. Two paints are the same when their maker, range and
name match without regard to case or surrounding spaces, in any alphabet: "Écarlate" and "ÉCARLATE" are one paint
(`isSameAs()`, `$key`). An accent still counts: "Ecarlate" is another. Depending on the device, "é" is typed as one
character or as an "e" and its accent: the library keeps the names, and every other text, in the composed form (NFC), so
both are the same paint. Only `Photo::$location` is kept as given, since it designates a file. Two paints of different
makers are never the same, however alike their colours: the swatch is shown, never compared. A member may still say that
two names are one pot: see [A pot renamed](#a-pot-renamed).

## Steps

A `Step` lays one paint, or one mix, with one `Technique` — `Primer`, `BaseCoat`, `Wash`, `Drybrush`, `Layer`,
`Highlight`, `Glaze` or `Varnish` — and says what to do in up to 2,000 bytes, on one line or several. The line breaks a
browser sends (`\r\n`) are kept as `\n`; a template shows them with `nl2br` or `white-space: pre-line`. It may name its
tool, and up to five alternatives: other paints or mixes its author has tried for the step and vouches for. A step names
each paint or mix once, its alternatives included.

```php
new Step(Technique::Wash, $sepia, 'Into the recesses, then let it dry.', tool: 'Size 2 brush', alternatives: [$brownInk]);
new Step(Technique::Varnish, $matt, "Wait a full day.\nTwo light coats, never on a humid one.");
```

## Mixes

A `Mix` takes the place of the paint of a step, or of an alternative: two to five paints, each once, with its part from
1 to 100, one if not given. Parts are of the same size, whatever the member measures with: drops, brushfuls.

```php
$shade = new Mix([new Part($bone, 2), new Part($sepia)]); // two parts of bone for one of sepia
new Step(Technique::Layer, $shade, 'The raised edges, wet on dry.', alternatives: [$paleBrown]);
```

The order does not count, and only the proportion does: 2 for 1 and 4 for 2 are the same mix (`$key`). A medium sold in
a pot is a paint like another; water goes in the instruction. `Step::choices()` gives the paint or the mix of the step,
then its alternatives; `Step::paints()` gives every paint they name, each once.

## Photos

A step may carry a `Photo`: where the application keeps the image (a key of its storage or an address), who took it,
and what it shows in words. The library never holds the image. The credit and the description are required: a shared
recipe shows someone's work, and the description is the text alternative of the image.

## Recipes

A `Recipe` has an identifier, an author, a name, 1 to 50 steps in the order they are painted and, if the author says,
its subject: bone, rusted armour, a cloak. `write()` keeps a new recipe; an author keeps 1,000 at most.

```php
$recipes->write(new Recipe('bone', 'member-ana', 'Old bone', [$base, $wash], 'Skeletons'));
```

`revise()` replaces the name, the steps and the subject. The author passes the revision they read: when the recipe
was saved since, the store refuses with `RecipeConflict`, so that two writers never both revise it.

## Sharing

A recipe is its author's own: another member does not see it, and asking for it gives `RecipeNotFound`, as for a
recipe that does not exist. `share()` shows it to the other members, or hides it again. Only the author revises,
shares or removes a recipe.

One thing shows from outside: writing or adapting a recipe under an identifier already taken gives `RecipeConflict`,
even when the recipe that has it is private. Let the application draw the identifiers at random, never from the name of
the recipe or from what a member types: a conflict then says nothing, and a removed recipe's identifier is not taken
again by another.

## Adapting

`adapt()` copies a recipe the member may see into a new private recipe of theirs. The copy keeps an `Origin`: the
identifier of the original and its author. It leaves the photos behind, since they show the original author's work.
`adaptations()` lists the adaptations of a recipe the member may see. `remove()` forgets a recipe; its adaptations
keep their origin, and so its credit. They stay those of its author: when another member takes the identifier again,
`adaptations()` does not list them under the new recipe.

## The shelf

A member keeps the paints they own on their shelf: `addPaint()`, `removePaint()` and `shelf()`. Adding a paint already
there replaces it, its swatch included. A shelf holds 2,000 paints at most. The shelf is private: the application asks
for the member signed in.

`missing()` lists the paints a member lacks to paint a recipe they may see, in the order of its steps and each once: a
step is covered when the member owns its paint, all the paints of its mix, or one of its alternatives. Otherwise its
paint is missing, or, of its mix, the paints the member does not own.

```php
$recipes->missing('bone', 'member-bob'); // the paints to buy, step by step
```

## Buying again

`markLow()` marks a paint of the shelf almost empty, and takes the mark off once the pot is replaced; `addPaint()`
leaves the mark as it is. `lowPaints()` lists the paints marked, and `toBuyAgain()` the ones to buy: a pot the member
also owns under another name, with enough left, is not among them. A paint almost empty is still owned: `missing()` does
not list it.

```php
$recipes->markLow('member-bob', $bone);
$recipes->toBuyAgain('member-bob'); // [$bone]
$recipes->markLow('member-bob', $bone, false); // bought
```

## A pot renamed

When a maker renames its brand or a range, the pot on the shelf and the paint of a new recipe have two names, and the
paint seems missing. The member declares that they are the same pot:

```php
$recipes->declareSamePot('member-bob', new SamePot(
    new Paint('Old brand', 'Base', 'Bone White'),
    new Paint('New brand', 'Base', 'Bone White'),
));
```

`missing()` and `toBuyAgain()` then take the two names for one pot, listed once. Names chain: when A is B and B is C, A
is C. `samePots()` lists the pairs, and `forgetSamePot()` takes one back. The library declares none itself, and a
declaration holds only for the member who made it: it changes no recipe, and nobody else sees it. A member declares
2,000 pairs at most. It is for one pot with two names, not for two paints that look alike: those are alternatives, which
the author of a recipe vouches for.

## A member's data

`recipes($member, $member)`, `shelf($member)`, `lowPaints($member)` and `samePots($member)` give all the library keeps
of a member, for an export. To erase it, call `remove()` on each of those recipes, `removePaint()` on each paint of the
shelf and `forgetSamePot()` on each of those pairs, and delete the images from the application's storage: the library
only knows where they are.

The identifier of the member stays as the `Origin` of the recipes others adapted from theirs. Ask the person who leaves
whether that credit stays or becomes anonymous, and in the second case call `anonymizeCredit()`, once their recipes are
removed:

```php
$recipes->anonymizeCredit('member-ana');
```

The `Origin` of those recipes then names neither the author nor the original, which would lead back to them:
`isAnonymous()` is true, and the application shows "adapted from an anonymous member". It cannot be undone, and each
recipe moves one revision on: a member who was revising theirs at that moment is asked to reload it. Either way, give
the library an identifier that says nothing of the person, never a name.
