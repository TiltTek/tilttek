<!-- phil-dev source-sha256=fc493e311188724fa53e86818f04edf660a85e8f36c1c2071b68bee7d01f624e -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/play-log-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `TilttekPlayLogBundle` et sa configuration `tilttek_play_log` : le gestionnaire d'entités, les services de
  l'application, la mise en page et le kit de composants.
- `DbalPlayStore`, le stockage de `tilttek/play-log` sur Doctrine : les parties, leurs places et les refus, chaque
  partie écrite en entier à sa version.
- Les pages où un membre note une partie, la corrige, change son jeu et la supprime ; un formulaire envoyé deux fois
  note une seule partie.
- Les places à confirmer et celles qu'on a refusées, avec la levée des refus.
- Les parties d'un membre et de ses groupes, par période, et les statistiques des deux.
- Les parties d'un membre en CSV et en JSON.
- Les ports `PlayerAccess`, `PlayerDirectory`, `GameIndex` et `PlayCatalog`.
- Les événements de `tilttek/play-log`, distribués par le répartiteur d'événements de l'application.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`.
- Les textes des pages en anglais et en français.
