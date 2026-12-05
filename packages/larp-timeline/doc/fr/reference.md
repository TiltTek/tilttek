<!-- phil-dev source-sha256=25d1e296fd682c98fd7063058a24b61e5a189da6505ffd8e1417198d564504c7 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `WorldDate` | Une date du monde, du jour au siècle, approximative ou incertaine. |
| `Precision` | Jour, mois, année, décennie, siècle. |
| `Span` | Les jours qu'une date du monde couvre. |
| `Bound` | Le début ou la fin d'une entrée : connu, inconnu ou ouvert. |
| `BoundKind` | Connue, inconnue, ouverte. |
| `Entry` | Un événement ou une période, avec son audience, son heure de révélation et ses liens. |
| `Link` | Ce à quoi une entrée est liée : une intrigue, un personnage, une page. |
| `Audience` | Qui peut lire une entrée : tous, l'équipe, des clés. |
| `AudienceKind` | Tous, équipe, clés. |
| `Viewer` | Qui lit : l'équipe, ou un joueur et ses clés. |
| `RevealTime` | Le moment réel où une entrée est révélée, avec le fuseau de l'événement. |
| `Timeline` | Les entrées d'un monde, dans son calendrier. |
| `Status` | Où en est une entrée un jour donné. |
| `Layout` | Les entrées d'une fenêtre dans les rangées d'une frise. |
| `Placement` | Une entrée sur la frise : sa rangée, ses jours, ses bords. |
| `TimelineReader` | Ce qu'un lecteur voit maintenant, la prochaine révélation, ce qui a été révélé depuis. |
| `TimelineCodec` | La forme stockée d'une ligne du temps. |
| `Exception\LarpTimelineExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLarpTimeline` | Une valeur hors de sa forme ou de ses bornes, ou une date que le calendrier n'a pas. |
| `Exception\UnknownEntry` | Une entrée que la ligne du temps n'a pas. |
