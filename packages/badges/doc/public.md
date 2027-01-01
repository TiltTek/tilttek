# The public side: catalog, holders, friends

## The public catalog

`Gallery::catalog()` lists the published badges, without a member: it is visible without an account by default. A
site closes it with `new Gallery($badges, $earners, public: false)`, and `catalog()` then raises `AccessDenied`. A
hidden badge is left out, its criterion with it; drafts and archived badges too.

## They have it too

`Gallery::alsoHeldBy()` names the members who hold a badge and show it, never one who keeps it private, by page:

```php
$gallery = new Gallery($badges, $earners);
$members = $gallery->alsoHeldBy('ten-games', limit: 20);
$next = $gallery->alsoHeldBy('ten-games', limit: 20, after: end($members));
```

The members come from `Contract\Earners`, ordered by reference; a member who shows a badge withdrawn since is left out.
`Store\InMemoryProfileStore` implements it in memory; a database answers with one query on the badges shown. A draft
or a hidden badge raises `UnknownBadge`, and a closed catalog `AccessDenied`.

## Comparing with a friend

`Comparisons::compare()` sets two friends' badges side by side: those both show, those only the member shows, and
those only the friend shows. Only shown badges are compared, so no other consent is asked. The circle of friends comes
from the site through `Contract\Friends`; between members who are not friends, `AccessDenied` is raised.

```php
$comparison = new Comparisons($badges, $friends)->compare($member, $friend);
$comparison->both;    // list<Badge>
$comparison->mine;
$comparison->theirs;
```
