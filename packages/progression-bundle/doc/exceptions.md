# Exceptions

| Exception | Raised when |
|---|---|
| `Symfony\Component\Config\Definition\Exception\InvalidConfigurationException` | An option is of the wrong kind or out of range |
| `Tilttek\Progression\Exception\InvalidProgression` | A track, a curve, a milestone, a streak or a timezone does not hold together, when the container is compiled |
| `Tilttek\Progression\Exception\UnknownTrack`, `UnknownStreak` | A template or a service asks for a track or a streak none has |
| `Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken` | MySQL or MariaDB is asked to keep an identifier that differs by final spaces only from one already kept under the same key; a projection logs it and goes on |
| `UnexpectedValueException` | A row of a table holds a value of another type than its column — a database changed by hand |
