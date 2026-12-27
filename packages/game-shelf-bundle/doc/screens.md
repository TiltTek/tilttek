# Screens

Under the prefix of the routes. Every answer is private and never kept in a cache, that of a public shelf too. A visitor
is sent to the login of the firewall, but for a shelf shown to anyone.

| Page | Who | What it does |
|---|---|---|
| `/mine` | Members | Their copies, 50 a page, all of them or those of one status. |
| `/games` | Members | A search of the catalogue, to add a copy, wish a game or open its note. |
| `/game/{game}/copy` | Members | A new copy: its statuses, its edition, where it is kept and whether it may leave the house. |
| `/copy/{copy}` | Its member | The same, for a copy of the shelf. |
| `/copy/{copy}/remove`, `/game/{game}/wish/remove`, `/game/{game}/note/remove` | Its member | The copy, the wish or the note, and a button that removes it for good. |
| `/mine/remove` | Members | How many copies they have, and a button that removes them all; the wishes and the notes stay. |
| `/wishes` | Members | Their wishlist, by level, then in their own order. |
| `/game/{game}/wish` | Members | A wish: what of the game, and how much. |
| `/notes` | Members | Their notes. |
| `/game/{game}/note` | Members | A note: a rating, the plays, tags and a comment. |
| `/sharing` | Members | Who sees the shelf, who sees the wishlist, and whether the games are shown at the nights. |
| `/import`, `/import/report` | Members | A collection file, then what it did. |
| `/export/copies.csv`, `/export/wishlist.csv`, `/export/notes.csv` | Members | A part of their own shelf. |
| `/member/{member}`, `/member/{member}/wishes` | Who the member shows them to | The games and the wishlist of a member. |

## The shelf of another member

`ShelfAccess::opens()` is asked first, then the visibility the member chose. A shelf that does not exist, one kept
private and one the application refuses answer the same: a member gets a page not found, a visitor is sent to the login.
When only the wishlist is shown, the page of the shelf leads to it.

The others read the games, the statuses, the edition and the wishes. They never read where a box is kept, whether it may
leave the house, whether it was imported, nor the notes. A game the catalogue hides reads as "A game no longer listed"
to them, and keeps its title for its owner. These pages ask the search engines not to index them.

A member who opens their own page sees it as the other members do.

## The wishlist

It is read by level, "Must have" first, then the wishes without a level. The two buttons move a wish by one place within
its level; to change its level, the member edits it. "Add to my shelf" opens a new copy of the game and leaves the wish
where it is.

## What a page answers

Nothing is removed in one click: the link of a list opens a page that shows what goes, and its button removes it. The
page works without JavaScript. The page that removes all the copies keeps the version of the shelf it was drawn with:
when a copy was placed or changed since, nothing is removed, and the member reads the page again.

A form refused is shown again with its reason and the status 422. A button refused goes back to its page, which says
why. A button whose CSRF token is missing or old gets the status 403. The form of a new copy keeps a key drawn with the
page: sent twice, it adds one copy.

A change made while the shelf changes elsewhere is tried again, five times at most, before the page says so. A page that
finds the shelf changing under each of five readings answers 503, to be asked again a second later.
