<!-- phil-dev source-sha256=c37f03669dff09b1abfa088f275d1b14d545443ea420d06c5170e247621bd218 -->
# Base de données

Le bundle ajoute six tables au schéma de sa connexion :

| Table | Clé primaire | Contenu |
|---|---|---|
| `tilttek_quests_contribution` | quête, étape, activité | Ce que chaque activité a apporté à une étape : membre, valeur, moment |
| `tilttek_quests_enrolment` | quête, membre | L'acceptation d'un membre, sous une équipe, et son abandon |
| `tilttek_quests_completion` | quête, occurrence, sujet | Le journal des quêtes accomplies |
| `tilttek_quests_duel` | duel_key | Les duels : camps, statut, acceptation, fin, gagnant |
| `tilttek_quests_invitation` | quest, member | Les invitations à une quête d'équipe qui démarre ensemble : équipe, meneur, réponse |
| `tilttek_quests_definition` | code | Les définitions des quêtes en JSON, pour `catalog: doctrine` |

Les membres, les équipes et les sujets s'écrivent `kind:identifier`, jusqu'à 320 octets. Les dates sont en UTC, à la
seconde près.

**Une contribution et un accomplissement ne s'écrivent qu'une fois.** Leur clé primaire en décide : l'insertion n'écrit
rien quand la ligne existe déjà. C'est `ON CONFLICT DO NOTHING` sur PostgreSQL, `INSERT IGNORE` sur MySQL et MariaDB, et
`INSERT OR IGNORE` sur SQLite. Sur une autre plateforme, c'est une simple insertion, dont la violation d'unicité remonte
à l'appelant. Une inscription, un duel, une invitation et une définition sont remplacés dans une seule transaction.

**Un duel ne change d'état qu'une fois.** Une réponse, une expiration ou une victoire est un `UPDATE … WHERE duel_key
= ? AND status = ?` qui nomme l'état dans lequel le duel a été lu : de deux réponses à la même offre, la seconde ne
change aucune ligne, et sa requête relit le duel.

## Un catalogue en base de données

Avec `catalog: doctrine`, le service `WritableCatalog` est `DbalCatalog` :

```php
$catalog->save('winter-reading', ['admission' => 'accept', 'steps' => [['verbs' => ['book.read'], 'total' => 300]]]);
$catalog->remove('winter-reading');
```

Une définition est lue avant d'être enregistrée, et les chaînes de tout le catalogue sont vérifiées. Une quête qui en
suit une autre inexistante est refusée, tout comme un retrait qui laisserait une quête ne suivre rien. Chaque
interrogation relit la table : une quête enregistrée est donc visible aussitôt. Retirer une quête laisse ses
accomplissements dans le journal. Après avoir modifié une quête déjà en cours, reconstruisez la projection.

## Mise à niveau depuis la 0.5

`tilttek_quests_contribution` gagne la colonne `mark`, 64 caractères ou null, que lit une étape qui compte des valeurs
différentes. `doctrine:migrations:diff` écrit la migration, et aucune ligne n'est perdue ; sans l'ORM, la boucle
[plus bas](#mise-à-niveau-depuis-la-04) l'ajoute. Exécutez-la avant que le nouveau code ne serve une requête. Les
contributions déjà gardées n'ont pas de marque : quand une étape prend `distinct`, reconstruisez la projection des
quêtes avec `tilttek:activity:rebuild`.

## Mise à niveau depuis la 0.4

Avant la 0.5, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;

$manager = $connection->createSchemaManager();
$tables = QuestsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une table
garde un seul des deux sous une clé : écrire le second lève `IdentifierTaken`, et la ligne du premier reste telle
quelle.

Une projection ne s'arrête pas sur ce refus : elle journalise l'identifiant comme une erreur, saute l'accomplissement et
continue pour les autres. Corrigez l'un des deux identifiants dans votre application et dans l'activité gardée, puis
reconstruisez la projection. Une reconstruction sans correction donne le même résultat. Toute autre erreur arrête encore
la projection.

Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ;
renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et
colonne qui nomme un membre :

```sql
SELECT member FROM tilttek_quests_enrolment WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

L'acceptation ou l'invitation de l'un remplaçait celle de l'autre, leurs progrès s'additionnaient, et une quête
accomplie par l'un n'était pas écrite pour l'autre. Après la migration, chaque ligne appartient à l'identifiant qu'elle
porte : `tilttek:activity:rebuild quests` accomplit de nouveau ce que l'activité a mérité, et qui a perdu son
acceptation ou son invitation en a besoin d'une nouvelle.
