<!-- phil-dev source-sha256=b11e4c759dd7c2b28dc4b63fea9abe39af02bd06eb6619b184422fd676f3b959 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/legacy-campaign` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-26

### Ajouté

- `Element` et `ElementStatus` : ce qu'une campagne à héritage change pour de bon, dans sa boîte ou en jeu dès le
  début.
- `Sticker` : une marque permanente sur un élément, gardée même une fois l'élément détruit.
- `Occasion` : la date, le membre, la séance et la note d'un changement, et la séance où un changement oublié aurait dû
  arriver.
- `Condition` et `ConditionKind` : ce qui ouvre une enveloppe — un élément débloqué, détruit ou marqué, une semaine du
  calendrier atteinte, tous ou l'un de plusieurs, trois niveaux au plus, ou la main du meneur.
- `Envelope` : un libellé, une condition, un texte caché et les éléments qu'elle débloque.
- Le contenu d'une enveloppe accepte les sauts de ligne d'un navigateur : un `"\r\n"` est gardé comme `"\n"`.
- `ChangeKind` et `PermanentChange` : une ligne du journal, numérotée à partir de 1, datée, avec sa cause.
- `LegacyCampaign` : ajouter des éléments et des enveloppes ; débloquer, détruire et marquer des éléments ; ouvrir des
  enveloppes à la main ; chaque enveloppe dont un changement remplit la condition ouverte avec ce qu'elle débloque, en
  cascade, ajoutée d'un seul coup.
- `LegacyCampaign::startNextWeek()` : un calendrier de campagne, avancé d'une semaine à la fois, 1 000 au plus, dont
  l'état, la feuille et le journal donnent la semaine.
- `CampaignState` : la campagne rejouée depuis son journal.
- `Perspective`, `Sheet`, `SheetElement` et `EnvelopeView` : la campagne d'un coup d'œil, les joueurs ne voyant que ce
  que la table a vu et le dessus des enveloppes encore scellées ; `export()`, sa feuille et son journal pour
  `json_encode()`.
- `CampaignExport` et `LegacyCampaign::restore()` : une campagne ramenée de l'export de son meneur, son journal d'abord
  rejoué sous les règles du jeu ; `Condition::fromArray()`.
- `Contract\LegacyCampaignStoreInterface`, qui n'écrase jamais un identifiant, dont `append()` suit le dernier
  changement gardé et dont `restore()` garde une campagne tout ou rien, et `Store\InMemoryLegacyCampaignStore`.
- `Exception\LegacyCampaignExceptionInterface`, `Exception\InvalidLegacyCampaign`, `Exception\LegacyConflict`,
  `Exception\ElementNotFound` et `Exception\EnvelopeNotFound`.
- Deux cibles de fuzz, `campaign` et `export`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
