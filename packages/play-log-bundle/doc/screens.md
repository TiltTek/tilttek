# Screens

Under the prefix of the routes. Every answer is private and never kept in a cache. A visitor is sent to the login of the
firewall.

| Page | What it does |
|---|---|
| `/mine` | The plays where the member holds a seat they confirmed, 25 a page, by period, and the files to take home. |
| `/logged` | The plays the member logged, their own seat among the players or not. |
| `/groups/{group}` | The plays of a group the member plays in. |
| `/to-confirm` | The seats others gave the member: confirm, or decline. |
| `/declined` | The seats the member declined, and the lifting of each refusal. |
| `/statistics`, `/groups/{group}/statistics` | What the plays add up to, by period. |
| `/add`, `/add/{game}` | Which game was played, then the play. |
| `/play/{play}` | One play. |
| `/play/{play}/edit` | The correction and the deletion, for the member who logged the play. |
| `/play/{play}/game` | Another game for a play logged under the wrong one. |
| `/export.csv`, `/export.json` | The plays of `/mine`, 10,000 at most, of the period of the address when it has one. |

## An export while plays are written

An export reads the plays 200 at a time. One of these plays logged, corrected or deleted meanwhile can move those after
it: a play may then be missing from the file, or be there twice. Nothing is lost in the log: the same export asked again,
while nobody writes, holds every play once. A program that reads the file tells two plays apart by their `id`.

## Who reads a play

The member who logged it, those who hold a seat of it, those who declined one, and the members of its group. For
anybody else, it is not found, as if it did not exist. A seat not confirmed yet reads as a guest's to everybody but its
member and who logged the play. The statistics of a member are for them alone.

When the group of a play is not one of the reader's, the pages say "read by a group you are not in", never which one. In
the files, `group` is then empty and `other_group` is 1 in CSV, true in JSON.

## Logging a play

The form shows four players, the member first; the button "More players" adds four lines, up to 100 seats, and saves
nothing. A line left at "Nobody" is ignored. The players offered are those `PlayerDirectory::companions()` gives, and
the groups those `PlayerAccess::groups()` gives. A date before 1900 or more than a day ahead is refused.

The form keeps a key drawn with the page: sent twice, it logs the play once and shows it. Sent again
with other values, it is refused, and the play already logged stays as it is.

A correction keeps the seats the members confirmed, unless it gives the play to a group, or to another one: these seats
wait again in `/to-confirm`, the group reads them as a guest's, and the play leaves the lists and the statistics of
these members until they confirm. The seats `PlayerConsent` allows for that group stay confirmed. A confirmation holds
for the group its page showed: it is refused, and says that the play has changed, when the play went to another one
meanwhile. Whoever declined their seat is no longer offered. A correction made on an older version is refused, and says
that the play has changed. The date field shows no seconds: left as it is, the play keeps the moment it has, to the
second.

## The statistics

They read at most 10,000 plays, the latest first, and say when there are more. The h-index is the most games played at
least as many times as their number: 5 when five games were played at least five times each.

## What a page answers

A form refused is shown again with its reason and the status 422. A button refused goes back to its page, which says
why. A button whose CSRF token is missing or old gets the status 403.
