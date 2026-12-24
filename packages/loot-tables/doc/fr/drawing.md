<!-- phil-dev source-sha256=f41939169bc4981979df013340144f13c6683a1e1fc200b8610ac772b672a6d7 -->
# Tirer

## Un tirage vérifiable

Un tirage est vérifiable quand le résultat n'a pas pu être choisi. La bibliothèque suit l'engagement de
`tilttek/dice` :

1. **Engager.** `PendingDraw::open($secure, $nonce)` tire un germe secret d'une source sûre. Son
   `commitmentTo($box)` est montré tout de suite : avant le paiement, sur la commande. C'est le SHA-256 de
   `commitment()`, l'engagement de `tilttek/dice` au germe et au *nonce*, et de l'empreinte de la boîte,
   `LootBox::fingerprint()`. L'empreinte couvre tout ce que la boîte donne — sa clé et son nom, et chaque table dans
   l'ordre avec sa clé, son nom et la clé, le nom, l'image et l'emplacement de chaque entrée —, si bien que le tirage
   est engagé envers cette version de la boîte, récompenses comprises. Le *nonce* numérote les tirages faits à partir
   d'un même germe, et l'engagement vaut pour ce tirage seulement : réservez chaque *nonce* d'un germe une seule fois.
   Le germe reste secret ; `PendingDraw::restore()` reconstruit le tirage à partir du germe stocké.
2. **Germe du client.** L'acheteur, après avoir vu l'engagement, donne un germe du client de 1 à 256 octets de texte
   UTF-8 : des mots qu'il tape, ou des octets que son propre appareil tire.
3. **Révéler.** `LootDrawer::reveal($box, $pending, $clientSeed)` lance les dés de la boîte à partir du germe et du
   germe du client, un dé par table, et retourne un `RevealedDraw` : son `LootResult` et le jet vérifiable de
   `tilttek/dice`. Les mêmes germe, germe du client et *nonce* donnent toujours les mêmes faces.
4. **Publier.** `RevealedDraw::proof()` est ce qui est publié une fois le tirage révélé : la boîte, son empreinte
   (`box_fingerprint`) et l'engagement envers elle (`box_commitment`), les faces, les récompenses — la table, la face,
   et la clé et le nom de l'entrée, pour chaque table —, l'engagement, le germe, le germe du client, le *nonce*,
   l'expression, l'arrondi et le jet.
5. **Vérifier.** `LootDrawer::verify($box, $proof)` est vrai quand la preuve nomme la boîte, son empreinte telle
   qu'elle est et l'engagement envers elle, que le germe et le *nonce* correspondent à l'engagement, que l'expression
   est celle de la boîte, que relancer les dés donne le jet publié, que les faces sont celles du jet et que les
   récompenses sont celles que les faces donnent dans la boîte. Une boîte changée après l'engagement — une entrée
   renommée, échangée ou déplacée — ne se vérifie pas. L'acheteur compare aussi `box_commitment` à l'engagement montré
   avant le paiement : une preuve est honnête pour la boîte qu'elle nomme, pas pour une boîte que l'acheteur n'a jamais
   vue. Une preuve illisible (un champ manquant ou d'un autre type, un germe qui n'est pas hexadécimal, un résultat qui
   n'a pas un dé par table de la boîte) donne faux, jamais une
   exception. De même pour une preuve dont la graine client serait refusée à la révélation (vide, de plus de 256 octets
   ou qui n'est pas du texte UTF-8) : elle est contrôlée avant de relancer les dés, si bien qu'une preuve reçue dans une
   requête publique ne coûte pas plus qu'une révélation.
6. **Montrer.** La page de preuve de `tilttek/dice-bundle` montre un tirage comme elle montre un jet de `tilttek/dice`
   et un jet caché de `tilttek/secret-rolls` : `Proof::ofLootDraw($draw->proof(), $drawer->verify($box, $draw->proof()))`,
   puis `dice_proof(proof)` dans un gabarit. Elle donne le verdict, les engagements montrés avant le paiement, les
   germes, les récompenses, et la façon dont l'acheteur refait tout le calcul.

Le tirage est fait une seule fois : qui fait le tirage garde le résultat et le redonne quand on le demande, plutôt que
de révéler une seconde fois.

```php
$pending = PendingDraw::open(new Randomizer(new Secure()));
$store->keep($pending->seed->hex(), $pending->commitmentTo($box));  // the commitment is shown

// the buyer gives their client seed, then pays
$revealed = new LootDrawer()->reveal($box, PendingDraw::restore($seed), $clientSeed);
$store->keepResult($revealed->proof());
```

### Ce que protège le germe du client

L'engagement empêche qui fait le tirage de changer le germe après coup ; il ne l'empêche pas d'ouvrir plusieurs
tirages, de révéler chacun en privé et de ne montrer que l'engagement d'un germe dont le résultat lui convient. Seul un
germe du client qu'il ne connaissait pas au moment de s'engager l'en empêche. Un germe du client que la boutique
connaît ou choisit (un numéro de commande, une ligne, une unité) n'apporte aucune équité : recueillez-le auprès de
l'acheteur une fois l'engagement affiché à son écran.

## Résultats

Un `LootResult` est un `Pick` par table (la table, la face que son dé a montrée et l'entrée de cette face) et la
`DrawSource` de ses faces :

| Source | Faces |
|---|---|
| `Verifiable` | lancées par `LootDrawer` à partir d'un germe engagé |
| `Physical` | des dés physiques, lancés devant un caissier et saisis tels qu'ils sont tombés |

`LootResult::ofFaces($box, $faces, $source)` construit un résultat à partir des faces, une par table ; `InvalidLoot`
refuse un mauvais nombre de faces ou une face qu'un dé n'a pas. `faces()` et `entries()` les énumèrent dans l'ordre des
tables.

## Un texte tiré d'une liste

Un texte tiré après le paiement est une boîte d'une seule table de textes :

```php
$box = LootBox::single(LootTable::ofTexts('epitaphs', 'Epitaphs', $texts));
$text = new LootDrawer()->reveal($box, $pending, $clientSeed)->result->entries()[0]->name;
```
