<!-- phil-dev source-sha256=f9c43003f7404ff4276f23529a2b962b8a3fc6c39b4ddb3b3d7c9ddc7e9383d3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/loot-tables` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.1-alpha.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.
- `LootDrawer::verify()` copiait l'engagement et le résultat d'une preuve avant de les mesurer : une preuve d'un million
  de résultats prenait des dizaines de mégaoctets. La longueur de l'engagement, et un dé dans le résultat pour chaque
  table de la boîte, sont vérifiés d'abord.

## 0.5.0-alpha - 2026-12-18

### Ajouté

- La preuve d'un tirage s'affiche sur la page de preuve commune avec `tilttek/dice` et `tilttek/secret-rolls`, fournie
  par `tilttek/dice-bundle` : `Proof::ofLootDraw()` lit `RevealedDraw::proof()` tel quel ; voir
  [Tirer](doc/fr/drawing.md).
- `Provenance` : la source et la licence d'une table — un identifiant SPDX ou la licence en toutes lettres, l'œuvre et
  ses auteurs, une URL `http` ou `https` et une version —, donnée à `LootTable` et à `LootTable::ofTexts()` et lue par
  `CatalogReader` sous `provenance`. Elle n'entre pas dans l'empreinte d'une boîte.
- `LootBox::licences()`, les licences de ses tables chacune une fois, et `LootBox::unattributed()`, ses tables sans
  provenance.
- `Odds\TableOdds` et `Odds\ObjectOdds` : les objets d'une table — ses entrées du même nom — avec les faces qui donnent
  chacun ; `repeatChance()`, la chance que le même objet revienne sur 1 à 1000 jets, le problème des anniversaires.
- `Odds\BoxOdds` et `Odds\TableRepeat` : ce qu'un achat de 1 à 100 boîtes lance de chaque table et sa chance de
  répétition, montrés avant l'achat ; `anyRepeat()` pour l'achat entier.
- `Tier\BonusRolls` et `Tier\TierClimb` : des jets bonus qui relèvent le palier d'une table lue comme une échelle, le
  premier palier et les bonus gardés à part, les réussites au-delà du dernier palier comptées comme perdues ; `odds()`,
  la chance de chaque palier atteint, avant tout jet.

### Sécurité

- L'URL de la source d'une table n'est qu'une adresse `http` ou `https`, pour qu'une URL `javascript:` ou `data:` d'un
  catalogue n'atteigne jamais le lien d'une page qui montre la provenance.

## 0.4.0-alpha - 2026-12-08

### Ajouté

- `LootBox::fingerprint()` : le SHA-256 de tout ce que la boîte donne — sa clé et son nom, et chaque table dans
  l'ordre avec sa clé, son nom et la clé, le nom, l'image et l'emplacement de chaque entrée.
- `PendingDraw::commitmentTo($box)` : l'engagement à montrer à l'acheteur avant le paiement, qui lie l'engagement de
  `tilttek/dice` à l'empreinte de la boîte ; `PendingDraw::boxCommitment()` le calcule à partir des deux.
- `RevealedDraw::rewards()` : ce que chaque table d'un résultat a donné — la table, la face, et la clé et le nom de
  l'entrée.

### Sécurité

- La preuve lie les récompenses et la version de la boîte : `RevealedDraw::proof()` ajoute `box_fingerprint`,
  `box_commitment` et `rewards`, et `LootDrawer::verify()` n'est vrai que s'ils sont ceux de la boîte donnée — son
  empreinte telle qu'elle est, l'engagement envers elle, et les entrées que les faces y donnent. Avant, la preuve ne
  nommait la boîte que par sa clé et les faces, si bien qu'une boîte changée après l'engagement — une entrée renommée
  ou échangée, avec les mêmes dés — se vérifiait encore, et une preuve ne disait pas ce qu'elle avait donné. Une preuve
  publiée par la 0.3 ne se vérifie plus.

## 0.3.0-alpha - 2026-11-17

### Modifié

- `PendingDraw::commitment()` est l'engagement de `tilttek/dice` envers le germe et le nonce du tirage, pour qu'il ne
  vaille que pour ce tirage, et `LootDrawer::verify()` vérifie contre lui le nonce d'une preuve. Avec `tilttek/dice`
  0.3, une preuve publiée avec un engagement envers le germe seul ne se vérifie plus ; réservez une seule fois chaque
  nonce d'un germe.
- Il requiert `tilttek/dice` 0.3.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `tilttek/dice` 0.2 accepté, tout comme 0.1.
- `LootDrawer::verify()` vérifie le germe du client d'une preuve comme le fait `reveal()` — de 1 à 256 octets de texte
  UTF-8 — avant de relancer les dés : une preuve avec un germe du client vide, qu'aucune révélation ne donne, ou avec un
  germe trop long ou qui n'est pas du texte UTF-8, est fausse, et un germe long envoyé dans une requête publique ne
  coûte plus un lancer de sa longueur.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `LootEntry` : une entrée avec sa clé, son nom d'au plus 1000 caractères, le chemin ou l'URL de son image et son
  emplacement.
- `LootTable` : de 2 à 1000 entrées lancées avec un dé d'autant de faces, l'entrée de la face 1 en premier ; `ofTexts()`
  pour une liste de textes.
- `LootBox` : les 1 à 10 tables qu'un produit lance, dans l'ordre, chacune avec son propre dé ; `single()`, `dice()` et
  le lot `tilttek/dice` de la boîte.
- `LootCatalog` : les tables et les boîtes d'une application par clé, chaque boîte lançant des tables du catalogue et
  écrivant ses tirages en 1000 caractères au plus ; `CatalogReader` le lit depuis du YAML ou du JSON décodé, en nommant
  le chemin d'une valeur qu'il refuse.
- `PendingDraw` : un germe secret tiré d'une source sûre, son engagement publié d'abord, et un nonce ; restauré depuis
  son germe enregistré.
- `LootDrawer` : la révélation d'une boîte à partir d'un tirage en attente et du germe du client de l'acheteur, de 1 à
  256 octets de texte UTF-8, donné après l'engagement, par les lancers vérifiables de `tilttek/dice`, et la vérification
  d'une preuve publiée ; `RevealedDraw` et sa preuve.
- `LootResult`, `Pick` et `DrawSource` : une face et une entrée par table, vérifiables ou entrées depuis des dés
  physiques.
- `ShopCode` : un caractère par dé, les chiffres puis l'hexadécimal prolongé jusqu'à `K` pour un d20, écrit et relu dans
  l'une ou l'autre casse.
- `DrawText` : les faces jointes par `-` et les noms des entrées, écrits et relus à partir des faces seules.
- `LootException`, `InvalidLoot`, `UnknownLoot` et `InvalidCode`.
- Des cibles de fuzzing pour les codes de boutique et les textes de tirage, et des bancs d'essai de la révélation, de la
  vérification et des codes.
- La documentation : installation, tables et boîtes, tirage, codes, exceptions, points d'extension, tests et référence.
- Les fichiers de la communauté : guide de contribution, code de conduite, politique de sécurité et licence MIT.
