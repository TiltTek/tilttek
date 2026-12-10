<!-- phil-dev source-sha256=2efdc43a84e108858da153cbee220f393b2abb80daed11bc27ebffa6fa9ab954 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/campaign-stats` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Session`, `SessionOutcome`, `Milestone`, `MilestoneKind`, `Roll` et `Period` : ce qu'une campagne enregistre —
  séances tenues avec leur durée et leurs joueurs, ou annulées ; niveaux, étapes de l'histoire et moments marquants ;
  dés lancés — borné et vérifié.
- `Contract\CampaignSource` : le port où les statistiques lisent une campagne, pour ne rien stocker deux fois ;
  `Store\InMemoryCampaignSource` pour les tests et les exemples.
- `CampaignStatistics`, `CampaignSummary` et `Attendance` : le bilan d'une campagne calculé à la demande — séances
  tenues et annulées, une séance donnée deux fois comptée une fois, minutes jouées et durée moyenne, première et
  dernière séances, présence par joueur, étapes dans leur ordre, dés de la table ; au plus 10 000 éléments lus de
  chaque source, `truncated` quand il y en avait davantage ; une cible de fuzz.
- `DiceSummary` et `DieTally` : lancers additionnés par sorte de dé, moyenne à côté de celle d'un dé équilibré, plus
  hautes et plus basses faces ; `luckOf()` montre à un joueur sa propre chance, et à personne d'autre.
- `Exception\CampaignStatsExceptionInterface`, `Exception\InvalidCampaignStats` et `Exception\PrivateLuck`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
