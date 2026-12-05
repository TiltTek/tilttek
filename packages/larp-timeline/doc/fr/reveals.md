<!-- phil-dev source-sha256=d43b3db4d39b3dce317dcdafb8b711d970507718cd0140bf9250e2463018f966 -->
# Révélations

## Audiences et lecteurs

Une entrée est lue par son audience :

| Audience | Lue par |
|---|---|
| `Audience::everyone()` | Tous les joueurs. |
| `Audience::team()` | L'équipe d'organisation seulement. |
| `Audience::keys('faction:north', 'character:42')` | Les joueurs qui détiennent une de 1 à 50 clés. |

Une clé compte 1 à 64 lettres ASCII, chiffres, `.`, `_`, `-` ou `:`, et commence par une lettre ou un chiffre ;
l'application choisit ce qu'elle nomme. `Viewer::team()` lit chaque entrée en tout temps ; `Viewer::player(...$keys)`
détient au plus 200 clés.

## Heures de révélation

Une heure de révélation est un moment du monde réel, jamais une date du monde du jeu. Les organisateurs la fixent en
heure murale de l'événement, dans son fuseau :

```php
RevealTime::at('2027-07-17 21:00', 'America/Toronto');          // in the zone of the event
RevealTime::of($instant, 'America/Toronto');                    // a moment, kept to the second
RevealTime::fromString('2027-07-18T01:00:00Z', 'America/Toronto');
```

Le fuseau est une région de la base des fuseaux horaires ou `UTC` ; une abréviation (`EST`) ou un décalage (`+02:00`)
est refusé, puisqu'il ne suit pas les changements d'heure. Une heure murale que les horloges sautent quand elles
avancent est refusée : rien ne se publie une heure trop tôt ou trop tard. Une heure murale vue deux fois quand elles
reculent est la première. `toString()` écrit le moment en UTC ; `local()` le donne comme les horloges de l'événement
l'affichent.

Une entrée est révélée dès sa seconde : `isDueAt($now)` est vrai à partir de cette seconde. Une entrée sans heure de
révélation est révélée dès qu'elle est dans la ligne du temps.

## Le lecteur

`TimelineReader` lit la ligne du temps selon une horloge PSR-20 :

| Méthode | Donne |
|---|---|
| `seenBy($timeline, $viewer)` | Les entrées que le lecteur voit maintenant. |
| `nextReveal($timeline, $viewer = null)` | La plus proche révélation à venir, pour ce lecteur ou pour n'importe qui ; null quand il n'en reste aucune. |
| `revealedSince($timeline, $viewer, $since)` | Les entrées révélées au lecteur après ce moment et jusqu'à maintenant. |

Une tâche planifiée tourne à `nextReveal()`, avertit les joueurs de ce que donne `revealedSince()`, et planifie le
passage suivant ; un passage en retard ne révèle rien trop tôt, et le suivant rattrape.
