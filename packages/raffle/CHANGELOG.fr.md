<!-- phil-dev source-sha256=052e7d507d234aa301cebe6e345d9bb537fe46e71bf5de6c42bf48d1bc9f8e90 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/raffle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.6-alpha.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- `RaffleProof::fromJson()`, et avec elle `RaffleVerifier::problemsOfJson()`, décodait un texte de 16 Mio au plus quel
  que soit son contenu : des millions de valeurs sous une clé qu'une preuve ne connaît pas prenaient des centaines de
  mégaoctets. Les valeurs sont maintenant comptées d'abord, 102 064 au plus.

## 0.1.5-alpha - 2026-12-22

### Corrigé

- La marge avant le tour de balise d'un tirage dure le temps prévu autour d'un changement d'heure, quand l'horloge est
  dans un fuseau qui en a un : l'écart était d'une heure.

## 0.1.4-alpha - 2026-12-18

### Modifié

- Accepte `phil/url` 0.3, la version mineure qu'ouvre sa branche principale, ainsi que 0.2.

## 0.1.3-alpha - 2026-12-16

### Modifié

- Exige `phil/url` 0.2, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

## 0.1.2-alpha - 2026-12-08

### Modifié

- `Raffles` et `Drand\DrandBeacon` lisent l'horloge globale de Symfony, `Clock::get()`, quand on ne leur donne pas
  d'horloge, et non plus celle du système : un test qui la fige par `ClockSensitiveTrait::mockTime()` fige aussi les
  tirages. `symfony/clock` est requis.

### Retiré

- `SystemClock`, interne : le `Clock` de Symfony la remplace.

### Sécurité

- Les clés publiques des chaînes publiques de drand sont épinglées : `DrandChains::quicknet()` et `mainnet()` les
  portent (`QUICKNET_PUBLIC_KEY`, `MAINNET_PUBLIC_KEY`), et `DrandChains::pinned()` liste les deux. Avant, la clé venait
  des seuls relais : des relais qui mentaient tous de la même façon pouvaient donner une clé à eux et signer avec elle
  des rondes falsifiées.
- `DrandBeacon::chain()` ne garde une clé que si elle a pour empreinte, avec la période, la genèse, l'empreinte du
  groupe et l'identifiant de la balise, celle de la chaîne, telle que drand la calcule (`DrandChains::hash()`), et si
  c'est la clé épinglée, s'il y en a une ; un relais qui donne une autre clé est `Invalid` et la lecture est refusée.
  Pour une chaîne dont la clé est épinglée, `fetch()` vérifie une signature avec cette clé sans lire les informations
  de la chaîne.
- `RaffleVerifier` ne fait confiance qu'aux chaînes qu'on lui donne, chacune avec sa clé épinglée,
  `DrandChains::pinned()` par défaut (nouvel argument `$chains`) : une preuve qui nomme une autre chaîne, ou une chaîne
  de confiance avec une autre clé, une autre genèse, une autre période ou un autre schéma, ne tient plus. Le
  vérificateur d'un tirage fait sur une autre chaîne reçoit cette chaîne.
- Exige `phil/url` 0.1.6-alpha, dont `InvalidUrl` montre une adresse refusée par sa seule origine ; les versions
  antérieures ne sont plus acceptées.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `symfony/http-client-contracts` 3.8.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `Raffles` : des tirages au sort ouverts avec un enjeu, des participations de références opaques, une chance par
  participant et jusqu'à 100 000 participants, les participations scellées et hachées avec l'annonce publiée, le tirage
  de 1 à 1 000 gagnants et de 0 à 1 000 suppléants, la preuve, et `Event\RaffleDrawn` distribué avec l'identifiant du
  tirage au sort seulement.
- `Stake`, `SeedSource` et `RaffleStatus` : un tirage au sort avec un prix toujours amorcé par une ronde d'une balise
  publique, un tirage au sort sans enjeu par le germe de l'organisateur engagé à l'ouverture et révélé au tirage, ou par
  la balise sur demande.
- `Raffle` : le tirage au sort tel que le stockage le garde, à une version, écrit et relu en valeurs simples champ par
  champ.
- `Announcement` : le nombre et l'empreinte des participants, l'engagement ou la ronde de balise à venir et l'heure de
  sa publication.
- `RaffleProof` et `RaffleVerifier` : la preuve en JSON, relue dans la limite de 16 Mio, la place de chaque nom tiré —
  le podium, puis les suppléants —, et sa vérification — la source qu'exige l'enjeu, les participants énumérés une seule
  fois dans l'ordre des octets et hachés, la ronde publiée après la clôture ou le germe qui correspond à son engagement,
  le germe du tirage, et les noms tirés de nouveau par le mélange partiel de Fisher-Yates documenté avec échantillonnage
  par rejet —, avec un vérificateur de signature facultatif.
- `Beacon\Beacon`, `Beacon\BeaconChain`, `Beacon\BeaconVerification`, `Contract\RandomnessBeacon` et
  `Contract\BeaconSignatureVerifier` : des rondes de balise dont le hasard est le SHA-256 de leur signature, des chaînes
  et les heures de leurs rondes, et les ports d'une balise et d'un vérificateur de signature.
- `Drand\DrandBeacon`, `Drand\DrandChains` et `Drand\DrandScheme` : drand lu par Symfony HttpClient à partir de 1 à 8
  relais HTTPS vérifiés par `phil/url`, chaque relais borné en temps et en taille par le transport et la lecture entière
  sur une horloge PSR-20, la clé publique de la chaîne lue et comparée, une ronde gardée quand un quorum de relais
  s'entend sur elle, refusée quand un relais en contredit un autre ; quicknet et le premier réseau ; les quatre schémas
  de signature et le message que signe une ronde ; la signature BLS laissée à un vérificateur facultatif, une limite que
  la documentation énonce.
- `Beacon\RelayReport`, `Beacon\RelayOutcome` et `Event\BeaconRelaysRead` : ce que chaque relais a donné à chaque
  lecture — d'accord, en désaccord, invalide, un statut, trop grand, délai dépassé, injoignable ou incomplet —,
  distribué après chaque lecture et porté par le `BeaconUnavailable` ou le `BeaconRefused` qui la refuse.
- `Contract\RaffleStore` et `Store\InMemoryRaffleStore` : des tirages au sort et des participants gardés par version,
  une participation qui fait la course avec la clôture refusée comme un conflit, des participants changés après la
  clôture détectés avant un tirage ou une preuve.
- `Exception\RaffleException`, avec `InvalidRaffle`, `RaffleRefused`, `RaffleConflict`, `BeaconUnavailable` et
  `BeaconRefused`.
- Des cibles de fuzzing pour une preuve publiée et pour les réponses d'un relais drand, et des bancs d'essai d'une
  participation, d'un tirage parmi 100 000 participants et de la vérification d'une preuve de 10 000 participants.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
