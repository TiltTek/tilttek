<!-- phil-dev source-sha256=db8d00be264048bd5fd4fc24e00dbd38ba855aea7154812ccc173c186b0a985a -->
# Donner et lire les remerciements

## Donner

```php
$given = $kudos->give($giver, $receiver, 'well_played', ResourceReference::of('game', '812'));
$given->new;            // false when the same thanks were already given under the same key
$given->thanks->key;    // the idempotency key
```

`give()` reçoit le donneur et le destinataire sous forme de `ResourceReference`, un message — son nom ou un `Message`
— et un objet facultatif, ce pour quoi on remercie. Le message est cherché dans la liste de messages de l'application :
un nom hors de la liste lève `UnknownMessage`. Aucun texte du membre n'est conservé.

Le remerciement est enregistré comme une activité du verbe `kudos.given`, datée par l'horloge :

| Activité | Contient |
|---|---|
| member | le donneur |
| object | le destinataire |
| contexte `message` | le nom du message |
| contexte `object` | la référence de l'objet, 100 octets au plus, ou rien |

Un objet dont la référence dépasse 100 octets lève `InvalidKudos`.

## Clés

Le remerciement est enregistré une fois par clé d'idempotence. Donné de nouveau sous la même clé, `give()` retourne le
remerciement déjà donné, avec `new` à faux : il ne refuse rien, même si un plafond a été atteint depuis, et n'apprend
rien aux observateurs une fois que chacun a pris l'événement. La même clé donnée à un autre remerciement lève
l'`IdempotencyConflict` de `tilttek/activity`.

L'application peut passer sa propre clé — l'identifiant de la requête, par exemple. Sans clé, la clé est `kudos:` suivi
d'un SHA-256 du donneur, du destinataire, du message, de l'objet et de la journée du donneur : le même remerciement
cliqué deux fois dans une journée n'est donné qu'une fois, et donné de nouveau le lendemain.

## Refus

Les remerciements sont refusés par `KudosRefused`, dont `refusal` dit pourquoi, vérifié dans cet ordre :

| `Refusal` | Quand |
|---|---|
| `Self` | Le donneur et le destinataire sont le même membre. |
| `Declined` | Les préférences du destinataire refusent les remerciements de ce donneur. |
| `DailyCap` | Le donneur a donné `Limits::$daily` remerciements aujourd'hui — cinq par défaut. |
| `PairLimit` | Le donneur a remercié ce destinataire `Limits::$perReceiver` fois dans `Limits::$period` — trois en sept jours par défaut. |

`refusal($giver, $receiver)` donne la raison sans rien donner, ou null, et `remainingToday($giver)` les remerciements
que le donneur peut encore donner aujourd'hui : un écran les lit pour offrir le bouton ou dire pourquoi il n'est pas
offert.

La journée commence à minuit dans le fuseau horaire du donneur, donné par `Contract\MemberTimeZones`, lu à l'horloge.
La période de la limite par destinataire finit maintenant et commence `period` plus tôt, inclus. Les remerciements
retirés comptent encore dans les deux, pour qu'on ne puisse pas donner et retirer sans fin.

## Requêtes au même instant

Les plafonds sont vérifiés et les remerciements écrits sous un verrou du donneur, `Contract\GiverLock` : deux requêtes
du même donneur au même instant s'exécutent l'une après l'autre, et la seconde est refusée quand la première a atteint
un plafond. Les remerciements des autres donneurs ne sont jamais retardés.

Le journal de `tilttek/activity` n'offre aucune écriture conditionnelle : le verrou est donc la garantie, et elle ne
tient qu'entre les processus qui le partagent :

| Verrou | Tient entre |
|---|---|
| `Lock\InMemoryGiverLock`, par défaut | Les requêtes d'un seul processus, comme un *worker* de longue durée |
| `Lock\SymfonyGiverLock` | Chaque processus dont la fabrique `symfony/lock` partage son stockage : Redis, la base de données, ou un répertoire sur un seul hôte |

Une application servie par plusieurs processus passe `SymfonyGiverLock` comme dernier argument de `Kudos` :

