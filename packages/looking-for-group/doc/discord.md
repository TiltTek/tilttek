# Discord

A post is announced in a Discord forum channel through a webhook: `Discord\ForumAnnouncement` builds the body of the
execute-webhook request, which the application sends as JSON with its own HTTP client, to the webhook URL it keeps
secret.

```php
use Phil\Url\Url;
use Tilttek\LookingForGroup\Discord\ForumAnnouncement;
use Tilttek\LookingForGroup\Discord\ForumTags;

$tags = new ForumTags(
    systems: ['srd-5.2' => '1180000000000000001'],
    online: '1180000000000000002',
    inPerson: '1180000000000000003',
    beginners: '1180000000000000004',
    oneShot: '1180000000000000005',
    campaign: '1180000000000000006',
);
$body = ForumAnnouncement::of($title, $details, $location, Url::fromString('https://tables.example/tables/T-1'), $tags, $systems, 'fr')->payload();
```

| Field | Value |
|---|---|
| `thread_name` | The post's title, cut at 100 characters. |
| `content` | The systems by their names in the locale given, the languages, the seats, the area or "online", beginners, the format, the safety tools, and the link last; cut at 2 000 characters, the link always kept. `payload()` takes the application's own text instead, for a site in another language. |
| `applied_tags` | The snowflake IDs of the forum's tags: the first system, the place, beginners and the format before the other systems, each once, five at most. A meaning without a tag applies none. |
| `allowed_mentions` | `{"parse": []}`: no `@everyone` nor any other mention pings anyone, whatever the title says. |

Only the area of a place is announced, never the exact place, which the bundle shows to accepted players only. The
link is in `https`. An area is a member's own words: its ASCII punctuation is escaped, so that Discord shows
`[Montréal](https://…)` as text, never as a link. A text given to `payload()` is sent as it is: the application escapes
what its members wrote in it, and ends it with the link itself.
