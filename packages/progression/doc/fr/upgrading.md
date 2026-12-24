<!-- phil-dev source-sha256=c2d88bcef1712f8fb042b9140435a53ad627759e1ba12d22272c8a8e117e46ac -->
<!-- phil-dev source-sha256=0 -->
# Mise à niveau

## De la 0.5 à la 0.6

### Un magasin de séries marque un rappel comme donné

`Store\StreakStore` gagne une méthode, que `Progression::remind()` appelle après chaque avis à la place de `remind()` :

```php
public function markReminded(Reminder $read, int $unit): void;
```

Un magasin de l'application l'ajoute. Elle met la dernière unité annoncée à `$unit` sur le rappel de `$read->streak` et
de `$read->member`, seulement si ses minutes sont encore `$read->minutes`, et ne fait rien sinon : elle n'insère jamais
de rappel, pour que celui qui est coupé, changé ou effacé pendant que les membres sont avertis le reste. En SQL, une
seule instruction conditionnelle :

```sql
UPDATE app_streak_reminder SET last_unit = ? WHERE member = ? AND streak = ? AND minutes = ?;
```

Le magasin en mémoire et celui de `tilttek/progression-bundle` 0.6 l'ont : une application qui les emploie ne change
rien.
