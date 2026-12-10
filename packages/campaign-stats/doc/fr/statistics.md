<!-- phil-dev source-sha256=5f67b77da07a6db105d3c409c1f1828ce4542bdf7a73abcb61e92d5b3c8754c6 -->
# Statistiques

## Lire la campagne

Les statistiques ne gardent rien. Chaque fois qu'on les demande, `CampaignStatistics` lit la campagne dans sa
`Contract\CampaignSource`, qui fournit trois sortes d'éléments sur une période, ou sur toute la vie de la campagne quand
la période est nulle :

- **les séances** — `Session::held()` avec sa date, sa durée en minutes quand elle a été notée (1 à 1 440, nulle
  quand elle est inconnue) et les joueurs présents (100 au plus, chacun une fois) ; ou `Session::cancelled()`, avec sa
  date seule ;
- **les étapes** — un `Milestone` d'un `MilestoneKind` : `Level` pour un niveau atteint par un personnage, `Story` pour
  une étape de l'histoire, `Highlight` pour un moment marquant noté par le meneur ; avec un libellé d'une ligne, sa
  date et, quand on la connaît, sa séance ;
- **les lancers** — un `Roll` : le joueur, les faces du dé (2 à 1 000) et son résultat naturel.

La source filtre selon la période, les deux bornes comprises (`Period::between()`), et fournit dans n'importe quel
ordre. Les identifiants — campagnes, séances, joueurs — sont ceux de l'application, 1 à 128 caractères ASCII
imprimables sans espace : un UUID, un ULID, un nombre ou un slug.

## Le bilan

`summary($campaign, $period)` rend un `CampaignSummary` :

| Champ ou méthode | Contenu |
|---|---|
| `held`, `cancelled` | Les séances tenues et annulées. Une séance que la source fournit deux fois — le planificateur et le journal des parties peuvent tous deux la connaître — compte une fois, telle que fournie la première. |
| `minutes`, `withoutLength` | Les minutes des séances tenues dont la durée est connue, et combien de séances tenues n'en ont pas. |
| `averageMinutes()` | La durée moyenne des séances chronométrées, en minutes entières ; nulle quand aucune ne l'est. |
| `firstSession`, `lastSession` | Les dates de la première et de la dernière séance tenue. |
| `attendance` | Une `Attendance` pour chaque joueur venu : `attended` sur `held`, et `rate()` de 0 à 1. Le plus de séances d'abord, puis par identifiant dans l'ordre des octets. |
| `attendanceOf($player)` | La présence d'un joueur, ou nulle s'il n'est jamais venu. |
| `milestones`, `milestonesOf($kind)` | Les étapes dans l'ordre où elles ont été atteintes ; à la même date, dans l'ordre où la source les a fournies. |
| `dice` | Les lancers de toute la table, en `DiceSummary`. |
| `truncated` | Si une source contenait plus que ce que les statistiques ont lu : les chiffres ne couvrent alors qu'une partie de la période. |

## Bornes

Au plus `CampaignStatistics::MAX_READ`, 10 000, éléments sont lus de chaque source pour un résultat ; le constructeur
accepte une borne plus basse. Le `truncated` du bilan dit quand une source en avait davantage. Demandez une période
plus courte pour couvrir le reste.

## Les dés

`DiceSummary` additionne les lancers par sorte de dé, le moins de faces d'abord. Chaque `DieTally` contient les
lancers, leur total, combien sont tombés sur la plus haute face et sur 1, `average()` et `expectedAverage()`, la
moyenne d'un dé équilibré.

Le bilan additionne les dés de toute la table, jamais ceux d'un seul joueur. `luckOf($campaign, $viewer, $player)`
donne à un joueur ses propres dés et lance `PrivateLuck` quand celui qui regarde est quelqu'un d'autre : la chance d'un
joueur devient un chiffre dont la table se moque, alors elle reste à ce joueur.

## Ce que les statistiques laissent de côté

Aucun chiffre ne classe les morts des personnages, et aucun ne compare la chance des joueurs. Une application qui
compte les morts dans sa propre histoire les garde comme étapes `Story`, avec le libellé choisi par la table.
