<!-- phil-dev source-sha256=db789deff3f0f8d416c74688d2e0982e89f14bf0e1101d50cb726c3517980195 -->
# Enregistrer l'activité

Injectez `Tilttek\Activity\Journal` là où un geste se produit — un écouteur d'événements, un *handler* de Messenger, un
contrôleur — et enregistrez le geste avec une clé construite à partir de ce qui le rend unique :

```php
$this->journal->record(Activity::of(
    'game:'.$game->id.':player:'.$player->id,
    'member:'.$player->id,
    'game.played',
    $game->endedAt,
    'game:'.$game->id,
    context: ['system' => $game->system],
));
```

Un écouteur qui s'exécute deux fois, un message livré de nouveau ou une commande relancée n'enregistre rien de plus : la
clé compte une seule fois. Quand le geste est défait, annulez-le par la même clé :

```php
$this->journal->cancel('order:'.$order->number.':paid');
```

Les verbes de `tilttek_activity.verbs` sont vérifiés avant toute écriture. Consultez la documentation de la
bibliothèque pour l'activité, la clé, le contexte et les observateurs.

## Règles et membres hors jeu

```yaml
tilttek_activity:
    verbs: ['game.*', 'news.commented']
    rules:
        game.scored: { source: client, max: 100 }               # a browser game may send it, 100 at most
        level.reached: { source: client, measure: true, max_step: 5 }
    out_of_play: ['member:1', 'member:2']                         # the staff, the test accounts
```

Une règle dit qui peut enregistrer un verbe — `server`, le code de l'application seulement, le défaut de tout verbe, ou
`client`, aussi un client authentifié par un jeton — et les bornes de sa quantité ; un geste hors de celles-ci lève
`RefusedActivity` avant toute écriture. L'application dit qui enregistre : `$journal->record($activity,
Source::Client)` dans le point d'accès qu'appelle un jeu dans le navigateur. Une règle déclare son motif comme verbe.

Les membres hors jeu — `out_of_play`, et les réponses des services qui implémentent
`Tilttek\Activity\Contract\OutOfPlay`, comme celui qui lit le rôle du personnel — sont enregistrés, mais ni les
projections ni les webhooks n'en entendent parler. La documentation de la bibliothèque, *Enregistrer l'activité*,
donne les mesures et les détails.
