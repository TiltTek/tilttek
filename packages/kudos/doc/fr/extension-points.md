<!-- phil-dev source-sha256=05c9a0c0113977d7970800413762b5aa1fd803ce435069b89153c7acf30b7f58 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Point | Ce que l'application fournit | Valeur par défaut |
|---|---|---|
| `Messages` | Sa liste de messages | `Messages::defaults()` |
| `Limits` | Son plafond quotidien, et sa limite par destinataire sur une période | Cinq par jour, trois par destinataire en sept jours |
| `Contract\KudosNotices` | Où l'on garde les avis dus aux observateurs | Aucune : l'application en donne un ; `Notices\InMemoryKudosNotices` dans les tests |
| `Contract\KudosPreferences` | Le choix des membres de recevoir ou non des remerciements | `Preferences\AcceptAll` |
| `Contract\MemberTimeZones` | Le fuseau horaire dans lequel la journée de chaque membre est comptée | `TimeZone\SiteTimeZone`, UTC |
| `Contract\KudosObserver` | Ce qu'il faut faire des remerciements donnés ou annulés | Aucune |
| `Contract\GiverLock` | Le verrou qui garde à part deux remerciements d'un même donneur | `Lock\InMemoryGiverLock`, dans un seul processus |

Les messages et les limites sont des valeurs. La bibliothèque ne garde aucun état entre deux appels ; les
implémentations que fournit l'application n'en gardent pas non plus.

## Messages

La liste par défaut contient six messages, chacun avec un nom, une clé de traduction et un texte anglais :

| Nom | Clé de traduction | Texte |
|---|---|---|
| `help` | `kudos.message.help` | Thanks for your help |
| `well_played` | `kudos.message.well_played` | Well played |
| `great_idea` | `kudos.message.great_idea` | Great idea |
| `welcome` | `kudos.message.welcome` | Welcome to the table |
| `good_game` | `kudos.message.good_game` | Good game |
| `great_session` | `kudos.message.great_session` | Great session |

Une application ajoute les siens, remplace un texte ou en retire :

```php
$messages = Messages::defaults()
    ->with(new Message('nice_map', 'Nice map'))
    ->without('welcome');
```

Un nom compte de 1 à 64 lettres minuscules, chiffres et `_`, et commence par une lettre ; un texte compte de 1 à 200
octets ; une liste contient au plus 100 messages. L'application traduit chaque message avec sa clé de traduction, et se
rabat sur le texte. Les remerciements gardent le nom du message : un message retiré de la liste reste lisible sur les
remerciements donnés avec lui, et ne peut plus être donné.

## Préférences

`KudosPreferences::accepts($receiver, $giver)` dit si le destinataire accepte les remerciements de ce donneur. Une
application garde le choix des membres — un réglage pour refuser tous les remerciements, une liste de membres dont ils
les refusent — et répond à partir de lui. `Preferences\AcceptAll` accepte tous les remerciements.

## Fuseaux horaires

`MemberTimeZones::of($member)` donne le fuseau horaire dans lequel la journée du membre est comptée : celui qu'il a
choisi, sinon celui du site. `TimeZone\SiteTimeZone` donne le fuseau du site à chaque membre.

## Observateurs

`KudosObserver::given()` est informé au moins une fois et `cancelled()` une seule fois, après que le journal a écrit
l'entrée. Un `KudosGiven` s'annonce de nouveau tant qu'un observateur ne l'a pas pris sans exception : un observateur ne
traite chaque clé qu'une fois. Un `KudosCancelled` se perd pour un observateur qui échoue. Un observateur qui envoie une
notification ou un message sur un bus porte les identifiants de l'événement, jamais davantage.

## Les avis

`KudosNotices` garde les clés des remerciements que les observateurs ont encore à apprendre : `keep($key)` avant que le
remerciement soit écrit, `isDue($key)`, et `clear($key)` une fois que tous les observateurs l'ont pris. La requête qui
rattrape un échec s'exécute d'ordinaire dans un autre processus : le magasin est donc partagé entre eux — une table
d'une seule colonne dans la base de données, unique :

```php
final readonly class DbalKudosNotices implements KudosNotices
{
    public function __construct(private Connection $connection)
    {
    }

    public function keep(string $key): void
    {
        if (!$this->isDue($key)) {
            $this->connection->insert('kudos_notice', ['thanks_key' => $key]);
        }
    }

    public function isDue(string $key): bool
    {
        return false !== $this->connection->fetchOne('SELECT 1 FROM kudos_notice WHERE thanks_key = ?', [$key]);
    }

    public function clear(string $key): void
    {
        $this->connection->delete('kudos_notice', ['thanks_key' => $key]);
    }
}
```

Une tâche planifiée lit les clés qui restent dans cette table et passe chacune à `Kudos::deliver()`. La bibliothèque
appelle `keep()` sous le verrou du donneur. `Notices\InMemoryKudosNotices` tient dans un seul processus.

## Le verrou du donneur

`GiverLock::hold($giver, $work)` exécute le travail pendant qu'aucun autre travail pour le même donneur ne s'exécute, et
relâche le verrou à la fin du travail, par un retour ou par une exception. `Lock\InMemoryGiverLock` tient dans un seul
processus et refuse un donneur dont le travail s'y exécute déjà ; `Lock\SymfonyGiverLock` tient entre les processus qui
partagent son stockage `symfony/lock`. Une application qui a son propre service de verrous implémente le contrat
par-dessus. Voir [Requêtes au même instant](kudos.md#requêtes-au-même-instant).

## Le critère de badge

Les remerciements qu'un membre a donnés sont les activités du verbe `kudos.given` (`Kudos::VERB`) dont il est le
membre, sans les remerciements retirés. Un badge de `tilttek/badges` les lit avec un décompte sur ce verbe :

```php
use Tilttek\Badges\Criterion\Count;
use Tilttek\Badges\Criterion\Scope;

new Count(new Scope([Kudos::VERB]), 25); // have thanked other members 25 times
```

Hors de `tilttek/badges`, `Kudos::givenCount()` et le `totals()` du journal donnent le même décompte. Les
remerciements reçus ne sont pas une mesure : la bibliothèque ne donne aucun moyen de les compter, si bien qu'aucun badge
ne récompense la popularité.
