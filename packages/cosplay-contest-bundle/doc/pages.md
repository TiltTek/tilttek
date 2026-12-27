# Pages

The addresses are under the prefix of your routes. A contest that is not published is not found, except by its
organisers.

| Address | Who | What |
|---|---|---|
| `/` | Everybody | The published contests, and those a member runs that are not yet. |
| `/contest/{contest}` | Everybody | The divisions and their places, the running order once published, the awards once announced, and a member's own entries. |
| `/contest/{contest}/enter` | Members | The registration, while it is open. |
| `/contest/{contest}/entry/{entry}` | Who registered it, organisers | The correction while registrations are open, at any time for an organiser; the withdrawal at any time. |
| `/contest/{contest}/vote` | A badge | The public vote, between its opening and its closing. |
| `/contest/{contest}/jury` | Judges | The entries of their divisions, then the grid of each. |
| `/contest/{contest}/desk` | Organisers | The entries, the judges and the CSV file. |
| `/contest/{contest}/settings` | Organisers | The dates, the divisions, the publication and the removal. |
| `/contest/{contest}/order` | Organisers | The draw, the changes by hand and the publication. |
| `/contest/{contest}/awards` | Organisers | The scores, the votes and the announcement. |

## What to know

- An entry keeps its division: to change it, withdraw the entry and register again, at the end of the line.
- Who registers an entry wears one of its costumes. Afterwards an organiser, or who registered it, may change the
  people.
- A form tells when somebody else changed the entry or the settings since it was opened: it keeps nothing, and asks to
  open the page again.
- Only an organiser unticks "minor" once it is kept. The photos of a minor are never allowed without their guardian.
- Who registers an entry may be the minor. When they say that a guardian agrees to the photos, the desk shows "To confirm
  with the guardian": an organiser checks it with the guardian, then ticks the box in the form of the entry. Until then,
  no photo is allowed. The agreement is to confirm again when a contestant joins the entry, or when its photos may be
  seen by more people.
- An entry promoted after the draw is not in the running order: the page counts those missing, and a new draw adds them.
- An entry needs the scores of three judges to win an award of the jury.
- A judge reads which entries refuse photos, on their list and on the grid of each entry, without the reason.
- A judge scores between the opening and the closing of the judging, and may change their scores until then.
- The ballot holds the running order once it is published, or else every registered entry; 2 to 100 of them.
  Past 100, publish a running order of fewer entries, or there is no vote.
- The awards are announced once the judging and the vote are over. They then stay as they are, until an organiser takes
  them back.

## The vote by QR code

Print on each badge the address of the vote followed by its code:

```text
https://example.org/costume-contests/contest/spring/vote?badge=THE-CODE
```

The page asks for the code when the address has none. It tells its address to no other site, and the form sends the code
in no address. The access log of your web server may still keep it: a code that opens the vote only should open nothing
else.
