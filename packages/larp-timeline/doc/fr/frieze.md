<!-- phil-dev source-sha256=32f4f928d9ed6feacc3541329e54982a2a8faa3951d7e47838449c1e46d9e414 -->
# La frise

`Layout::of($timeline, $from, $to)` place en rangées les entrées qui peuvent couvrir un jour de la fenêtre, pour une
frise en HTML et CSS maison :

```php
$layout = Layout::of($timeline, $calendar->day(1400, 1, 1), $calendar->day(1499, 12, 30));

foreach ($layout->placements as $placement) {
    // $placement->row, $placement->first, $placement->last, and the flags of its edges
}
```

Chaque entrée prend la plus basse rangée libre à son premier jour, pour que deux entrées d'une rangée ne partagent
jamais un jour, et la disposition prend aussi peu de rangées que le jour le plus chargé en demande. Deux tas — les
rangées occupées par leur dernier jour, les rangées libres — la tiennent en O(n log n). `rows` est le nombre de rangées
prises.

Un `Placement` donne les jours de l'entrée dans la fenêtre, et quatre drapeaux :

| Drapeau | Vrai quand |
|---|---|
| `continuesBefore` | L'entrée peut commencer avant la fenêtre : son début est antérieur, ouvert ou inconnu. |
| `continuesAfter` | L'entrée peut finir après la fenêtre : sa fin est postérieure, ouverte ou inconnue. |
| `blurredStart` | Le début est approximatif, incertain, moins précis qu'un jour, ou inconnu. |
| `blurredEnd` | La fin est approximative, incertaine, moins précise qu'un jour, ou inconnue. |

Un gabarit dessine un bord coupé pour les deux premiers et un bord estompé pour les deux derniers ; il dit un bord flou
autrement que par la seule couleur, en mots ou par un motif.