```php
use Symfony\Component\Lock\LockFactory;
use Tilttek\Kudos\Lock\SymfonyGiverLock;

$kudos = new Kudos($journal, $clock, $notices, lock: new SymfonyGiverLock(new LockFactory($store)));
```

Le verrou d'un donneur se nomme `tilttek_kudos.giver.` suivi d'une empreinte SHA-256 de sa référence, de sorte que le
stockage ne nomme aucun membre ; il dure au plus 30 secondes quand le processus qui le tient meurt. Les observateurs
sont informés après que le verrou est relâché.

## Lire

| Méthode | Donne |
|---|---|
| `received($member, $after, $limit)` | Les remerciements que le membre a reçus |
| `given($member, $after, $limit)` | Les remerciements que le membre a donnés |
| `givenCount($member, $since, $until)` | Combien de remerciements le membre a donnés dans la période |

`received()` et `given()` retournent une `ThanksPage` : jusqu'à `$limit` entrées du journal lues après la position
`$after` — 50 par défaut, de 1 à 100 —, les plus anciennes d'abord, sans les remerciements retirés, et la position après
laquelle lire la page suivante, null quand le journal n'en contient plus. Une page peut contenir moins de remerciements
que sa limite, puisque les remerciements retirés et leurs annulations prennent leur place dans la lecture.

Ce qu'un membre a reçu n'est qu'à lui : l'application appelle `received()` avec le membre connecté seulement. La
bibliothèque n'offre ni total des remerciements reçus, ni classement, ni autre lecture de ce qu'un membre a reçu. Les
remerciements n'affichent aucun décompte sur un profil, et un destinataire qui veut les partager le fait par
l'application.

`givenCount()` compte les remerciements donnés, sans les remerciements retirés, de `$since`, inclus, à `$until`, exclu :
la mesure d'un badge pour les membres généreux ([Points d'extension](extension-points.md#le-critère-de-badge)).

## Retirer et annuler

`withdraw($giver, $key)` retire un remerciement que le donneur a donné ; `cancel($key)` supprime un remerciement, quel
que soit son donneur, pour un modérateur. Chacun retourne faux quand la clé n'enregistre aucun remerciement — ou, pour
`withdraw()`, le remerciement d'un autre donneur — et vrai une fois le remerciement annulé, la première fois et chaque
fois après.

Une annulation est une entrée à part du journal, telle que `tilttek/activity` l'écrit : les remerciements ne sont
jamais réécrits. Les observateurs ne sont informés que de la première annulation.

## Effacer un membre

Un membre est effacé par le journal, avec `Journal::erase()` de `tilttek/activity` : les remerciements qu'il a donnés
sont supprimés, et ceux qu'il a reçus sont gardés pour leurs donneurs, le destinataire étant oublié —
`Thanks::$receiver` est null. Un objet pour lequel on a remercié, s'il est lui-même une référence de membre, reste dans
le contexte ; l'application efface ce qu'elle a dérivé des remerciements, comme les notifications qu'elle a envoyées.

## Événements

`Contract\KudosObserver` est informé au moins une fois de `KudosGiven` et une seule fois de `KudosCancelled`, après que
le journal a écrit l'entrée. Chaque événement porte des identifiants seulement — la clé, le donneur, le destinataire, le
nom du message, l'objet —, que l'application relaie comme notification ou comme message sur son bus. La bibliothèque
n'envoie elle-même aucune notification.

Un observateur qui échoue ne perd pas le remerciement. `Contract\KudosNotices` garde la clé du remerciement, d'avant son
écriture jusqu'à ce que tous les observateurs aient pris l'événement : `give()` les essaie tous, puis lève la première
exception, le remerciement donné. Le même remerciement donné de nouveau sous sa clé annonce de nouveau l'événement ;
`deliver($key)` le fait sans rien donner, depuis une tâche planifiée par exemple, et retourne si les observateurs ont
été informés. Un remerciement retiré entre-temps, ou dont le donneur ou le destinataire a été effacé, n'est annoncé à
personne.

Tous les observateurs sont informés de nouveau, ceux qui avaient réussi compris, et deux requêtes du même remerciement
au même instant peuvent l'annoncer toutes les deux : un observateur ne traite chaque `KudosGiven::$key` qu'une fois.
