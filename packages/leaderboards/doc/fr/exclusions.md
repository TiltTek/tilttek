<!-- phil-dev source-sha256=e699dff4221529dc01b41e35641d844102880d3450e76b27ad4ed23444226bc3 -->
# Exclusions

Un membre dont les gains sont irréguliers (des parties enregistrées deux fois, des points achetés, un compte partagé)
est tenu à l'écart d'un classement, ou de tous, pour un temps, sans effacer son activité :

```php
$leaderboards->exclude($member, 'Parties enregistrées deux fois', new DateTimeImmutable('2026-11-30'), 'games-month');
$leaderboards->exclude($member, 'Compte partagé', new DateTimeImmutable('2026-12-31'));          // tous les classements
$leaderboards->exclude($member, 'Points achetés', $until, 'weekly-xp', from: $startOfTheWeek);   // depuis un moment passé
```

Une `Exclusion` garde le membre, le classement (aucun pour tous les classements), son début, inclus, sa fin, exclue, le
motif, jusqu'à 500 caractères, et le moment où elle a été consignée. C'est le journal de la décision : le motif est
gardé, jamais montré aux autres membres, et le membre le lit avec son exportation.

## Ce qu'elle change

Chaque période du classement que l'exclusion chevauche laisse le membre de côté, les autres remontant :

- les classements : la ligne du membre n'est pas parmi les premières, les membres après lui gagnent une place, et le
  nombre de membres classés l'omet ; `rank()` retourne null pour lui, même pour lui-même ;
- les titres : le membre ne détient aucun de ceux du classement, et un titre de meneur va à qui est premier sans lui ;
- les équipes : son score ne s'ajoute pas à celui de son équipe ;
- les instantanés : celui pris à la fin de la période le laisse de côté ; celui pris avant que l'exclusion soit
  consignée se lit sans lui, chaque ligne après la sienne gagnant un rang, celles qui partageaient son rang le gardant.

Un classement depuis toujours, ou sur une fenêtre glissante, n'a pas de période bornée : il laisse le membre de côté
tant que l'exclusion est en vigueur. L'activité et les scores du membre restent, et comptent de nouveau pour les
périodes que l'exclusion ne chevauche pas. Les ligues ne lisent les exclusions que si `Leagues` reçoit aussi
l'`ExclusionStore` — `league_exclusions` dans le bundle — : un membre exclu pour un temps qui chevauche une semaine
n'entre dans aucune de ses divisions, et celui qui y était entré n'est ni déplacé ni compté à son règlement
([Ligues](leagues.md#exclusions)). Sans lui, par défaut, l'application tient un membre exclu à l'écart d'une ligue par
ses propres moyens.

## La lever

```php
$leaderboards->lift($member, 'games-month'); // les exclusions de ce classement seulement
$leaderboards->lift($member);                // toutes
$leaderboards->exclusions($member);          // le journal, levées ou non
```

Lever annule une exclusion pas encore levée, passée, en cours ou à venir : elle ne laisse plus le membre de côté nulle
part, comme si elle n'avait jamais été décidée, et reste au journal avec le moment où elle a été levée. Pour en
raccourcir une, levez-la et excluez de nouveau jusqu'à la nouvelle fin.

Les exclusions demandent un `ExclusionStore` donné à `Leaderboards` : sans lui, `exclude()` est refusé avec
`InvalidLeaderboard`, et personne n'est jamais laissé de côté.
