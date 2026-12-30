<!-- phil-dev source-sha256=bd7601c8f9e2e7be17167ed63a63fe446ca235860101aa4e79846163911e3d2d -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

## Qui peut regarder une table

Implémentez `Tilttek\DiceTowerBundle\Application\Contract\TableAccess` et nommez le service dans `table_access`. Il
répond pour le spectateur courant, à partir des membres et des tables de l'application :

```php
use Phil\Resource\ResourceReference;
use Symfony\Bundle\SecurityBundle\Security;
use Tilttek\DiceTowerBundle\Application\Contract\TableAccess;

final readonly class TableMembers implements TableAccess
{
    public function __construct(private Security $security, private Seats $seats)
    {
    }

    public function canWatch(ResourceReference $table): bool
    {
        $user = $this->security->getUser();

        return null !== $user && $this->seats->isSeated($user->getUserIdentifier(), $table->id);
    }
}
```

La surcouche, l'abonnement et la route des entrées manquées le consultent tous ; un spectateur qu'il refuse ne voit
rien et ne lit rien. Un abonnement donné plus tôt reste ouvert sur le hub : quand l'application cesse d'autoriser un
spectateur, elle appelle `DiceTower::renew($table)`, qui fait passer la table à un nouveau sujet
([La tour en PHP](tower.md)).

## Quand un spectateur perd l'accès

Implémentez `Tilttek\DiceTowerBundle\Application\Contract\TableDepartures` : il nomme les événements de l'application
qui retirent un accès, et les tables que chacun concerne. Le bundle les écoute et renouvelle le sujet de ces tables, une
fois chacune :

```php
use App\Event\SeatLeft;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;

final readonly class SeatDepartures implements TableDepartures
{
    public static function events(): array
    {
        return [SeatLeft::class];
    }

    public function tables(object $event): iterable
    {
        return $event instanceof SeatLeft ? [ResourceReference::of('table', $event->tableId)] : [];
    }
}
```

Un service qui l'implémente reçoit l'étiquette `tilttek_dice_tower.departures`. Celui qui ne nomme aucun événement, ou
une classe qui n'existe pas, arrête la compilation du conteneur. Émettez l'événement une fois l'accès retiré : les pages
demandent aussitôt le nouveau sujet, et `TableAccess` répond pour elles à ce moment. Un renouvellement qui échoue lève
son erreur chez le code qui a émis l'événement. Un accès qui expire seul n'émet rien : appelez `DiceTower::renew()` à
son terme.

## Relais vers d'autres canaux

Implémentez `Tilttek\DiceTowerBundle\Application\Contract\TowerRelay` : chaque service qui l'implémente reçoit
l'étiquette `tilttek_dice_tower.relay` et reçoit chaque nouvelle entrée. Un relais vers un canal de clavardage — le
canal Discord de la table, par exemple — est un adaptateur qui est un paquet à part, lequel apporte le client de ce
service ; ce paquet-ci n'en a besoin d'aucun.

```php
use Tilttek\DiceTowerBundle\Application\Contract\TowerRelay;
use Tilttek\DiceTowerBundle\Application\TowerEntry;

final readonly class ChannelRelay implements TowerRelay
{
    public function relay(TowerEntry $entry): void
    {
        // Find the channel of $entry->table, and post the totals of $entry->results.
    }
}
```

Avec `message_bus`, les relais sont joints par ce bus : le message, `RelayDrop`, ne porte que la table et la position,
et son *handler* lit l'entrée dans le journal. Routez-le vers un transport asynchrone pour qu'un canal lent ne retarde
jamais un jet. Un relais qui échoue est journalisé et les autres reçoivent quand même l'entrée.

## Éditeurs

`TowerPublisher` pousse chaque nouvelle entrée aux spectateurs, et dit aux spectateurs d'un sujet renouvelé, par
`renewed()`, de s'abonner de nouveau. L'éditeur du bundle pousse vers un hub Mercure ; faites de l'interface un alias
d'un service à vous pour pousser ailleurs :

```yaml
services:
    Tilttek\DiceTowerBundle\Application\Contract\TowerPublisher: '@App\Dice\SocketPublisher'
```

## Gabarits

Remplacez les gabarits comme pour tout bundle, sous `templates/bundles/TilttekDiceTowerBundle/` :

| Gabarit | Ce qu'il dessine |
|---|---|
| `overlay.html.twig` | La carte, sa liste, la tour vide et la ligne d'état, avec les valeurs du contrôleur |
| `_entry.html.twig` | Une entrée |

Un remplacement garde les mots de chaque dé et les valeurs du contrôleur. Celui d'`overlay.html.twig` écrit `faces` et
`names` avec `JSON_FORCE_OBJECT` : une liste vide arrête le contrôleur. Il nomme les composants du kit par
`dice_tower_kit()`, afin de suivre le sous-répertoire de l'application. Le contrôleur écrit une nouvelle entrée comme
le fait `_entry.html.twig` : le remplacement de l'entrée change aussi le `item()` du contrôleur.

## Traductions

Les mots sont dans le domaine `tilttek_dice_tower`, en anglais et en français ; ajoutez un fichier
`translations/tilttek_dice_tower.<locale>.yaml` pour une autre langue, avec les clés des fichiers du bundle. Les
libellés des faces et les textes des jets passent par le traducteur de `TilttekDiceBundle`.
