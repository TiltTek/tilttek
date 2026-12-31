<!-- phil-dev source-sha256=71a4aba04d7bcfa1dd78977b50d02cc8b41ab9b0ca8473d47820346c26e506b7 -->
# Mettre à niveau

## Un magasin de parties à vous

Depuis la 0.7, `GameRecord` contient le moment où la minuterie atteint zéro, dans `$deadline`. Si vous avez écrit un
`GameStore`, donnez-le dans `find()` : sinon une équipe qui retire son consentement pendant sa partie, une fois la salle
sortie du catalogue, efface ce moment, et la partie ne prend plus fin d'elle-même quand la salle revient. Les magasins du
bundle le donnent ; il n'y a aucune migration.

## La collation des identifiants

Avant la 0.6, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants prennent maintenant
`utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et chaque ligne
est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. Le serveur réécrit les tables et retient les écritures
pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà les octets,
il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomTables;

$manager = $connection->createSchemaManager();
$tables = EscapeRoomTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux identifiants
qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Deux séances partagent
la ligne qui verrouille leurs réservations, ce qui fait seulement attendre l'une après l'autre ; une réservation dont
une autre a pris l'identifiant est refusée par `InvalidRoom`. Si une table contient les deux sous une même clé, la
migration s'arrête sur `Duplicate entry` sans perdre de ligne ; renommez ou supprimez celle qui a les espaces, puis
relancez-la. Cette requête les trouve ; posez-la à chaque table et colonne qui contient un identifiant de
l'application :

```sql
SELECT party FROM tilttek_escape_room_booking WHERE party LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les identifiants qui diffèrent par la casse ou les
accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste, `app_user` et
`id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation par défaut du
serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque partie, résultat et réservation a gardé l'équipe, le groupe et la séance pour lesquels il a été écrit. Jusqu'à la
migration, les places de deux telles séances étaient comptées ensemble, et l'une pouvait se voir refuser une réservation
pour laquelle elle avait de la place.

## La révision des parties

`tilttek_escape_room_game` gagne une colonne, `revision` : 0 quand une partie commence, un de plus à chaque écriture. Un
coup ne réécrit la partie qu'à la révision où il l'a lue, et un résultat n'est écrit que tant que sa partie est à la
révision qu'il copie ; voyez [Parties](games.md). L'écouteur du schéma ajoute la colonne au schéma que l'ORM génère,
avec la valeur par défaut 0, que prennent les parties déjà gardées :

```sh
bin/console doctrine:migrations:diff
```

```php
// PostgreSQL; the migration Doctrine generates for another platform gives its own type.
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_escape_room_game ADD revision BIGINT DEFAULT 0 NOT NULL');
}
```

Un `GameStore` propre à l'application remplace `save()` par `create()` et `update()`, rend un `GameRecord` de `find()`,
et fait avancer la révision dans `eraseTeam()` ; son `ResultStore` perd `consent()` et prend la révision dans
`record()`. Voyez [Points d'extension](extension-points.md).

## Les sujets renouvelés à chaque période

Le sujet d'une partie finit désormais par le numéro de sa période (voir [Temps réel](real-time.md#les-mises-à-jour)), et
le jeton d'un abonnement expire avec elle. Une application qui s'abonne elle-même au sujet, plutôt que par les écrans,
le prend de `EscapeRoomTopics::topic()`, qui prend désormais le moment, et le renouvelle avant
`EscapeRoomTopics::expiresAt()`. Les contrôleurs Stimulus du bundle renouvellent l'abonnement de leurs écrans ; une
application qui remplace `screen.html.twig` ou `console.html.twig` garde leurs valeurs `renew-url` et `renew-in`.

## La limite des propositions

Les parties gardées dans Doctrine comptent leurs propositions dans un magasin que lit chaque *worker* : sans
`symfony/rate-limiter`, la configuration nomme un `guess_limiter`, sinon le conteneur n'est pas construit.
