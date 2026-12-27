<!-- phil-dev source-sha256=950cb8af2d540f4a8d0963d60b569edc0fde389e93541b32eba675482136186b -->
# Points d'extension

Les interfaces et les services ci-dessous sont ceux sur lesquels une application s'appuie. Avant la 1.0, une version
mineure peut les changer, et le journal des modifications le dit.

## Qui regarde

```php
namespace App\Contest;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;

final readonly class Access implements ContestAccess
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

    public function organizes(string $member, string $contest): bool
    {
        return $this->security->isGranted('ROLE_CONTESTS');
    }

    public function creates(string $member): bool
    {
        return $this->security->isGranted('ROLE_CONTESTS');
    }
}
```

Un identifiant a de 1 à 64 lettres ASCII, chiffres, « . », « _ » ou « - », et commence par une lettre ou un chiffre.

## Qui peut être nommé

`ContestantDirectory` donne les noms, les membres avec qui s'inscrire, et ceux qui peuvent juger un concours. Être
nommé dans un groupe prend une des inscriptions permises à une personne : proposez des amis, ou des membres qui ont
accepté. Chacun peut quitter un groupe à la page du concours.

## Les badges

```php
namespace App\Contest;

use Tilttek\CosplayContestBundle\Application\Badge;
use Tilttek\CosplayContestBundle\Application\Contract\BadgeReader;

final readonly class Badges implements BadgeReader
{
    public function __construct(
        private Tickets $tickets,
    ) {
    }

    public function read(string $contest, string $code): ?Badge
    {
        $ticket = $this->tickets->ofSignedCode($code);

        return null === $ticket ? null : new Badge($ticket->id, $ticket->member);
    }
}
```

Les codes sont signés ou tirés au hasard, pour que personne n'en devine un, et les essais sont limités dans `read()`.
L'identifiant du badge reste le même quand son code est réimprimé.

## La musique

`MusicLibrary` garde les fichiers de 20 Mo au plus, dans un format audio, et donne une nouvelle référence pour chacun.
Le bundle appelle `forget()` quand une inscription est refusée, retirée, effacée ou reçoit un autre fichier, et quand
son concours est supprimé.

## Les services

| Service | Ce qu'il fait |
|---|---|
| `Registry` | Inscrit, corrige et retire ; ouvre, règle et supprime les concours. |
| `Stage` | Tire, change et publie l'ordre de passage. |
| `JuryRoom` | Nomme les juges, garde leurs notes et donne le classement. |
| `PublicPoll` | Reçoit et compte les votes. |
| `Ceremony` | Montre, annonce et reprend les prix. |
| `ShowStore` | Lit un concours en entier, comme un `Show`. |

Ils vérifient les règles du concours, pas qui demande : vérifiez-le avant de les appeler. Un refus est un
`ContestRefused`, dont la `reason` est un mot que les pages traduisent ; un concours inconnu est un `ContestNotFound`.

## Les événements

| Événement | Quand |
|---|---|
| `EntryRegistered` | Une inscription est retenue ou en attente : lisez son état. |
| `EntryPromoted` | Une inscription en attente reçoit une place : prévenez ses participants. |
| `EntryWithdrawn` | Une inscription quitte le concours. |
| `RunningOrderPublished` | L'ordre de passage est publié. |
| `AwardsAnnounced` | Les prix sont annoncés. |

Ils partent une fois le changement gardé. Un écouteur qui échoue n'annule rien : son erreur va au journal, et le membre
reçoit la réponse habituelle. Quand votre application appelle un service dans sa propre transaction, les événements
partent avant sa validation.

## Les gabarits

Remplacez-en un dans `templates/bundles/TilttekCosplayContestBundle/`. Les textes sont dans le domaine
`tilttek_cosplay_contest`.
