<!-- phil-dev source-sha256=869c39fe0394e8a8dc4f1eeba107c0dd702ba500f3e6b4befa1476972e8ac5ca -->
# Points d'extension

Les interfaces et les services ci-dessous sont ceux sur lesquels une application s'appuie. Jusqu'à la 1.0, une version
mineure peut les changer, et le journal des modifications le dit.

## Qui regarde

Le bundle ne garde aucun compte : `ShelfAccess` répond pour la personne qui regarde.

```php
namespace App\Shelf;

use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\GameShelfBundle\Application\Contract\ShelfAccess;

final readonly class Access implements ShelfAccess
{
    public function __construct(
        private Security $security,
        private Blocks $blocks,
    ) {
    }

    public function member(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof Account ? 'member-'.$user->uuid : null;
    }

    public function opens(?string $viewer, string $owner): bool
    {
        return null === $viewer || !$this->blocks->between($viewer, $owner);
    }
}
```

`Account` et `Blocks` sont ceux de l'application. Un identifiant a de 1 à 128 lettres ASCII, chiffres, `_`, `.`, `:` ou
`-`, et commence par une lettre : une adresse courriel n'y entre pas, et un UUID a besoin d'un préfixe. Gardez-le pour
la vie du compte, et ne le donnez jamais à un autre : il est dans l'adresse d'une ludothèque montrée.

`opens()` est demandé avant de lire la ludothèque d'un autre membre. Répondre oui ne montre rien de plus que ce que ce
membre a choisi.

## Les noms des membres

```php
namespace App\Shelf;

use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;

final readonly class Members implements MemberDirectory
{
    public function __construct(
        private Accounts $accounts,
    ) {
    }

    public function names(?string $viewer, array $members): array
    {
        return $this->accounts->displayNamesFor($viewer, $members);
    }
}
```

`Accounts` est un service de l'application, qui donne par identifiant les noms que la personne qui regarde peut lire,
null étant un visiteur. Un membre laissé de côté se lit « Un membre ».

## Les jeux

```php
namespace App\Game;

use Tilttek\GameShelfBundle\Application\Contract\GameIndex;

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

`Games` est un service de l'application. Les deux méthodes donnent les titres par identifiant, et la recherche laisse de
côté les jeux que le catalogue cache. `tilttek/game-night-bundle` a une interface de la même forme : une seule classe
peut implémenter les deux.

## Les soirées de jeux

Avec `tilttek/game-night` installé, le bundle enregistre un adaptateur qui donne à une soirée les jeux des membres qui
ont accepté :

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    shelf_reader: Tilttek\GameShelfBundle\Infrastructure\Night\MemberShelves
```

Les deux bundles doivent connaître un membre par le même identifiant. Un autre service lit les mêmes jeux par
`NightGames::of()`. N'employez pas `GameShelves::bringable()` de la bibliothèque pour cela : elle suit la visibilité de
la ludothèque, pas le choix du membre pour les soirées.

## Les services

| Service | Ce qu'il fait |
|---|---|
| `Tilttek\GameShelf\GameShelves` | Ajoute et retire les exemplaires, les souhaits et les notes. |
| `Tilttek\GameShelfBundle\Application\Sharing` | Garde qui voit la ludothèque, la liste de souhaits et les jeux pour les soirées. |
| `Tilttek\GameShelfBundle\Application\CollectionImports` | Importe un fichier de collection, quand `catalog_store` est réglé. |
| `Tilttek\GameShelfBundle\Application\NightGames` | Les jeux que les membres peuvent apporter à une soirée. |
| `Tilttek\GameShelfBundle\Application\ShelfForgetter` | Retire la ludothèque d'un membre. |

`GameShelves` ne vérifie jamais qui demande : lisez la ludothèque d'un autre membre par `GameShelves::view()`, avec le
`Viewer` qui convient.

## Les événements

`CopyAdded`, `CopyRemoved`, `CopyOfferedForTrade`, `CopyWithdrawnFromTrade`, `GameWished` et `WishWithdrawn`, de
`Tilttek\GameShelf\Event`, passent par le répartiteur d'événements une fois la ludothèque écrite. Ils ne nomment que des
identifiants.

```php
namespace App\Trade;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Tilttek\GameShelf\Event\CopyOfferedForTrade;

#[AsEventListener]
final readonly class ListOfferedCopy
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(CopyOfferedForTrade $event): void
    {
        $this->bus->dispatch(new CopyOffered($event->member, $event->copy, $event->game));
    }
}
```

`CopyOffered` est un message de l'application. Un événement est distribué quelle que soit la visibilité de la
ludothèque : son gestionnaire vérifie que le membre la montre avant de le dire à quelqu'un. Une première importation
peut en envoyer des milliers : confiez le travail à une file, comme ci-dessus.

Un écouteur qui lance une exception est noté au journal comme une erreur, les événements suivants partent quand même, et
la page répond comme d'habitude, puisque la ludothèque est déjà gardée. Un événement perdu ainsi n'est pas renvoyé.

## Les gabarits

Les pages étendent `layout` et remplissent ses blocs `title` et `body`. Remplacez-en un de la façon habituelle de
Symfony :

```twig
{# templates/bundles/TilttekGameShelfBundle/_copy.html.twig #}
```

Les classes commencent par `tilttek-game-shelf`. La feuille de style du bundle, liée par `_nav.html.twig`, place
seulement les listes et les lignes de boutons ; le kit et l'application habillent les pages.
