# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the counts elsewhere | Alias `Tilttek\PlayInsightsBundle\Application\Contract\TallyStore` to your own service: `add()` sums into the count of a key and day, `between()` reads a kind over days, both included. |
| Count from another source | Call `PlayRecorder` from your own listener or observer. |
| Show the counts another way | Read `PlayInsights`, or write a `SeriesSource` or `MetricSource` of `phil/reporting-bundle` on it. |

A store of your own keeps nothing but the key and the day: neither who played nor in which session.
