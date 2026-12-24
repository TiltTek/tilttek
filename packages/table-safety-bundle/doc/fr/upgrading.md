<!-- phil-dev source-sha256=930078e45f32e2bb3f443d588971d80f3b5d76b03e7993a2f028d82670b615ba -->
# Mettre à niveau

## L'abonnement renouvelé par un envoi

`/table-safety/{table}/subscription` prend un `POST` avec le jeton CSRF `tilttek_table_safety_subscription`, que
`_signals.html.twig` donne au contrôleur. Une page restée ouverte pendant le déploiement demande avec l'ancien `GET`,
reçoit 405 et dit qu'elle est hors ligne : rechargez-la. Une application qui remplace `_signals.html.twig` ajoute
l'attribut `data-tilttek--table-safety--signals-renew-token-value`.

`symfony/rate-limiter` est maintenant exigé, si bien que la cadence des signaux s'applique toujours, et
`cadence.answers` passe de 1 à 2 : écrivez `answers: 1` pour garder une seule réponse à chaque point d'étape.

## Les réponses qui nomment leur point d'étape

`tilttek_table_safety_signal` gagne une colonne, `check_in`, et un index sur elle : le point d'étape auquel une réponse
répond, par lequel `tilttek/table-safety` 0.5 compte, dans la base. Les formulaires des écrans l'envoient. Une réponse
gardée avant n'en a pas et ne compte plus : seul le dernier point d'étape d'une table est compté, et en demander un
nouveau après la mise à niveau ne laisse rien derrière.

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_signal ADD check_in VARCHAR(32) DEFAULT NULL');
    $this->addSql('CREATE INDEX tilttek_table_safety_signal_check_in ON tilttek_table_safety_signal (check_in, kind)');
}
```

## Les séances d'une table

Les étoiles et les souhaits ne sont gardés que pour une séance à laquelle le `TableSessions` de l'application dit que le
participant a pris part ; nommez-le dans `table_sessions`, sinon `/table-safety/{table}/feedback/{session}` répond 404
pour chaque séance (voir [Installation](installation.md#les-séances-dune-table)).
`tilttek:table-safety:purge-feedback` supprime les étoiles et les souhaits plus vieux que `feedback_retention`, 180
jours par défaut : lancez-la avec la purge des signaux.

## Les abonnements renouvelés à chaque période

Les sujets d'une table finissent désormais par le numéro de leur période (voir [Temps réel](real-time.md#les-sujets)),
et le jeton d'un abonnement expire avec elle. Une application qui s'abonne elle-même aux sujets, plutôt que par les
écrans, les prend de `SignalTopics::readBy()`, qui prend désormais le moment, et les renouvelle avant
`SignalTopics::expiresAt()`. Le contrôleur Stimulus du bundle renouvelle l'abonnement de ses écrans.

## Le moment des premières étoiles et des premiers souhaits

`tilttek_table_safety_feedback` gagne une colonne, `first_given_at` : le moment où un participant a donné des étoiles
ou des souhaits pour la première fois pour une séance, que `tilttek/table-safety` 0.4 garde quand il les change ou les
retire. Le sommaire prend les participants dans son ordre, pour que changer ses étoiles et ses souhaits ne fasse plus
passer une personne d'un groupe à un autre.

Une migration l'ajoute à une table existante et la remplit à partir de `given_at`, le meilleur moment connu pour les
étoiles et souhaits déjà donnés, comme pour `first_answered_at` plus bas :

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ADD first_given_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    $this->addSql('UPDATE tilttek_table_safety_feedback SET first_given_at = given_at');
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ALTER first_given_at SET NOT NULL');
}
```

## Le moment de la première réponse

`tilttek_table_safety_participation` gagne une colonne, `first_answered_at` : le moment de la première réponse d'un
participant à la table, que `tilttek/table-safety` 0.3 garde quand il change ses réponses. Les sommaires montrés aux
gens prennent les participations dans son ordre, pour que changer ses réponses ne fasse plus passer une personne d'un
groupe de réponses à un autre.

L'écouteur du schéma ajoute la colonne au schéma que l'ORM génère. Une migration l'ajoute à une table existante, la
remplit depuis `updated_at`, le meilleur moment connu pour les réponses déjà données, puis la rend obligatoire :

```sh
bin/console doctrine:migrations:diff
```

```php
// In the generated migration, the column is added nullable, filled, then made required.
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ADD first_answered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    $this->addSql('UPDATE tilttek_table_safety_participation SET first_answered_at = updated_at');
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ALTER first_answered_at SET NOT NULL');
}
```

Ces instructions sont celles de PostgreSQL ; la migration que Doctrine génère pour une autre plateforme donne son propre
type et sa propre syntaxe pour la première et la dernière.
