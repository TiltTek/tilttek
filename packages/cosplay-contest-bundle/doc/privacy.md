# Privacy

## What is kept

- The members by the identifier your application gives, never a name nor an address: who wears a costume, who registered
  it, who judges, the scores they gave, and the entries they left to the other judges.
- Of an entry: the character, the work, the seconds on stage, the reference of its music, what it allows of its photos,
  whether one of its contestants is a minor, whether a guardian agrees, and whether the team has still to confirm it. The
  bundle keeps no photo and no age.
- Of a vote: the entry and a keyed hash of the badge. Who has the secret and the list of badges could still match them.

## Who reads it

Everybody reads the characters on stage, never the names of the contestants. The judges read the names of the entries
they score. They also read "No photos of this entry" when none may be taken, never why: an entry that refuses
them and one with a minor read the same. The organisers read all of them, and they alone read the agreements about the
photos and the minors, with who registered the entry, in its form.

## Export and erasure

With `phil/privacy-bundle`, the module `tilttek_cosplay_contest` gives a member their entries, their divisions as a
judge, the scores they gave and the entries they left to the others. Of a group, the agreements go to who registered it
only: they may be about somebody else.

The erasure withdraws the entries they are alone in, with their music, and takes them out of the groups, which go on
without them. It removes them from the jury, with their scores and the entries they left, so the standings may change;
awards already announced stay, and name entries only. The votes name nobody: neither the export nor the erasure can find
one.
