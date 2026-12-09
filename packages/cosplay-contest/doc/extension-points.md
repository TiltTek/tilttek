# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the registrations and the running order | Keep the forms `ContestCodec` writes, and read them back with it. |
| Judge with another grid or policy | Pass your criteria and your `ReviewPolicy` to `Jury::campaign()`. |
| Judge by pairs | Run the pairwise voting of phil/proposal-review on the campaign of `Jury`. |
| Collect the public votes | Keep `Vote` values under a unique key on the badge, and pass them to `PublicVote::count()`. |
| Give other awards | Read the standings of phil/proposal-review and the `Result` of phil/poll, and decide from them. |
| Show the names, the pictures, the music | Keep them in the application, under the identifiers the entries hold. |
