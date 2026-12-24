<!-- phil-dev source-sha256=bcb0700e30244095221a7d5896eb4f1c2e0ec79475a9e685ce8f4d404c1d7e2f -->
# Mise à niveau

## De 0.3 à 0.4

Un lancer reprend au plus 1 000 dés et éléments — les dés derrière `@`, `@1`, `b[…]` et `m[…]`, les totaux d'un groupe
`{…}`, les éléments d'une liste lue par `$1` — : au-delà, il est refusé par `LimitExceeded`, et un lancer du journal qui
dépasse cette borne ne se rejoue plus. Relevez la limite pour rejouer un tel lancer :

```yaml
tilttek_dice:
    limits:
        reused: 5000
```

Chaque clé de `limits` règle maintenant la limite qu'elle nomme. Jusqu'à la 0.3.1, les clés étaient passées dans l'ordre
où elles étaient écrites : une application qui n'en écrivait que certaines, ou dans un autre ordre que la documentation,
tournait avec d'autres limites que celles qu'elle demandait. Vérifiez les valeurs qu'elle écrit ; elles s'appliquent à
partir de cette version.

## De 0.2.4 à 0.2.5

`rolled_at` garde le moment d'un lancer en UTC, et `RecordedRoll::rolledAt()` le lit en UTC, quel que soit le fuseau de
PHP. Jusqu'à la 0.2.4, la colonne gardait l'heure locale de la date donnée à `RecordedRoll::record()`, que Doctrine
relisait dans le fuseau de PHP. Une application qui tourne en UTC n'a rien à faire. Celle dont le fuseau de PHP est un
autre, et dont l'horloge donnait des dates dans ce fuseau, convertit une fois les lignes déjà gardées, ici depuis
America/Toronto sur PostgreSQL :

```sql
UPDATE tilttek_dice_roll SET rolled_at = (rolled_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

et sur MySQL, une fois les tables de fuseaux chargées :

```sql
UPDATE tilttek_dice_roll SET rolled_at = CONVERT_TZ(rolled_at, 'America/Toronto', 'UTC');
```

## De 0.1 à 0.2

### La table du journal

La table `tilttek_dice_roll` a une colonne `context` nulle, indexée avec `rolled_at`, et une colonne `delivered` : si
le `RollRecorded` du lancer a été émis. Générez la migration :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

ou écrivez-la à la main. Sur MySQL, MariaDB et PostgreSQL :

```sql
ALTER TABLE tilttek_dice_roll ADD context VARCHAR(320) DEFAULT NULL;
CREATE INDEX tilttek_dice_roll_context ON tilttek_dice_roll (context, rolled_at);
ALTER TABLE tilttek_dice_roll ADD delivered BOOLEAN DEFAULT TRUE NOT NULL;
```

Les lignes déjà gardées n'ont pas de contexte et comptent comme émises ; rien d'autre ne change en elles, et elles se
rejouent comme avant.

### Le port du journal

`RecordedRollRepository` a deux méthodes de plus : `getMany(array $ids): array`, les lancers de ces identifiants dans
l'ordre demandé, chacun une fois, les inconnus sautés, pour au plus `RecordedRollRepository::MANY` identifiants ; et
`ofContext(ResourceReference $context, int $limit): array`, les lancers d'un contexte, le plus récent d'abord. Une
application qui a sa propre implémentation du port les ajoute. Celles du bundle, sur Doctrine et en mémoire, les ont.

### Lancer les dés

`rollReplayable()` prend le contexte d'un lancer, par son nom, après l'arrondi :

```php
$dice->rollReplayable('1d20', $member, context: $table);
```

et `DiceRolls` émet `RollRecorded` après chaque lancer rejouable qu'elle enregistre, quand l'application a un
répartiteur d'événements. `rollsIn()` et `recorded()` lisent le journal par contexte et par identifiants. Un appel qui
passait les quatre premiers arguments fonctionne sans changement.

`rollReplayable()` prend aussi une clé `key`, par son nom, après le contexte : le même appel avec la même clé renvoie
le lancer gardé au lieu de lancer de nouveau. `RollRecorded` est émis au moins une fois : un lancer dont l'écouteur a
échoué garde son événement dû, et le même appel avec sa clé, ou `DiceRolls::deliver()`, l'émet de nouveau. Un écouteur
de `RollRecorded` peut entendre deux fois le même lancer, et doit être idempotent.

### L'apparence des dés d'un membre

`DieAppearance` prend `ink` et `texture` après `image`, par leur nom. Une apparence qui ne donnait ni l'une ni l'autre
fonctionne sans changement. Le détail d'un lancer écrit `--tilttek-dice-ink` à côté de `--tilttek-dice-color` sur un
groupe coloré (le noir ou le blanc, selon ce qui se lit le mieux, quand l'apparence ne donne pas d'encre) et
`data-dice-texture` quand il y a une texture. Une feuille de style qui écrivait une couleur fixe pour les nombres des
dés colorés lit plutôt `var(--tilttek-dice-ink)` ; un `roll_detail.html.twig` remplacé ajoute les deux crochets à
partir du gabarit du bundle.

L'apparence dans la vue d'un lancer, `DiceExtension::view()`, a aussi les clés `ink` et `texture`.

### L'accessibilité du spectateur

`DiceAppearance::appearance()` prend un troisième argument, `?Accessibility $viewer = null` : l'accessibilité du
spectateur, standard ou haut contraste, ou null quand la page ne la connaît pas. L'implémentation du port propre à une
application le déclare, même pour l'ignorer : PHP refuse une implémentation qui retire un argument de son interface. Un
appel à deux arguments fonctionne sans changement. `DiceRolls::appearance()`, `DiceExtension::view()` et
`dice_roll_detail()` le transmettent.
