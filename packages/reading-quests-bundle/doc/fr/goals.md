<!-- phil-dev source-sha256=f479113db8e2e75a5387d33ff24059d569eb59f12b69586bee18bf8e594d00a3 -->
# Objectifs annuels

`Tilttek\ReadingQuestsBundle\Application\ReaderGoals` garde l'objectif de chaque lecteur pour une année civile et lit où
il en est.

```php
$goals->setBooks('member:44', 2026, 12);        // finish 12 books in 2026
$goals->setAmount('member:44', 2027, 3000);     // read 3 000 pages, or minutes, in 2027

$progress = $goals->progress('member:44', 2026);
$progress?->done;        // books finished so far
$progress?->remaining(); // what is left
$progress?->percent();   // 0 to 100
$progress?->ahead();     // ahead of an even pace through the year; negative when behind
```

## Un objectif par année

Un lecteur a au plus un objectif par année. Le fixer de nouveau le remplace : la progression est relue dans le journal,
si bien qu'une cible relevée ou abaissée en cours d'année ne fait rien perdre. `remove()` l'enlève ; `goal()` le donne,
null quand il n'y en a pas, et `progress()` est alors null aussi.

## Ce qui est compté

Un objectif de livres compte les activités `book.finished` de l'année ; un objectif de quantité additionne les
activités `book.read`, quelle que soit leur unité : un site qui passe des minutes aux pages en cours d'année
additionne les deux dans les objectifs de cette année-là. L'année court du 1er janvier au
1er janvier dans le fuseau horaire de la configuration.

Le rythme est celui du lecteur seul : rien ne compare les lecteurs, et aucun classement n'est construit.
