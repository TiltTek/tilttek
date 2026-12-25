# Calendar

A member asks for a calendar address on the page `/calendar`, and gives it to their calendar application, which reads it
from time to time.

## The address

It holds a secret of 256 bits drawn at random. The page shows it once: the database keeps its SHA-256 digest only. Asking
for another one replaces it, and the page removes it: the former address then answers 404, as any address that does not
exist. Whoever has the address reads the sessions, without signing in.

```php
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;

$secret = $feeds->issue($member);   // shown to the member, never kept
$feeds->revoke($member);
```

Call `revoke()` when an account is suspended: the address does not depend on the session of the member.

## The file

An iCalendar file (RFC 5545), written by `phil/calendar-sync`: the planned sessions the member plays in or runs, from 31
days back to 366 days ahead, 1000 at most, without those they said they are absent from. Each event has the name of the
campaign, its start and its end in UTC, and the address of its page, left out when the application is served from an IP
address or a name without a dot. It names no member.

A session moved keeps its identifier: the calendar moves the event. A session cancelled, or marked held, is no longer in
the file.

The answer is private, and carries an entity tag: an application that sends it back gets 304 when nothing changed.
