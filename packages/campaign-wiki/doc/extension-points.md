# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the pages and their appearances | Implement `Contract\WikiStoreInterface`, and pass it to `Wiki`. |
| Act on what happened | Implement `Contract\WikiObserverInterface`, and pass it to `Wiki`. |
| Show a page | Render the `Segment`s of each `BlockView` of a `PageView`: text, link or name no page holds. |
| Say who may write or read | Check it in the application before calling `Wiki`. |

## The store

`Contract\WikiStoreInterface` keeps the pages, each at a version, and their appearances:

- `page()` gives one by its identifier, or null; `pages()` gives those of a campaign, in the order they were first
  kept; `countPages()` says how many a campaign holds;
- `pagesNamed()` gives, by key, the pages of a campaign holding the name keys asked, leaving out the keys no page
  holds; `pagesMentioning()` gives the pages of a campaign whose blocks mention one of the keys, in the order they were
  first kept;
- `save()` keeps a page at the next version and returns it. One at version 0 is new, and the store has none of its
  identifier; any other is kept only when the store holds it at that version, in the same campaign. A name key
  another page of the campaign holds is refused too. `WikiConflict` is raised in each case, nothing kept;
- `delete()` erases a page with its appearances, when the store holds it at its version, and raises `WikiConflict`
  otherwise, nothing erased;
- `appearances()` gives where a page appears, in the order kept; `addAppearance()` keeps one, and returns false when
  one of the same kind and reference is kept already; `removeAppearance()` erases one, and says whether there was one.

`Page::nameKeys()` and `Page::mentionKeys()` give the keys to index. A database store holds:

- a table of the names, unique on the campaign and the key, written with the page in one transaction: two editors
  giving the same name at once are told apart by the unique key, the second refused with `WikiConflict`;
- a table of the mentions, the campaign, the key and the page, indexed on the campaign and the key, rewritten with the
  page: `pagesMentioning()` reads it at each "mentioned in";
- the blocks with the page, as JSON or in their own table, each with its identifier, its text and its secret.

`Store\InMemoryWikiStore` keeps them in memory, as long as the object lasts: it is for tests.

## The observer and its events

`Contract\WikiObserverInterface::notify()` is told each fact once it is kept, by identifiers only:

| Event | When | Carries |
|---|---|---|
| `Event\PageCreated` | A page was created. | the page, the campaign |
| `Event\PageChanged` | Its names, its kind, its blocks or its secret changed. | the page, the campaign |
| `Event\PageRemoved` | A page was erased, with its appearances. | the page, the campaign |
| `Event\AppearanceAdded` | A page was noted as appearing somewhere. | the page, the campaign, the kind, the reference |
| `Event\AppearanceRemoved` | An appearance was taken back. | the page, the campaign, the kind, the reference |

Every event implements `Event\WikiEventInterface`. A change that changes nothing keeps nothing and tells nothing. No
event carries a title or a text: an application sends a message with the identifiers alone — to refresh the search
index, to push the page to the readers who have it open —, and the handler reads the rest from the store, through a
snapshot of each reader.

## Who may do what

`Wiki` does not know who calls it. The application checks before each call that the member may: the game master of
the campaign creates, renames, writes, hides and removes pages, notes their appearances, and reads `page()`, `pages()`
and the game master's snapshot; a player reads through the snapshot of their own perspective, never another's. An
application that lets players write pages checks it the same way, and never lets them hide a block behind a secret
they do not know.
