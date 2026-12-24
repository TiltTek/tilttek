# Upgrading

## From 0.5 to 0.6

`tilttek/progression` 0.6 is required. Its `StreakStore` gains `markReminded()`: an application that aliases a
[store of its own](extension-points.md) adds the method, as the
[upgrade notes of the library](https://github.com/tilttek/progression/blob/main/doc/upgrading.md) describe. The tables do
not change, and an application on the bundle's own stores changes nothing.

A reminder that came back after a member turned it off or was erased, before 0.6, is still in
`tilttek_progression_streak_reminder`. Nothing in the table tells it from one the member wants: remove the rows of the
members erased, which the application knows, and let the others turn theirs off again.
