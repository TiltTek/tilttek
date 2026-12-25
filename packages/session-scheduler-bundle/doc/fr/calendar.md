<!-- phil-dev source-sha256=13a1f1cc3edc245414a7d1ef08ebdfa7b31ad514fc4ade3ebfcbe3f81c1ae7c8 -->
# Calendrier

Un membre demande une adresse de calendrier sur la page `/calendar`, et la donne à son application de calendrier, qui la
lit de temps en temps.

## L'adresse

Elle contient un secret de 256 bits tiré au hasard. La page la montre une fois : la base ne garde que son empreinte
SHA-256. En demander une autre la remplace, et la page la retire : l'ancienne adresse répond alors 404, comme toute
adresse qui n'existe pas. Quiconque a l'adresse lit les séances, sans se connecter.

```php
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;

$secret = $feeds->issue($member);   // shown to the member, never kept
$feeds->revoke($member);
```

Appelez `revoke()` quand un compte est suspendu : l'adresse ne dépend pas de la session du membre.

## Le fichier

Un fichier iCalendar (RFC 5545), écrit par `phil/calendar-sync` : les séances prévues où le membre joue ou qu'il mène,
de 31 jours en arrière à 366 jours en avant, 1000 au plus, sans celles où il a dit être absent. Chaque événement a le
nom de la campagne, son début et sa fin en UTC, et l'adresse de sa page, omise quand l'application est servie depuis une
adresse IP ou un nom sans point. Il ne nomme aucun membre.

Une séance déplacée garde son identifiant : le calendrier déplace l'événement. Une séance annulée, ou marquée tenue,
n'est plus dans le fichier.

La réponse est privée, et porte une étiquette d'entité : une application qui la renvoie reçoit 304 quand rien n'a
changé.
