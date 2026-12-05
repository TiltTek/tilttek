<!-- phil-dev source-sha256=017bde2071270ea72cedb6258e0f7f9e309c1f5e6ea1b9f0f0a09e7f425a49cf -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\LarpTimelineExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidLarpTimeline` | `InvalidArgumentException` | Une date du monde, une borne, une entrée, un lien, une audience, un lecteur, une heure de révélation, une ligne du temps, une plage ou une forme stockée sort de sa forme ou de ses bornes, ou le calendrier n'a pas une date. |
| `UnknownEntry` | `OutOfBoundsException` | On demande à une ligne du temps une entrée qu'elle n'a pas. |

Les refus de `tilttek/fantasy-calendar` reviennent enveloppés dans `InvalidLarpTimeline`, leur cause gardée comme
exception précédente.

## Messages

| Message | Cause |
|---|---|
| `"spring" is not a world date: write 1420-03-15, 1420-03, 1420, 142X or 14XX, then ~, ? or % if needed.` | Un texte qui n'est pas une date du monde. |
| `The month 3 of the year 1421 of the calendar "reckoning" has no days.` | Un mois des années bissextiles, demandé une année commune. |
| `Entry "war" ends (1419) before it starts (1420-01).` | Une fin avant tous les jours du début. |
| `The wall time 2027-03-14 02:30 does not exist in America/Toronto: the clocks skip it.` | Une heure murale sautée. |
| `"EST" is not a region of the time zone database: name one, as America/Toronto, or UTC.` | Une abréviation ou un décalage. |
| `entries[0].audience: "everyone", "team" or a list of keys.` | Une forme stockée hors de sa forme, avec son lieu. |
| `The timeline holds no entry "nope".` | Un identifiant inconnu. |
