<!-- phil-dev source-sha256=3cefa5a666ee9bb6a13bb2f57433464eb5e77e12fd8298aec2ab607a8d854cf2 -->
# Vie privée

## Ce qui reste anonyme

Les écrans montrent ce que la table a convenu, son pacte, son décompte de points d'étape et le sommaire des étoiles et
souhaits d'une séance, dont aucun ne dit qui a donné quelle réponse. Les étoiles et les souhaits sont montrés par
groupes entiers de `feedback_threshold` participants, 3 par défaut : en dessous, le meneur lit seulement qu'il n'y a pas
encore assez de réponses. Les joueurs voient ce que la table a convenu et le pacte par groupes entiers du seuil de
réponses de la bibliothèque, 3 par défaut ; le meneur voit les lignes, les voiles et la liste dès la première réponse,
toujours sans leurs auteurs, pour les garder hors de la partie. Un signal anonyme n'a pas d'auteur dans la base de
données, sur les écrans ni sur le hub. Les réponses d'un participant ne sont montrées qu'à lui. Les cartes imprimables
sont vierges : elles listent les thèmes de la table et n'impriment les réponses de personne.

## Export et effacement

Avec `phil/privacy-bundle` installé, `TableSafetyPrivacy` est étiqueté comme exportateur et comme effaceur, sur les
contrats de `Phil\PrivacyBundle\Application\Contract`. La personne concernée est un participant, référencé sous
`privacy.participant_kind` (`member` par défaut).

| Stockage | Export | Effacement | Pourquoi |
|---|---|---|---|
| `tilttek_table_safety_participation` | les réponses à chaque table, avec le texte des questions écrites par le meneur | supprimées | Les réponses disent ce que le participant ne jouera pas et jusqu'où il consent : les données les plus sensibles que détient le bundle. L'accord de la table est recalculé à partir des réponses restantes. |
| `tilttek_table_safety_feedback` | les étoiles et souhaits de chaque séance, avec le moment des premiers | caviardés : la place gardée sans la personne | Le texte et la référence partent. La place reste, avec son rang et le moment des premiers, tant que la séance en contient d'un autre participant : sans elle, les groupes de `feedback_threshold` se resserreraient et montreraient les étoiles et souhaits du participant qui attend le sien. Le rapport dit `redacted`, puisque ce moment peut encore désigner le participant à une petite table jusqu'à la purge de la séance. |
| `tilttek_table_safety_signal` | les signaux nominatifs qu'il a levés | caviardés : gardés sans le nom | Un signal sert au meneur de jeu pendant la partie — un signal pas encore vu, ou les réponses au dernier point de contrôle, seraient perdus pour la table s'il disparaissait — et la purge le supprime après `retention`. Son auteur est effacé, si bien qu'il devient un signal anonyme ; le rapport dit `redacted` plutôt que `anonymised`, puisque sa table, son genre et son moment peuvent encore désigner le participant à une petite table jusqu'à la purge. |

Les réglages d'une table, `tilttek_table_safety_table`, ne nomment personne et ne sont pas dans le rapport.
L'effacement peut s'exécuter de nouveau sur un participant effacé et rapporte la même chose.

## La purge des signaux

Un signal sert pendant la partie. `tilttek:table-safety:purge-signals` supprime ceux qui sont plus vieux que `retention`
(30 jours par défaut), ou que la conservation qu'on lui donne :

```sh
php bin/console tilttek:table-safety:purge-signals
php bin/console tilttek:table-safety:purge-signals --retention="7 days"
```

Lancez-la depuis un cron ou Symfony Scheduler.

## La purge des étoiles et des souhaits

Les étoiles et les souhaits servent les séances suivantes d'une table. `tilttek:table-safety:purge-feedback` supprime
ceux dont le dernier envoi date de plus de `feedback_retention` (180 jours par défaut), ou de la conservation qu'on lui
donne :

```sh
php bin/console tilttek:table-safety:purge-feedback
php bin/console tilttek:table-safety:purge-feedback --retention="90 days"
```

Une place reste, vide, tant que la séance contient des étoiles et des souhaits donnés depuis, pour la même raison qu'à
un effacement ; la séance part en entier avec les derniers.

Ils ne sont gardés que pour une séance à laquelle le `TableSessions` de l'application dit que le participant a pris
part : un participant ne peut remplir la base, ni son propre export, de séances qui n'ont jamais eu lieu.
