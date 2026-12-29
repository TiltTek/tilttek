# Upgrade

[Français](UPGRADE.fr.md)

What changes from one minor version of `tilttek/play-log` to the next, and what an application does about it. The
[changelog](CHANGELOG.md) lists every change.

## From 0.2 to 0.3

### An agreement given beforehand holds for one group

`Contract\PlayerConsent::allows()` receives the group of the play, or null when it has none. An application that
implements it adds the argument, and answers for that group only: its members read the name of whoever agreed. Here,
`Agreements` is a class of the application:

```php
use Tilttek\PlayLog\Contract\PlayerConsent;

final readonly class Friends implements PlayerConsent
{
    public function __construct(private Agreements $agreements)
    {
    }

    public function allows(string $member, string $recordedBy, ?string $group): bool
    {
        return $this->agreements->has($member, $recordedBy, $group);
    }
}
```

An agreement kept without its group does not say which group the member accepted: ask them again, or keep it for the
plays of no group. Answering true whatever the group names the member to groups they never accepted.

### A play given to another group asks its members again

`PlayLog::correct()` makes the confirmed seats wait again when the play goes to a group, or to another one, but for the
seat of the member who recorded it and those the consent allows for the new group. The observer is told `SeatPending` and
`SeatUnlinked`: ask the member then, as for a new seat. The plays already kept do not change.
