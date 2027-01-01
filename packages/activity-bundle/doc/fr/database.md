<!-- phil-dev source-sha256=8eee6ac52d6e68fbd5f34d0c3d0b5c59aacba6342bdeafa44a08107c9db2c59b -->
# Le journal dans la base de données

## Les tables

`tilttek_activity_entry`, une ligne par entrée :

| Colonne | Type | Contient |
|---|---|---|
| `position` | grand entier, auto-incrément, clé primaire | La position, jamais donnée deux fois |
| `kind` | chaîne (16) | `recorded` ou `cancelled` |
| `idempotency_key` | chaîne (255) | La clé ; unique avec `kind` |
| `member` | chaîne (320) | La référence du membre, `kind:identifier` |
| `verb` | chaîne (128) | Le verbe |
| `object` | chaîne (320), peut être nulle | La référence de l'objet |
| `quantity` | entier | La quantité |
| `context` | JSON | Le contexte |
| `occurred_at` | date et heure | Le moment du geste, en UTC |
| `recorded_at` | date et heure | Le moment où l'entrée a été écrite, en UTC |

Index : `tilttek_activity_entry_key` (unique : `idempotency_key`, `kind`), `tilttek_activity_entry_member`,
`tilttek_activity_entry_object`, `tilttek_activity_entry_verb` (`verb`, `occurred_at`).

`tilttek_activity_checkpoint` : `projection` (chaîne 64, clé primaire), `position` (grand entier), `updated_at`.
Une projection reconstruite a deux lignes de plus, dont le nom commence par `#` : elles disent si sa reconstruction est
inachevée.

## Écrire une seule fois

Une entrée est insérée par une instruction qui n'écrit rien quand sa clé et sa sorte sont déjà présentes, sans
interrompre la transaction englobante :

| Plateforme | Instruction |
|---|---|
| PostgreSQL | `INSERT … ON CONFLICT (idempotency_key, kind) DO NOTHING` |
| MySQL, MariaDB | `INSERT IGNORE …` |
| SQLite | `INSERT OR IGNORE …` |
| Autres | Un `INSERT` simple, dont la violation d'unicité compte comme « déjà présente » |

L'entrée est ensuite relue : l'appelant reçoit la ligne gardée par la base de données, et sait si cet appel l'a écrite.
Sur les « autres » plateformes, une violation à l'intérieur d'une transaction peut l'interrompre, selon ce que décide
la plateforme.

## Dates et positions

Les dates sont écrites en UTC, à la seconde près, et relues en UTC. Les positions viennent de l'auto-incrément ;
`AUTOINCREMENT` de SQLite, l'identité de PostgreSQL et InnoDB ne donnent jamais un numéro deux fois. Une position est
prise à l'insertion de la ligne, avant la validation de sa transaction : deux transactions qui valident dans l'ordre
inverse de celui où elles ont pris leurs positions laissent, un moment, une position manquante sous une entrée visible.

La lecture attend un tel trou. `read()` ne remet aucune entrée au-delà, et `lastPosition()` est la position sous le
trou, jusqu'à ce que l'entrée au-dessus du trou ait été écrite il y a `gap_wait` (dix secondes par défaut) : la
transaction qui a pris la position manquante a alors validé, ou ne validera jamais (annulée, une clé en double insérée
par deux processus au même moment, un membre effacé). Un rattrapage ne fait donc jamais passer un point de reprise
au-delà d'une entrée pas encore validée. Les entrées sont lues depuis la fin du journal tant qu'elles sont plus jeunes
que `gap_wait` ; une entrée plus ancienne arrête la recherche.

- Une entrée derrière un trou attend le prochain rattrapage après l'attente : avec `projections: live`, l'entrée
  suivante, la même requête répétée, ou `tilttek:activity:catch-up` planifiée.
- Une transaction qui garde sa position plus longtemps que `gap_wait` est tout de même dépassée : une application qui
  a de telles transactions relève `gap_wait`, ou lance une reconstruction de la période.
- L'âge se mesure sur l'horloge du lecteur par rapport à `recorded_at`, écrit par l'horloge du rédacteur, à la seconde
  près : des serveurs dont les horloges s'écartent de plus d'une seconde ou deux relèvent `gap_wait` d'autant.
- Un geste enregistré de nouveau n'est pas inséré de nouveau : l'entrée déjà présente est lue d'abord, si bien qu'un
  doublon ne prend aucune position et ne laisse aucun trou.
- L'export d'un membre n'attend pas : voir [Vie privée](privacy.md).

## Lire

Les filtres sont écrits en SQL : le membre, l'objet et la période comparent des colonnes. Un motif de verbe avec un
préfixe compare le début du verbe par le `SUBSTRING` de la plateforme, qu'un trait de soulignement dans un verbe ne peut
pas tromper comme il le ferait avec un `LIKE`. Une ligne dont le contexte ou les colonnes ne se lisent pas — écrite à la
main, ou par une version plus ancienne — lève `UnexpectedValueException` avec la colonne en faute.

## Mise à niveau depuis la 0.2

Avant la 0.3, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants prennent maintenant
`utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et chaque ligne
est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. Le serveur réécrit les tables et retient les écritures
pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà les octets,
il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\ActivityBundle\Infrastructure\Doctrine\ActivityTables;

$manager = $connection->createSchemaManager();
$tables = ActivityTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux identifiants
qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Les clés d'idempotence
ne contiennent aucune espace. Cette requête les trouve ; posez-la à chaque table et colonne qui contient un identifiant
de l'application :

```sql
SELECT member FROM tilttek_activity_entry WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les identifiants qui diffèrent par la casse ou les
accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste, `app_user` et
`id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation par défaut du
serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque entrée a gardé son propre membre. Un geste dont la clé ne diffère d'une autre que par la casse ou les accents
était pris pour déjà enregistré, et n'était pas écrit : enregistrez-le de nouveau. Les projections lisent les entrées
par l'identifiant exact, et celles des autres paquets se réparent comme le dit leur propre documentation.
