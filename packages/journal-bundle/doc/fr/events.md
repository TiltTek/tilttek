<!-- phil-dev source-sha256=def984c0ec8dcfb1e398bf79f50cb1e2d5c0d9aabe70a73319dc0a68fadb30d6 -->
# Événements

`Journal` annonce chaque fait à son observateur une fois qu'il est gardé. L'observateur du bundle,
`DispatchingObserver`, remet chaque événement tel quel au répartiteur d'événements de l'application ; sans répartiteur,
les événements ne vont nulle part.

| Événement | Quand | Porte |
|---|---|---|
| `Tilttek\Journal\Event\EntryDrafted` | Une entrée a été rédigée en brouillon, à la main ou assemblée d'après une séance. | l'entrée, le journal |
| `Tilttek\Journal\Event\EntryChanged` | Son titre, son public, son sujet ou ses blocs ont changé, ou un bloc a été accepté. | l'entrée, le journal |
| `Tilttek\Journal\Event\EntryPublished` | Une entrée a été publiée. | l'entrée, le journal, le genre, l'auteur |
| `Tilttek\Journal\Event\EntryWithdrawn` | Une entrée publiée est redevenue un brouillon. | l'entrée, le journal |
| `Tilttek\Journal\Event\EntryRemoved` | Une entrée a été effacée, par `Journal::remove()` ou avec son auteur. | l'entrée, le journal |

Un écouteur nomme la classe de l'événement :

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Tilttek\Journal\Event\EntryPublished;
use Tilttek\Journal\Genre;

#[AsEventListener]
final readonly class RewardTheWriter
{
    public function __invoke(EntryPublished $published): void
    {
        if (Genre::Session === $published->genre) {
            // Reward $published->author for the summary of the session.
        }
    }
}
```

Aucun événement ne porte un titre ou un texte. Un écouteur qui envoie un message de Messenger n'envoie que les
identifiants, et le *handler* relit l'entrée.
