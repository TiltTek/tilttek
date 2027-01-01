<!-- phil-dev source-sha256=56dd96651bda27e95f66910cf9fd3c93879aa30c8eaf762848a3e8cf43de6aa2 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/collections` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.0-alpha.

### Ajouté

- `Collections::composition()`, `SetComposition` et `Collections::grantComposition()` : ce qu'un ensemble contient à sa
  vente, gardé avec la commande et remis plus tard, quoi que l'ensemble contienne depuis. `grantSet()`, appelée de nouveau
  sous la même clé une fois l'ensemble agrandi, remettait aussi le nouvel objet.

### Modifié

- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.4.2-alpha - 2026-12-29

### Modifié

- Exige `tilttek/sets` 0.4, la version mineure qui sort avec lui, et aucune plus ancienne.

## 0.4.1-alpha - 2026-12-26

### Corrigé

- Un jour dont l'objet change après qu'un membre l'a réclamé n'arrête plus la projection de l'objet du jour : le membre
  garde l'exemplaire qu'il a, là où `Daily::claim()` levait `CollectionRefused` et où aucun membre après lui ne recevait
  rien. Une reconstruction ne s'arrête plus sur un objet du jour échangé dont le jour donne maintenant un autre objet.
- Une reconstruction du butin ne s'arrête plus sur un exemplaire échangé quand le catalogue ou les règles ont changé
  depuis : l'objet tombé reste celui qui a été donné.

### Sécurité

- La documentation dit de ne révéler qu'un sel qui sert au butin et à rien d'autre, jamais un sel qui contient un secret
  de l'application.

## 0.4.0-alpha - 2026-12-22

### Sécurité

- Un exemplaire ne porte plus la clé sous laquelle il a été donné, et son identifiant est tiré au hasard
  (`Copy::newId()`) au lieu de dériver de cette clé : le membre qui reçoit un exemplaire dans un échange, et son export,
  ne permettent plus de retrouver qui l'avait d'abord. La clé est gardée à part avec le membre à qui elle a donné
  l'exemplaire, exportée pour lui seul (`claims`) et effacée avec lui.

### Modifié

- `Copy::$key` et `Copy::idFor()` sont retirés. `Store\CopyStore` : `add($copy, $key)`, `takeBack($key, $member)`,
  `given($key)` et `claimsOf($member)` ; `eraseOwner()` efface aussi les clés des exemplaires que le membre a échangés.
- `Collections::grant()` accepte l'identifiant de l'exemplaire, tiré d'avance.

## 0.3.0-alpha - 2026-12-15

### Modifié

- `Store\CopyStore::consume()` et `Store\CompletionStore` qui garde l'ensemble brillant à part : un stockage écrit
  pour la 0.2 implémente `consume()` et garde une complétion par ensemble, membre et brillant ou non.
- `tilttek/sets` est désormais requis, pour les ensembles refaits à niveaux.

### Ajouté

- Ensembles refaits à niveaux (SX14, v1-134, cl-v1-119) : `SetLevel`, `ItemSet::$levels` et `$version`, cinq niveaux
  au plus ; `Level\SetLevels` les définit dans `tilttek/sets` sous `collections.<code>`, annonce chaque niveau par son
  `TierReached` avec ses récompenses, et refait un ensemble en cédant un exemplaire de chaque objet, sur décision du
  membre ; `Collections::consume()`.
- Exemplaires brillants (SX13, v1-134) : `Copy::$foil`, `grant(..., foil: true)` ; `Pack::$foilChance` en
  dix-millièmes, tirée des germes de l'ouverture dans un flux à part, pour que les objets tirés ne changent jamais,
  `Packs::foilChance()` et `Packs::foils()` ; l'ensemble brillant complété une fois à part, `SetCompletion::$foil`,
  `ItemSet::$foilRewards`, `SetCompleted::rewards()` ; `Holding::$foils` et `SetProgress::$foilCompletedOnce` dans
  l'album.
- Le butin de l'activité (HD19) : `Loot\LootRule`, une chance publiée par motif de verbe en dix-millièmes ;
  `Loot\ActivityLoot`, plafonné par membre et par jour, son tirage amorcé par le HMAC-SHA256 de la clé de l'activité
  sous un sel dont le site publie l'engagement, `verify()` ; `Loot\LootDrop`, `Loot\LootStore`,
  `Loot\InMemoryLootStore`, `Loot\LootProjection` ; `Source::Loot` ; `MemberData` exporte et efface les objets
  tombés, `Erasure::$drops`.
- `CatalogReader` lit `levels`, `foil_rewards` et `version` d'un ensemble et `foil_chance` d'un paquet.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `Pack\OpeningStore::complete()` : un stockage enregistre les exemplaires d'une ouverture ajoutée sans eux ; un
  stockage écrit pour 0.1 l'implémente.
- `Packs::open()` réserve la clé, en ajoutant l'ouverture sans exemplaires, avant de donner aucun exemplaire : une
  ouverture qui perd la course pour sa clé contre une autre au même moment ne renvoie l'ouverture gagnante qu'une fois
  complète — en donnant, sous les mêmes clés, les exemplaires que la gagnante n'avait pas encore donnés — ou est refusée
  quand la gagnante venait d'un autre germe du client. La même ouverture ouverte de nouveau donne les exemplaires d'une
  ouverture dont le don a été interrompu.

### Ajouté

- `PackOpening::withCopies()`.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `Names`, `Texts`, `Rarity`, `CollectibleDie` et `Reward` : les codes des raretés, des objets, des ensembles, des
  paquets de cartes et des types de récompense ; des textes par locale lus avec la langue et l'anglais comme replis ;
  des raretés qui pèsent de 1 à 10^6 ; les faces, la couleur et la matière d'un dé ; des récompenses déclarées, jamais
  exécutées.
- `Item`, `SetKind`, `ItemSet` et `Pack` : des objets avec un nom et une description traduits, une image, une rareté,
  jusqu'à 20 ensembles, liés ou échangeables, et le dé qu'ils sont ; des ensembles donnés objet par objet, à l'arrivée,
  contre des points ou payants, avec jusqu'à 20 récompenses ; des paquets de 1 à 50 objets tirés de certains ensembles
  avec leurs propres poids.
- `Catalog`, `CatalogReader`, `CatalogProvider`, `FixedCatalog`, `WritableCatalog` et `DefinitionKind` : le catalogue à
  partir de valeurs simples, les clés inconnues refusées, chaque référence vérifiée — la rareté et les ensembles d'un
  objet, les ensembles et les poids d'un paquet —, un ensemble autorisé à ne contenir encore aucun objet, fourni fixe ou
  modifié une définition à la fois.
- `Odds` : la chance publiée de chaque rareté et de chaque objet d'un tirage, et le tirage lui-même — une rareté selon
  son poids, puis un objet de cette rareté — à partir d'un générateur aléatoire injecté.
- `CollectionKey`, `Source`, `Copy` et `CopyMove` : des exemplaires identifiés par la clé sous laquelle ils ont été
  donnés, pour qu'une clé donne un seul exemplaire, avec leur source, leur moment, leur liaison et s'ils ont changé de
  mains ; les clés que dérive la bibliothèque portent `#`, que les clés de l'application ne peuvent pas porter.
