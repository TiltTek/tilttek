# Privacy and retention

What a member writes here is the details of their posts and the messages of their applications. The listings, the
responses and the introductions belong to `phil/matchmaking-bundle`, which the application exports and erases on its
own.

## How long a message is kept

| When | What happens to the message |
|---|---|
| The author declines the application, or its deadline passes | It is deleted, on the event `ResponseDeclined`. |
| The applicant takes it back with `LookingForGroup::withdraw()` | It is deleted with the response. |
| An introduction ends | It is deleted, on the event `IntroductionEnded`. |
| Anything else, an accepted application among them | It stays until `message_retention_days` after its sending, 180 by default. |

The last line needs the purge, scheduled once a day:

```sh
php bin/console tilttek:looking-for-group:purge
```

A pending response taken back with `Matchmaking::withdraw()` announces no event: its message waits for the purge. The
shortest retention, 30 days, is the longest an application may wait for its author, so that a message never goes before
the answer.

## Deleting a post

`phil/matchmaking-bundle` closes a listing and never deletes it. An application that deletes one also calls:

```php
$lookingForGroup->forget(ListingId::of('T-1'));
```

It deletes the details of the post and the messages of its applications. The purge does the same for the posts whose
listing is gone, when the call was missed.

## Export and erasure

With `phil/privacy-bundle` installed, the module `tilttek_looking_for_group` joins its requests, the data subject being
the identifier of the member:

- the export gives the details of their posts and the messages they wrote, not the messages they received, which are
  their applicants' own;
- the erasure deletes both, and with each post the messages of its applications. A listing left without details is found
  by no search. Running it again succeeds and reports the same.

Without `phil/privacy-bundle`, `Application\PostRecords` does the same with `postsOf()`, `applicationsOf()` and
`forgetMember()`.
