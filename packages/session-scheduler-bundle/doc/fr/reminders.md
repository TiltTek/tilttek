<!-- phil-dev source-sha256=eefdbd98beec8dffdcf2045011fb7c6f1a86d9df840d12bec0eff7e94b6c0e4a -->
# Rappels

Une série règle un rappel, de 1 à 168 heures avant chaque séance, ou aucun. Le bundle trouve les rappels à envoyer et
remet chacun au `ReminderSender` de l'application, qui écrit au membre.

## Quand un rappel part

La tâche tourne toutes les cinq minutes, par Symfony Scheduler ou un cron ([installation](installation.md#les-rappels)).
Chaque passage prend les séances prévues qui n'ont pas commencé et dont le rappel est dû, et remet les rappels qui ne
sont pas partis :

- une fois par membre et par début : une séance déplacée est rappelée de nouveau pour son nouveau début ;
- à qui mène la séance et aux joueurs, sans ceux qui ont dit qu'ils sont absents ;
- après avoir relu la séance : une séance annulée ou déplacée un instant avant n'en donne aucun.

Une séance prévue, déplacée, ou dont le délai est allongé après l'heure de son rappel est rappelée au passage suivant.
Un processus arrêté un moment ne perd aucun rappel d'une séance encore à venir.

## Quand un rappel échoue

Un `ReminderSender` qui lance une exception est écrit au journal, et le rappel est essayé de nouveau à chaque passage
jusqu'au début de la séance. Confiez le travail à une file, dont les propres reprises sont mieux espacées.

Le rappel est marqué avant d'être envoyé. Un processus tué entre les deux le perd : un membre n'est jamais rappelé deux
fois pour le même début, et dans ce cas rare, il ne l'est pas du tout.

## Un expéditeur

```php
namespace App\Session;

use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\SessionSchedulerBundle\Application\Contract\ReminderSender;
use Tilttek\SessionSchedulerBundle\Application\SessionReminder;

final readonly class QueuedReminders implements ReminderSender
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function send(SessionReminder $reminder): void
    {
        $this->bus->dispatch(new WriteReminder($reminder->session, $reminder->member, $reminder->startsAt));
    }
}
```

`WriteReminder` est un message de l'application. Son gestionnaire relit la séance avant d'écrire, puisque la séance
peut être annulée, ou une absence annoncée, pendant que le message attend :

```php
use Tilttek\SessionScheduler\Exception\ScheduleNotFound;
use Tilttek\SessionScheduler\SessionStatus;

try {
    $read = $reader->session($message->session, $message->member);   // Application\ScheduleReader
} catch (ScheduleNotFound) {
    return;   // the member left the series
}

if (
    SessionStatus::Planned !== $read->session->status
    || $read->session->startsAt != $message->startsAt
    || !$read->takesPart($message->member)
    || true === $read->reply($message->member)?->isAbsent()
) {
    return;
}
```

`SessionReminder` porte le membre, la campagne, la série, la séance, son début et sa fin dans le fuseau horaire de la
série, et `runs`, vrai pour qui la mène.
