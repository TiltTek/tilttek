<!-- phil-dev source-sha256=ccb4e628c688ecfa2899d621428c6ebc2dda7f8221b168f1d34914da1584f9c1 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Garder les détails des annonces | Implémentez `Contract\TableDetailsStore`, indexé par l'identifiant de l'annonce ; `getMany()` lit d'un coup les détails des annonces qu'une recherche a trouvées et écarte ceux qu'il n'a pas. Supprimez les détails avec leur annonce. `tilttek/looking-for-group-bundle` en fournit un dans Doctrine DBAL. |
| Garder les messages des candidatures | Implémentez `Contract\ApplicationMessages`, indexé par l'identifiant de la réponse. Montrez un message à la personne candidate et à l'auteur de l'annonce seulement. |
| Demander un outil de sécurité aux tables | Choisissez une `SafetyToolPolicy` : `Recommended` par défaut ; `suggests()` renseigne le formulaire, `expect()` refuse une table sans outil. |
| Annoncer sur Discord | Construisez une `Discord\ForumAnnouncement` et envoyez son `payload()` en JSON au webhook du forum avec le client HTTP de l'application. |
| Chercher dans des annonces propres à l'application | Donnez `TableDetails::criteria()` à ses annonces de `phil/listings`, et comparez les semaines avec `Availability::overlapWith()`. |

Les noms de critères `lfg.kind`, `lfg.system`, `lfg.language`, `lfg.seats`, `lfg.beginners`, `lfg.safety`,
`lfg.format` et `lfg.template` font partie du comportement : les annonces enregistrées avec eux sont trouvées par eux,
et un changement serait annoncé dans le CHANGELOG.
