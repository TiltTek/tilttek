<!-- phil-dev source-sha256=2ce2ffe7b1c7bc4314be8aac54edbf585e56081904a50d7245d6ecdf1b13c022 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/looking-for-group` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Unreleased

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `PostKind`, `Seats` et `TableDetails` : une table qui cherche des joueurs ou des joueurs qui cherchent une table, de
  1 à 20 places, un groupe ne rencontrant que les tables où il tient ; systèmes de `tilttek/rpg-systems`, langues
  BCP 47, outils de sécurité de `tilttek/table-safety`, chacun gardé une fois ; `TableDetails::criteria()` sous les
  critères `lfg.*` de `phil/listings`, une langue régionale aussi sous sa langue de base.
- `SafetyToolPolicy` et `Exception\SafetyToolRequired` : une table nomme un outil de sécurité comme le site le choisit,
  facultatif, recommandé (par défaut) ou exigé.
- `TableTemplate`, avec `TableTemplate::introductory()` : une table annoncée de nouveau à partir d'un gabarit, sous le
  critère `lfg.template`.
- `GameFormat` et `ApplicationMessage` : parties uniques et campagnes sous le critère `lfg.format`, et le message d'une
  candidature, de 1 à 1 000 caractères.
- `Discord\ForumAnnouncement` et `Discord\ForumTags` : une annonce comme corps d'une requête Discord d'exécution de
  webhook pour un salon de forum, au plus cinq étiquettes, son seul secteur, échappé pour ne
  jamais devenir un lien, aucune mention.
- `WeeklySlot` et `Availability` : les plages d'une semaine dans un fuseau, comparées en UTC sur les décalages de la
  semaine demandée, repliées sur la semaine, une minute couverte deux fois comptée une fois.
- `Contract\TableDetailsStore`, avec `getMany()` pour lire d'un coup les détails de plusieurs annonces,
  `Contract\ApplicationMessages`, et leurs magasins en mémoire, `Memory\InMemoryTableDetails` et
  `Memory\InMemoryApplicationMessages`, chacun avec `reset()`. Les deux contrats
  suppriment ce qu'ils gardent, par `delete()`, quand une annonce part ou qu'un membre demande l'effacement.
- `Exception\LookingForGroupExceptionInterface`, `Exception\InvalidPost` et `Exception\UnknownSystem`.
- Une cible de fuzz sur ce qui part vers Discord.
- Le squelette du paquet : `composer.json`, qui requiert `ext-mbstring` et aucun bundle, `phil-dev.php` et
  `composer-dependency-analyser.php`. Annoncer et chercher par `phil/matchmaking-bundle` sont dans
  `tilttek/looking-for-group-bundle`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
