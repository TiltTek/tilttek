<!-- phil-dev source-sha256=89801d705e97a1a621b09dd0f3f03c97017dbd9b15690d547d9b3f543feb3797 -->
# Cartes et paquets

## Une carte

`Flashcard` est une carte à apprendre :

| Propriété | Ce qu'elle contient |
|---|---|
| `id` | De 1 à 255 octets, une lettre en premier, de lettres ASCII, de chiffres, de `.`, `_`, `:`, `@`, `+`, `~`, `/` et `-`. |
| `kind` | `CardKind::Rule`, `CardKind::TableRow` ou `CardKind::Custom` : son origine. |
| `front`, `back` | Ce qu'elle demande et ce qu'elle répond, des `Translations` de `tilttek/rpg-systems`, jamais vides. |
| `provenance` | La source de la matière, sa licence et la mention que la licence demande. |
| `category` | Une clé pour grouper les cartes, `condition`, `equipment`, ou null. |
| `system` | La clé du système de jeu, `srd-5.2`, ou null. |
| `page` | L'endroit où la matière est imprimée, `p. 145`, de 1 à 100 caractères sur une ligne, ou null. |

`front($locale)` et `back($locale)` donnent le texte que voit un lecteur : la locale elle-même, puis sa langue, puis
l'anglais, puis le premier texte contenu, comme `Translations::in()` le trouve. Chaque texte d'une face est en UTF-8
sans caractères de contrôle, 4 000 caractères au plus, comme `tilttek/rpg-systems` le vérifie.

L'identifiant est celui de l'horaire de la carte dans `phil/spaced-repetition`. Il nomme l'origine de la carte, de sorte
qu'une carte tirée de nouveau de la même matière garde son horaire :

| Nature | Identifiant |
|---|---|
| Une règle | `rule/` et l'identifiant de la règle : `rule/srd-5.2@5.2.1:condition.prone` |
| Une ligne de table | `table/`, le système ou `-`, la table, la clé de la ligne ou sa plage `min..max`, la colonne : `table/srd-5.2/armor/plate/ac`, `table/-/reaction/2..5/result` |
| Une carte de l'application | `custom/` et sa clé : `custom/house.crit` |
| Une carte inverse | l'identifiant de la carte directe et `~reverse` |

`Flashcard::custom()` construit une carte de l'application à partir d'une clé de 1 à 96 lettres minuscules, chiffres,
`_`, `-` ou points isolés entre eux.

## Dans les deux sens

`reversed()` donne la même carte demandée dans l'autre sens, recto et verso échangés, son identifiant se terminant par
`~reverse` ; l'inverse d'une carte inverse est la carte directe. `Direction` dit à une source de cartes lesquelles
donner : `Forward` — le nom, puis son sens —, `Reverse` — le sens, puis le nom à trouver —, ou `Both`, la carte inverse
juste après sa carte directe. Chaque carte a son propre horaire : savoir ce que veut dire `Prone` ne prouve pas qu'on
trouve le mot.

## Des cartes tirées des règles

`CardsFromRules::cards()` donne une carte pour chaque règle de `tilttek/rules-lookup` : son titre au recto, son texte
au verso, sa catégorie, son système et sa source gardés. Une règle sans texte n'enseigne rien et ne donne aucune carte.

`CardsFromRules::fromSystem()` lit un système de `tilttek/rpg-systems` par `RulesFromSystem` : chaque terme — une
condition, une compétence, un type de dégâts — donne une carte de sa catégorie, chaque attribut une carte de la
catégorie `attribute` avec sa description au verso, chaque jet nommé une carte de la catégorie `dice` avec sa notation
dans la langue du lecteur au verso. Ses termes viennent d'abord, puis ses attributs, puis ses jets ; une catégorie,
quand on en nomme une, ne garde que ceux de cette catégorie.

Les deux refusent avec `InvalidFlashcard` des règles qui donneraient plus de `Deck::MAX_CARDS` cartes.

## Des cartes tirées des tables

`CardsFromTables::cards()` donne une carte par ligne d'une table de référence de `tilttek/reference-tables` :

- le verso est la cellule de la colonne `answer` : une cellule de texte par locale, un nombre ou une notation de dés
  tels qu'écrits ;
- le recto est le nom de la table et la ligne, joints par ` — ` : `Armor — Plate`. La ligne est nommée par la cellule de
  la colonne `label` quand on en donne une, sinon par sa clé ou sa plage : `Armor — plate`, `Reaction — 2–5`. Chaque
  locale du nom de la table ou de l'étiquette a son recto ;
- la source, le système, la catégorie et la page de la table sont ceux de la carte.

Une ligne sans cellule dans la colonne de réponse, ou sans cellule dans la colonne d'étiquette, ne donne aucune carte.
Une colonne inconnue, ou une colonne d'étiquette qui est la colonne de réponse, est refusée avec `InvalidFlashcard`,
tout comme un recto de plus de 4 000 caractères.

## Un paquet

`Deck` contient les cartes apprises ensemble sous une clé de 1 à 96 lettres minuscules, chiffres, `_`, `-` ou points
isolés entre eux, et un nom par locale. Il contient jusqu'à `Deck::MAX_CARDS` (10 000) cartes, chaque identifiant une
seule fois, dans l'ordre donné : les cartes neuves viennent à un apprenant dans cet ordre.

| Méthode | Ce qu'elle donne |
|---|---|
| `has()`, `get()` | Si le paquet contient une carte, et la carte ; `get()` lève `UnknownFlashcard` pour une carte qu'il ne contient pas. |
| `cards()` | Les cartes, ou celles d'une catégorie, dans l'ordre du paquet. |
| `categories()` | Les catégories de ses cartes, chacune une seule fois, triées. |
| `provenances()` | Les sources de ses cartes, chacune une seule fois, dans l'ordre où elles apparaissent d'abord : ce que mentionne une page d'étude. |
| `with()`, `without()` | Le paquet avec d'autres cartes après les siennes, ou sans certaines ; un paquet ne change jamais. |
| `fingerprints()` | L'empreinte de chaque carte, par identifiant. |

## Une matière modifiée

`Flashcard::fingerprint()` est une empreinte du recto et du verso de la carte dans chaque locale, quel que soit l'ordre
des locales. Quand le texte d'un système est corrigé, la carte garde son identifiant et son horaire, mais son empreinte
change.

Une application garde `Deck::fingerprints()` avec les horaires de chaque apprenant, ou une fois pour le paquet. Plus
tard, `DeckChanges::between($kept, $deck)` nomme :

- `added` : les cartes que le paquet contient maintenant et qui n'avaient aucune empreinte, dans l'ordre du paquet ;
- `changed` : les cartes dont l'empreinte diffère, dans l'ordre du paquet ;
- `removed` : les identifiants gardés que le paquet ne contient plus, dans l'ordre où ils ont été gardés.

Que faire de ces cartes relève de l'application : une carte modifiée peut garder son horaire, pour une coquille, ou
recommencer, par `Study::forget()` ; les horaires des cartes retirées peuvent être gardés pour un paquet qui les
ramène, puisqu'une session les laisse de côté.