- `CopyStore`, `CompletionStore`, `Pack\OpeningStore`, `Dice\ChoiceStore` et `Daily\DailyStore`, avec leurs
  implémentations en mémoire : des exemplaires écrits une seule fois par identifiant, réattribués depuis leur
  propriétaire seulement, repris à moins d'avoir été échangés, oubliés par source à partir d'un moment ; des ensembles
  complétés une seule fois par membre ; des paquets ouverts par clé ; des dés choisis par membre et par nombre de
  faces ; le calendrier par jour. Les implémentations en mémoire se vident avec `reset()`, pour un processus de longue
  durée.
- `Collections`, `Album`, `Holding`, `SetProgress`, `SetCompletion`, `SetCompleted` et `CollectionObserver` : des
  exemplaires donnés sous une clé — un objet, un ensemble entier, chaque ensemble de base à l'arrivée —, une clé qui a
  donné autre chose refusée, les mouvements d'un échange tout ou rien, des exemplaires repris, l'album avec les doubles
  et la progression de chaque ensemble, et un ensemble complété pour la première fois annoncé avec ses récompenses.
- `Pack\Packs`, `Pack\PendingOpening`, `Pack\PackOpening`, `Pack\SeedSource` et `Pack\SecureSeeds` : des paquets engagés
  avec un germe secret de 16 à 64 octets tiré de la source, son engagement montré, puis ouverts une seule fois par clé
  avec le germe du client de 1 à 256 octets que le membre donne ensuite, `Xoshiro256StarStar` amorcé par le HMAC-SHA256
  du germe du client et de la clé sous le germe, les deux germes et l'engagement gardés, et l'ouverture rejouée pour la
  vérifier.
- `Daily\DateRule`, `Daily\FixedDate`, `Daily\Days`, `Daily\PickOrigin`, `Daily\DailyPick` et `Daily\DailyCalendar` :
  l'objet d'un jour gardé, sinon mis en avant par la première règle qui en parle — dates fixes chaque année ou une seule
  fois, règles propres à l'application —, sinon tiré par rareté à partir du jour et d'un sel ; le calendrier généré à
  l'avance jusqu'à 3 660 jours, les jours choisis gardés, et libérés.
- `Daily\Daily` et `Daily\DailyProjection` : l'objet du jour réclamé une seule fois par membre et par jour dans le
  fuseau horaire du calendrier, par une projection de `tilttek/activity` sur les verbes que nomme le site, repris quand
  son activité est annulée, oublié avant une reconstruction à moins d'avoir été échangé.
- `Dice\DiceShelf` et `Dice\DieChoice` : les dés que possède un membre, celui qu'il choisit pour chaque nombre de faces,
  et les dés ordinaires de nouveau une fois qu'il a été échangé.
- `MemberData` et `Erasure` : l'exportation des exemplaires, des ensembles complétés, des paquets ouverts et des dés
  choisis d'un membre, et leur effacement.
- `CollectionsException`, implémentée par `InvalidCollection`, `NotFound` et `CollectionRefused`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
