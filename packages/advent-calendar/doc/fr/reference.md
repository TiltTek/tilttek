<!-- phil-dev source-sha256=9b0608cd43484a8f970881e7a899ceecfab9c67f866ef459d159a6e4f0e14a87 -->
# Référence

| Type | Rôle |
|---|---|
| `AdventCalendar` | Ouvre les cases une fois, les montre comme un membre les voit, efface un membre |
| `Calendar` | Les cases par jour, leurs surprises, le fuseau horaire, la politique et la fermeture |
| `Surprise`, `SurpriseKind` | La récompense à laquelle renvoie une case ; des points, un insigne, un contenu ou un code |
| `OpeningPolicy`, `PolicyKind` | Combien de temps une case reste ouvrable ; jusqu'à la fermeture, le jour même ou un rattrapage |
| `OpeningWindow` | Quand une case peut s'ouvrir : de, inclus, jusqu'à, exclu |
| `Opening` | Une case qu'un membre a ouverte, quand, et la surprise qu'elle contenait |
| `OpenedBox` | Ce que répond `open()` : l'ouverture, la surprise, et si cet appel l'a ouverte |
| `BoxView`, `BoxState` | Une case telle qu'un membre la voit ; verrouillée, ouvrable, ouverte ou manquée |
| `Event\BoxOpened` | Envoyé une fois par première ouverture, pour que l'application accorde la surprise |
| `Contract\OpeningStore`, `Store\InMemoryOpeningStore` | Où se gardent les ouvertures |
| `Exception\AdventCalendarException` et ses deux exceptions | [Exceptions](exceptions.md) |
