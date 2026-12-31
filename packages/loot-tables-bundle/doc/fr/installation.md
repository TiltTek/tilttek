<!-- phil-dev source-sha256=0cefbc6420ca5bcc50dfdc9ed2c10054ef77ab8b6c47e109672cdf259464685b -->
# Installation

## Prérequis

PHP 8.5 ou plus récent avec l'extension sodium, Symfony 8.2.2 avec son composant Workflow, Doctrine ORM 3.8 et
DoctrineBundle, `phil/commerce-bundle`, dont le bundle utilise le workflow de commande et les tireurs d'options, et
`tilttek/loot-tables`. Les écrans et la fiche de production sont facultatifs : le
bundle enregistre chacun quand ses paquets sont installés.

| Paquet | Pour |
|---|---|
| `symfony/form`, `symfony/options-resolver` | `PhysicalDiceType`, le formulaire des dés physiques |
| `symfony/ux-twig-component`, `symfony/twig-bundle` | `TilttekLootTables:Commitments`, les tirages de l'acheteur, et `TilttekLootTables:PhysicalDice`, le formulaire sur la page de la caisse |
| `phil/ux-kit-bundle` | Les recettes `Card` et `Badge` avec lesquelles les tirages de l'acheteur sont dessinés, par le Toolkit de Symfony UX |
| `symfony/console` | `tilttek:loot-tables:replay`, la commande qui relance un tirage |
| `symfony/translation` | Les mots du formulaire et des composants, en anglais et en français |
| `phil/paged-media` | `LootSheetPdf`, la fiche de production |

## Installer

```sh
composer require tilttek/loot-tables-bundle
```

La recette de `recipe/0.1` enregistre le bundle et copie sa configuration ; tant qu'elle n'est pas publiée dans un dépôt
de recettes, activez le bundle à la main après le noyau du commerce :

```php
// config/bundles.php
return [
    // …
    Phil\CommerceBundle\PhilCommerceBundle::class => ['all' => true],
    Tilttek\LootTablesBundle\TilttekLootTablesBundle::class => ['all' => true],
];
```

et écrivez sa configuration, `config/packages/tilttek_loot_tables.yaml`, comme l'explique
[la configuration](configuration.md).

Pour les composants, enregistrez `TwigComponentBundle`, et installez les recettes du kit UX avec lesquelles les tirages
de l'acheteur sont dessinés :

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card badge; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

## La table des tirages

Le bundle associe son entité pour Doctrine quand DoctrineBundle est installé. Créez la table `tilttek_loot_draw` avec
une migration :

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

| Colonne | Contient |
|---|---|
| `id` | 32 chiffres hexadécimaux dérivés de la commande, de la ligne, de l'option et de l'unité |
| `order_number`, `line`, `option_code`, `unit` | à quelle unité de quelle option correspond le tirage ; `order_number` est indexée |
| `drawer` | le tireur que nomme l'option |
| `seed`, `commitment` | le germe secret, publié dans la preuve une fois révélé, et son SHA-256 ; `null` pour des dés physiques |
| `texts` | les entrées parmi lesquelles un texte est tiré, telles qu'elles étaient à l'engagement |
| `box_commitment` | l'engagement envers le germe et envers la boîte telle qu'elle était au moment de la commande, `PendingDraw::commitmentTo()`, montré avant le paiement ; `null` pour des dés physiques et pour les tirages engagés avant la 0.2.0-alpha |
| `offered_seed`, `offered_commitment`, `offered_box_commitment`, `offered_at` | le nouveau germe, gardé secret comme le premier, son engagement et son engagement envers la boîte telle qu'elle est, offerts quand la boîte a changé avant le tirage |
| `answer`, `answered_at` | la réponse de l'acheteur au nouvel engagement, `accepted` ou `refused`, et quand |
| `result` | la source et les faces, une fois révélées ou saisies |
| `proof` | la preuve publiée d'un tirage vérifiable |
| `drawn` | ce que garde la ligne de commande |
| `created_at`, `revealed_at` | quand il a été engagé ou saisi, et révélé |

Les dates sont gardées en UTC, quel que soit le fuseau de PHP.

Sur MySQL et MariaDB, `order_number`, `line`, `option_code` et `drawer` sont en `utf8mb4_bin`, que le
`BinaryKeysListener` du bundle règle quand l'ORM charge l'association : `A-1` et `a-1` sont deux commandes. PostgreSQL
et SQLite les distinguent par défaut.

Le germe d'un tirage pas encore révélé est un secret : quiconque le lit connaît le tirage avant le paiement. Gardez la
table hors de portée de ce que voient les acheteurs, comme toute table du magasin.

## Passer à la 0.4.0-alpha

