<!-- phil-dev source-sha256=38a314d93c4d0b94384cb6d577e8a363e89e526a2ff030b8e498c9dc6801c595 -->
# Ouvrir les cases

## Ouvrir une fois

```php
$opened = $advent->open($calendar, $member, 3);
```

`open()` répond un `OpenedBox` : l'`Opening` enregistrée — le calendrier, le membre, le jour, le moment et la surprise
—, la `Surprise` que la case contenait, et `first`, vrai quand cet appel a ouvert la case.

- Une case déjà ouverte répond sa première ouverture, avec `first` faux, quel que soit le moment : même après la
  fermeture du calendrier, un membre voit ce que contenait sa case. La surprise est gardée avec l'ouverture :
  un calendrier modifié ou reprogrammé ne montre jamais sa nouvelle surprise par une ancienne ouverture. Une ouverture
  gardée avant la 0.3, sans sa surprise, reste `Locked` jusqu'au début de la fenêtre courante de la case, et `open()`
  lève `BoxNotOpenable` d'ici là. Elle montre ensuite la surprise actuelle du calendrier, qui peut différer de celle que
  le membre a reçue.
- Une case jamais ouverte s'ouvre quand sa fenêtre contient le moment de l'horloge. Avant son jour, `open()` lève
  `BoxNotOpenable` avec le moment où elle s'ouvre ; après sa fenêtre, `BoxNotOpenable` avec le moment où elle s'est
  fermée.
- Un jour dont le calendrier n'a pas de case lève `InvalidCalendar` avant que le magasin soit lu.

Le garde-fou est le `add()` du magasin, qui garde une seule ouverture par calendrier, membre et jour. Quand deux
requêtes ouvrent la même case en même temps, l'une garde son ouverture ; l'autre la trouve en place et la répond, avec
`first` faux.

## Accorder la surprise

Chaque première ouverture envoie `Event\BoxOpened` avec l'identifiant du calendrier, le membre, le jour,
la surprise et le moment. L'écouteur de l'application accorde la surprise : il crédite les points, décerne l'insigne,
révèle le contenu ou tire un code dans la réserve.

```php
#[AsEventListener]
public function __invoke(BoxOpened $event): void
{
    match ($event->surprise->kind) {
        SurpriseKind::Points => $this->ledger->credit($event->member, $event->surprise->quantity, $event->idempotencyKey()),
        SurpriseKind::Badge => $this->badges->award($event->member, $event->surprise->reference),
        SurpriseKind::Content => $this->unlocks->unlock($event->member, ResourceReference::fromString($event->surprise->reference)),
        SurpriseKind::Code => $this->codes->handOut($event->member, $event->surprise->reference),
    };
}
```

`idempotencyKey()` — `advent:<calendar>:<member>:<day>` — permet à un registre de refuser un second crédit quand un
écouteur est relancé. L'événement ne porte que des références ; un écouteur qui confie le travail à une file de messages
les envoie telles quelles.

L'événement est envoyé au moins une fois. Le magasin garde chaque ouverture non remise jusqu'à ce que son `BoxOpened`
soit envoyé sans exception. Quand un écouteur lève une exception, l'ouverture reste non remise, les autres ouvertures
non remises du membre dans le calendrier sont annoncées quand même, et la première exception est relancée à la fin. Le
prochain `open()` du calendrier par le membre — la même case ou une autre — l'annonce de nouveau, et
`$advent->deliver($calendar, $member)` reprend sans rien ouvrir, en renvoyant combien d'ouvertures il a réglées.
L'ouverture d'un jour que le calendrier ne contient plus est annoncée avec la surprise qu'elle a gardée ; celle gardée
sans sa surprise attend son jour et la fenêtre courante de la case. Comme une ouverture peut ainsi être annoncée deux
fois, un écouteur est idempotent : il accorde une seule fois par `idempotencyKey()`.

## Les cases qu'un membre voit

```php
foreach ($advent->boxes($calendar, $member) as $box) {
    $box->day; $box->date; $box->state; $box->window;
    $box->surprise;  // only when opened
    $box->openedAt;  // only when opened
}
```

`boxes()` répond chaque case par jour ; `box()` en répond une. Un `BoxState` est :

| État | Quand |
|---|---|
| `Locked` | Son jour n'est pas venu |
| `Openable` | Sa fenêtre contient le moment ; `isOpenable()` est vrai |
| `Opened` | Le membre l'a ouverte : sa surprise et son moment sont montrés |
| `Missed` | Sa fenêtre a pris fin avant que le membre l'ouvre |

Une case non ouverte ne porte jamais sa surprise, de sorte qu'une page ne peut pas révéler ce que réservent les jours à
venir.

## Célébrer une ouverture

L'ouverture d'une case est un moment qui mérite d'être souligné. La bibliothèque laisse la célébration à l'application :
un écouteur de `BoxOpened`, ou la page qui reçoit `first` vrai, lance l'animation qu'offre le kit d'interface du site —
confettis, feux d'artifice — et respecte le choix de mouvement réduit du membre. La bibliothèque n'ajoute ni animation
ni son.

## Effacement

`$advent->erase($member)` supprime les ouvertures du membre dans tous les calendriers et répond combien il y en avait.
Ce que l'écouteur a accordé vit dans l'application, qui l'efface avec le reste des données du membre.
