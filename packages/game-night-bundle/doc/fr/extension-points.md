<!-- phil-dev source-sha256=bf39ca059504be1088657dd8d4be829517b8ca018466696890ac3ead5604d06a -->
# Points d'extension

Les interfaces et les services ci-dessous sont ceux sur lesquels une application s'appuie. Avant la 1.0, une version
mineure peut les changer, et le journal des modifications le dit.

## Qui regarde

Le bundle ne garde aucun compte : `NightAccess` répond pour la personne qui regarde.

```php
namespace App\Night;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\GameNightBundle\Application\Contract\NightAccess;

final readonly class Access implements NightAccess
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

    public function plans(string $member): bool
    {
        return $this->security->isGranted('ROLE_HOST');
    }

    public function manages(string $member): bool
    {
        return $this->security->isGranted('ROLE_ADMIN');
    }
}
```

`Account` est celui de l'application. Un identifiant compte de 1 à 128 lettres ASCII, chiffres, `_`, `.`, `:` ou `-`, et
commence par une lettre : une adresse courriel ne convient pas, et un UUID a besoin d'un préfixe. Gardez-le toute la vie
du compte, et ne le donnez jamais à un autre. `plans()` et `manages()` sont demandés pour le membre qui regarde.

## Les noms des membres

```php
namespace App\Night;

use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;

final readonly class Members implements MemberDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(array $members, string $viewer): array
    {
        return $this->accounts->displayNames($members, for: $viewer);
    }

    public function hosts(): array
    {
        return $this->accounts->hosts();
    }
}
```

`Accounts` est un service de l'application. Les deux méthodes donnent des noms par identifiant. `hosts()` remplit une
liste de choix : quelques centaines de noms au plus.

`names()` reçoit aussi le membre qui lit la page : omettez un compte fermé, un membre que cette personne a bloqué et un
membre qui l'a bloquée. Un membre omis se lit « Un membre ». La page de qui anime la soirée demande de la même façon :
nommez-y tout le monde quand vos animateurs doivent savoir qui vient.

## Les lieux

`VenueDirectory` remplace l'option `venues` quand l'application garde elle-même ses lieux. `names()` donne les noms des
lieux demandés, y compris ceux qui ne servent plus ; `open()` donne ceux où une soirée peut être prévue.

## Les jeux

| Interface | Ce qu'elle donne |
|---|---|
| `Tilttek\GameNightBundle\Application\Contract\GameIndex` | Les titres des jeux, et une recherche par titre qui omet les jeux que le catalogue cache. |
| `Tilttek\GameNightBundle\Application\Contract\ClubLibrary` | Les jeux que le club ou la boutique garde, les 500 premiers lus. |
| `Tilttek\GameNight\Contract\ShelfReader` | Les jeux que les membres peuvent apporter. La documentation de `tilttek/game-shelf` montre un adaptateur. |
| `Tilttek\GameNight\Contract\PlayJournal` | Elle garde les parties jouées, une par `PlayedGame::$id` : sans ce contrôle, un formulaire envoyé deux fois en note deux. La documentation de `tilttek/play-log` montre un adaptateur. |

```php
namespace App\Game;

use Tilttek\GameNightBundle\Application\Contract\GameIndex;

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

`Games` est un service de l'application. Les deux méthodes donnent des titres par identifiant.

## Les services

| Service | Ce qu'il fait |
|---|---|
| `Tilttek\GameNight\GameNights` | Prévoit, publie et annule les soirées, change leurs tables, leurs inscriptions et leurs votes. |
| `Tilttek\GameNight\Choice\GameChooser` | Suggère les jeux. |
| `Tilttek\GameNight\NightPlays` | Envoie les parties jouées au carnet, quand `play_journal` en nomme un. |
| `Tilttek\GameNightBundle\Application\NightReader` | Les soirées telles qu'un membre peut les lire, une page à la fois. |
| `Tilttek\GameNightBundle\Application\Contract\NightCatalog` | Les soirées d'une requête, une page à la fois, et le retrait d'une soirée. |
| `Tilttek\GameNightBundle\Application\NightForgetter` | Retire un membre de toutes les soirées. |

`GameNights` ne vérifie jamais qui demande : donnez à un lecteur ce que `NightReader` retourne, et vérifiez
`NightReader::run()` avant un changement réservé à un animateur.

## Les événements

`NightPublished`, `NightFull`, `NightCancelled` et `SeatOffered`, de `Tilttek\GameNight\Event`, passent par le
répartiteur d'événements une fois la soirée écrite. Ils ne nomment que des identifiants, et aucun n'est répété.

```php
namespace App\Night;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\GameNight\Event\SeatOffered;

#[AsEventListener]
final readonly class TellOfferedPlace
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SeatOffered $event): void
    {
        $this->bus->dispatch(new PlaceOffered($event->night, $event->member));
    }
}
```

`PlaceOffered` est un message de l'application, dont le gestionnaire écrit au membre : le bundle n'envoie rien lui-même.
Un écouteur qui lance une exception est noté au journal comme une erreur, les événements suivants partent quand même, et
la page répond comme d'habitude, puisque la soirée est déjà gardée. Un événement perdu ainsi n'est pas renvoyé : confiez
le travail à une file, comme ci-dessus.

## Les gabarits

Les pages étendent `layout` et remplissent ses blocs `title` et `body`. Remplacez-en une à la façon habituelle de
Symfony :

```twig
{# templates/bundles/TilttekGameNightBundle/_facts.html.twig #}
```

Les classes commencent par `tilttek-game-night`. La feuille de style du bundle, liée par `_nav.html.twig`, ne fait que
disposer les listes et les lignes de boutons ; le kit et l'application habillent les pages.
