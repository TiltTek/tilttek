<!-- phil-dev source-sha256=756b5803aecb5f126228b79416aaac09f80cfce6843c7e7518ab68af66e8ca61 -->
# Mettre à niveau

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