Sur MySQL et MariaDB, `order_number`, `line`, `option_code` et `drawer` prennent la collation `utf8mb4_bin`, comme les
numéros de commande de `phil/commerce-bundle` 0.8. `doctrine:migrations:diff` écrit une seule migration pour les deux
paquets ; exécutez-la avec `doctrine:migrations:migrate`. Chaque ligne est gardée. Le serveur réécrit la table et
retient les écritures pendant ce temps : choisissez un moment calme pour une grande table.

L'ancienne collation prenait `a-1` pour `A-1` : un tirage écrit sous une autre casse que sa commande était trouvé avec
elle, et ne l'est plus après la migration. Le bundle écrit le numéro exact de la commande ; seuls des tirages faits par
l'application elle-même peuvent différer. Listez-les **avant** la migration, pendant que les deux numéros sont encore
égaux. Rien de listé, rien à faire :

```sql
SELECT o.number, d.order_number, d.id FROM phil_commerce_order o
    JOIN tilttek_loot_draw d ON d.order_number = o.number AND CAST(d.order_number AS BINARY) <> CAST(o.number AS BINARY);
```

L'`id` d'un tirage est dérivé du numéro exact de la commande, et le bundle lit un tirage par lui pour le révéler : un
tirage listé n'a jamais servi à la commande avec laquelle il était montré. Il n'y a rien à y corriger ; effacez-le si
aucune commande n'a le numéro qu'il porte.

Sur toutes les plateformes, la même migration ajoute la colonne `version` à `tilttek_loot_draw`, avec `1` pour les
lignes déjà là : elle fait refuser la seconde de deux réponses données en même temps. Exécutez-la avant que le nouveau
code, qui lit la colonne, ne serve des requêtes.

## Mettre à jour depuis la 0.3.1-alpha

`created_at`, `revealed_at`, `offered_at` et `answered_at` sont en UTC, et `LootDraw` les donne en UTC. Jusqu'à la
0.3.1-alpha, elles gardaient l'heure locale du fuseau de l'horloge de l'application, que Doctrine relisait dans le
fuseau de PHP. Les colonnes ne changent pas : `doctrine:migrations:diff` ne trouve rien.

Une application dont l'horloge donne l'UTC n'a rien à faire. Une autre convertit une fois les tirages déjà dans la
table, dans une migration lancée pendant qu'aucune commande n'est passée ni payée. Depuis America/Toronto, sur
PostgreSQL :

```sql
UPDATE tilttek_loot_draw SET
    created_at = (created_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    revealed_at = (revealed_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    offered_at = (offered_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    answered_at = (answered_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

Sur MySQL, une fois ses tables de fuseaux chargées, sans lesquelles `CONVERT_TZ()` donne `NULL` :

```sql
UPDATE tilttek_loot_draw SET
    created_at = CONVERT_TZ(created_at, 'America/Toronto', 'UTC'),
    revealed_at = CONVERT_TZ(revealed_at, 'America/Toronto', 'UTC'),
    offered_at = CONVERT_TZ(offered_at, 'America/Toronto', 'UTC'),
    answered_at = CONVERT_TZ(answered_at, 'America/Toronto', 'UTC');
```

## Passer à la 0.3.0-alpha

Six colonnes sont nouvelles, qui acceptent toutes `null`. `doctrine:migrations:diff` écrit leur migration ; sur
PostgreSQL, c'est :

```sql
ALTER TABLE tilttek_loot_draw ADD offered_seed VARCHAR(64) DEFAULT NULL, ADD offered_commitment VARCHAR(64) DEFAULT NULL,
    ADD offered_box_commitment VARCHAR(64) DEFAULT NULL, ADD offered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
    ADD answer VARCHAR(16) DEFAULT NULL, ADD answered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
```

Sur MySQL, `DATETIME` prend la place de `TIMESTAMP(0) WITHOUT TIME ZONE`. Les tirages déjà dans la table gardent
`null` : aucun ne s'est vu offrir de nouvel engagement.

## Passer à la 0.2.0-alpha

La colonne `box_commitment` est nouvelle. `doctrine:migrations:diff` écrit sa migration ; sur MySQL et PostgreSQL,
c'est :

```sql
ALTER TABLE tilttek_loot_draw ADD box_commitment VARCHAR(64) DEFAULT NULL;
```

Les tirages déjà dans la table gardent `null` : on leur a montré l'engagement de leur germe seul, et ils sont toujours
révélés et vérifiés par rapport à lui. Ne remplissez pas la colonne à partir des boîtes telles qu'elles sont
maintenant : une boîte changée depuis la commande serait alors celle que lie l'engagement, et non celle qu'on a montrée
à l'acheteur.
