<!-- phil-dev source-sha256=6a9edf90da0d921b2cee85801ce859ab8b674c7683de360a986cf60a2b33fb7d -->
# Régimes et sécurité

Pendant l'événement, l'équipe appelle les joueurs par le nom de leurs personnages. La cuisine doit savoir qui mange
quoi, et l'équipe de sécurité ce qu'il faut savoir pour aider un joueur en difficulté : une liste de soins donne à
chacun sa part, par nom de personnage, et personne d'autre ne lit ni l'une ni l'autre.

```php
$stewards = Stewards::of('passes')
    ->with('chef', Responsibility::Kitchen)
    ->with('medic', Responsibility::Safety)
    ->with('lead', Responsibility::Kitchen, Responsibility::Safety);

$roster = CareRoster::draw($stewards, $reader, Responsibility::Kitchen, $careNotes, $cast, 'fr-CA');

foreach ($roster->lines as $line) {
    // $line->name, $line->player, $line->note
}
```

- `Stewards` liste, par leur identifiant sur le site, les membres de l'équipe responsables de la cuisine ou de la
  sécurité, 100 au plus par jeu. `with()` remplace ce dont un membre répondait ; `without()` le retire.
- `CareRoster::draw()` refuse par `NotResponsible` un lecteur qui ne tient pas la responsabilité demandée, avant de lire
  la moindre note. La cuisine ne lit que les régimes, l'équipe de sécurité que les notes de sécurité.
- Les lignes sont triées par nom de personnage dans la collation de la langue donnée, `und` par défaut ; un personnage
  sans note pour cette responsabilité est laissé de côté. Une liste tient jusqu'à 5 000 personnages du jeu des
  responsables, chacun une fois.

## D'où viennent les notes

La bibliothèque ne garde aucun régime ni aucune note de sécurité, et un gabarit ne devrait déclarer aucun champ de ce
genre : ce sont des données de santé. Le site implémente `Contract\CareNotes` et lit, pour le joueur de chaque
personnage, sa `CareNote` dans son propre magasin chiffré — phil/participant-safety-info pour la sécurité,
phil/meal-planning pour les régimes — à chaque liste tirée. Une note fait 1 à 2 000 caractères.

Le lecteur est le membre que le site a authentifié : la bibliothèque se fie à l'identifiant qu'on lui donne, et décide
seulement de ce que ce membre lit.
