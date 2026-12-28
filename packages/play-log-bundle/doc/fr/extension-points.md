<!-- phil-dev source-sha256=7f00daf6c42e8c3c3ed8948a21334f677ad70af4db7d92471389ed7a935ad4d6 -->
# Points d'extension

Les interfaces et les services ci-dessous sont ceux sur lesquels une application s'appuie. Avant la 1.0, une version
mineure peut les changer, et le journal des modifications le dit.

## Qui regarde

Le bundle ne garde aucun compte : `PlayerAccess` répond pour la personne qui regarde.

```php
namespace App\Play;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;

final readonly class PlayAccess implements PlayerAccess
{
    public function __construct(
        private Security $security,
        private Clubs $clubs,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }

    public function groups(string $member): array
    {
        return $this->clubs->namesOf($member);
    }
}
```

`Account` et `Clubs` sont ceux de l'application. Un identifiant compte de 1 à 128 lettres ASCII, chiffres, `_`, `.`,
`:` ou `-`, et commence par une lettre : une adresse courriel ne convient pas, et un UUID a besoin d'un préfixe.
Gardez-le toute la vie du compte, et ne le donnez jamais à un autre. `groups()` donne les noms par identifiant ; un
membre lit toutes les parties de ces groupes.

## Les noms des membres

```php
namespace App\Play;

use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;

final readonly class Players implements PlayerDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(array $members, string $viewer): array
    {
        return $this->accounts->displayNames($members, $viewer);
    }

    public function companions(string $member): array
    {
        return $this->accounts->friendsOf($member);
    }
}
```

`Accounts` est un service de l'application. Les deux méthodes donnent les noms par identifiant. `names()` omet qui n'a
pas de nom à montrer à la personne qui lit : un compte fermé, un membre qui l'a bloquée ou qu'elle a bloqué.
`companions()` remplit une liste de choix : quelques centaines de noms au plus, sans ceux qui ne veulent pas être
trouvés. Un membre absent de `names()` se lit « Un membre » dans une partie, et n'a pas de ligne dans les statistiques.

## La recherche des jeux

```php
namespace App\Game;

use Tilttek\PlayLogBundle\Application\Contract\GameIndex;

final readonly class GameSearch implements GameIndex
{
    public function __construct(
        private Games $games,
    ) {
    }

    public function titles(array $games): array
    {
        return $this->games->titlesOf($games);
    }

    public function search(string $text, int $limit): array
    {
        return $this->games->matching($text, $limit);
    }
}
```

`Games` est un service de l'application. Les deux méthodes donnent des titres par identifiant. Laissez hors de
`search()` les jeux que le catalogue cache : on ne peut pas noter de partie pour eux.

## L'accord donné d'avance

`Tilttek\PlayLog\Contract\PlayerConsent` dit si un membre a accepté d'être lié aux parties qu'un autre note dans un
groupe. Il reçoit ce groupe, ou null pour une partie sans groupe, et répond pour lui seulement. Il est consulté pour
chaque place pas encore confirmée, quand la partie est notée et à chaque correction, et pour toutes celles des autres
membres quand la partie passe à un autre groupe ; un refus l'emporte toujours sur lui.

## Les services

| Service | Ce qu'il fait |
|---|---|
| `Tilttek\PlayLog\PlayLog` | Note, corrige et supprime les parties, confirme et refuse les places, oublie un membre. |
| `Tilttek\PlayLog\PlayStatistics` | Les statistiques d'un membre ou d'un groupe. |
| `Tilttek\PlayLogBundle\Application\PlayReader` | Les parties telles qu'un membre peut les lire, une page à la fois. |

`PlayLog` vérifie qui a noté une partie, jamais qui la lit : donnez à un lecteur ce que `PlayReader` retourne.

## Les événements

`PlayRecorded`, `PlayCorrected`, `PlayDeleted`, `SeatLinked`, `SeatPending` et `SeatUnlinked`, de
`Tilttek\PlayLog\Event`, passent par le répartiteur d'événements une fois la partie écrite. Ils ne nomment que des
identifiants.

- `SeatPending` est le moment de dire à un membre que quelqu'un lui a donné une place, ou qu'un autre groupe lit une partie
  qu'il avait confirmée : le bundle n'envoie aucun message.
- `SeatLinked` et `SeatUnlinked` alimentent un journal d'activité. Une correction qui change seulement le jeu envoie
  `PlayCorrected` seul : relisez-y la partie, sinon le journal garde l'ancien jeu.

Un écouteur qui lance une exception est noté au journal comme une erreur, les événements suivants partent quand même, et
la page répond comme d'habitude, puisque la partie est déjà gardée. Un événement perdu ainsi n'est pas renvoyé : confiez
le travail lent ou fragile à une file.

## Les gabarits

Les pages étendent `layout` et remplissent son bloc `body`. Remplacez-en une à la façon habituelle de Symfony :

```twig
{# templates/bundles/TilttekPlayLogBundle/_facts.html.twig #}
```

Les classes commencent par `tilttek-play-log`. La feuille de style du bundle, liée par `_nav.html.twig`, ne fait que
disposer les listes, les tableaux et les lignes des joueurs ; le kit et l'application habillent les pages.
