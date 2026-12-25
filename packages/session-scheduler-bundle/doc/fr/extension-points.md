<!-- phil-dev source-sha256=016fb4e9906cb9a13ebdf6bc7dbff3940ddb4950c9b4895b195bfb6ef7916df2 -->
# Points d'extension

Les interfaces et les services ci-dessous sont ceux sur lesquels une application s'appuie. Avant la 1.0, une version
mineure peut les changer, et le journal des modifications le dit.

## Qui regarde

Le bundle ne garde aucun compte : `SessionAccess` répond pour la personne qui regarde.

```php
namespace App\Session;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\SessionSchedulerBundle\Application\Contract\SessionAccess;

final readonly class Access implements SessionAccess
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }
}
```

`Account` est celui de l'application. Un identifiant compte de 1 à 128 lettres ASCII, chiffres, `_`, `.`, `:` ou `-`, et
commence par une lettre : une adresse courriel ne convient pas, et un UUID a besoin d'un préfixe. Gardez-le toute la vie
du compte, et ne le donnez jamais à un autre.

## Les campagnes

```php
namespace App\Session;

use Tilttek\SessionSchedulerBundle\Application\Contract\CampaignDirectory;

final readonly class Campaigns implements CampaignDirectory
{
    public function __construct(
        private Tables $tables,
    ) {
    }

    public function names(array $campaigns): array
    {
        return $this->tables->titles($campaigns);
    }

    public function runBy(string $member): array
    {
        return $this->tables->titlesRunBy($member);
    }

    public function members(string $campaign): array
    {
        return $this->tables->membersOf($campaign);
    }
}
```

`Tables` est un service de l'application. `names()` et `runBy()` donnent des noms par identifiant. `runBy()` est le
droit de créer une série : un membre mène les séries qu'il a créées, quoi que cette méthode réponde ensuite. `members()`
donne ceux qui peuvent être joueurs, remplaçants ou prochain maître de jeu.

## Les noms des membres

`MemberDirectory::names()` donne les noms des membres demandés, par identifiant. Un membre laissé de côté se lit « Un
membre ».

## Les rappels

`ReminderSender::send()` parle à un membre d'une séance : [Rappels](reminders.md) en montre un.

## Les dates soumises aux membres

`date_proposer` nomme un service qui implémente `Tilttek\SessionScheduler\Contract\DateProposer`. Il reçoit un
`DateProposal` : la série, la séance à remplacer ou null, les dates, les membres et la durée. Il ouvre un sondage, avec
`phil/scheduling-poll-bundle` par exemple, ou écrit aux membres ; la documentation de `tilttek/session-scheduler` montre
un adaptateur. Quand les membres ont choisi, l'application rappelle le planificateur :

```php
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;

$changes->make(static fn (SessionScheduler $scheduler): Session => null === $replaced
    ? $scheduler->add($series, $chosen, $gameMaster)
    : $scheduler->reschedule($replaced, $chosen, $gameMaster));
```

Une date peut être refusée d'ici là : passée, ou la séance annulée entre-temps. Attrapez `SchedulerException`, et
demandez de nouveau. Un `DateProposer` qui lance une exception arrête la page : les dates n'ont été soumises à personne.

## Les services

| Service | Ce qu'il fait |
|---|---|
| `Tilttek\SessionSchedulerBundle\Application\ScheduleChanges` | Fait un changement avec le planificateur de la bibliothèque, en entier ou pas du tout. |
| `Tilttek\SessionScheduler\SessionScheduler` | Le planificateur lui-même. |
| `Tilttek\SessionSchedulerBundle\Application\ScheduleReader` | Les séries et les séances telles qu'un membre peut les lire. |
| `Tilttek\SessionSchedulerBundle\Application\Reminders` | Remet les rappels à envoyer, quand `reminder_sender` est réglé. |
| `Tilttek\SessionSchedulerBundle\Application\CalendarFeeds` | Tire et retire les adresses de calendrier. |
| `Tilttek\SessionSchedulerBundle\Application\MemberForgetter` | Retire un membre de toutes les séries et séances. |

Le planificateur vérifie que le membre qu'on lui donne peut faire le changement, et se fie à l'application pour savoir
qu'il est bien qui il dit : donnez-lui `SessionAccess::member()`, jamais une valeur de la requête.

## Les événements

Les événements de `Tilttek\SessionScheduler\Event` passent par le répartiteur d'événements une fois le changement écrit,
tous ensemble pour un changement de plusieurs séances. Ils ne nomment que des identifiants, et aucun n'est répété.

```php
namespace App\Session;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\SessionScheduler\Event\SessionRescheduled;

#[AsEventListener]
final readonly class TellNewDate
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SessionRescheduled $event): void
    {
        $this->bus->dispatch(new WriteNewDate($event->session));
    }
}
```

`WriteNewDate` est un message de l'application, dont le gestionnaire écrit aux joueurs : le bundle n'envoie rien
lui-même. Un écouteur qui lance une exception est écrit au journal comme une erreur, les événements suivants partent
quand même, et la page répond comme d'habitude, puisque les séances sont déjà gardées. Un événement perdu ainsi n'est
pas renvoyé : confiez le travail à une file, comme ci-dessus.

Une réponse donnée ailleurs, comme un bouton dans un clavardage, passe par `ScheduleChanges` avec `confirm()` ou
`absent()`, une fois que l'application sait quel membre a appuyé.

## Les gabarits

Les pages étendent `layout` et remplissent ses blocs `title` et `body`. Remplacez-en un de la façon habituelle de
Symfony :

```twig
{# templates/bundles/TilttekSessionSchedulerBundle/_when.html.twig #}
```

Les classes commencent par `tilttek-session-scheduler`. La feuille de style du bundle, liée par `_nav.html.twig`, ne
fait que disposer les listes et les lignes de boutons ; le kit et l'application habillent les pages.
