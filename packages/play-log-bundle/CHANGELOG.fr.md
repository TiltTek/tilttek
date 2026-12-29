<!-- phil-dev source-sha256=531cb2b85db9dfbd6373647a708490519cc8b7790218b866960c041adc8b0ef3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/play-log-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `TilttekPlayLogBundle` et sa configuration `tilttek_play_log` : le gestionnaire d'entités, les services de
  l'application et la mise en page.
- `DbalPlayStore`, le stockage de `tilttek/play-log` sur Doctrine : les parties, leurs places et les refus, chaque
  partie écrite en entier à sa version.
- Les pages où un membre note une partie, la corrige, change son jeu et la supprime ; un formulaire envoyé deux fois
  note une seule partie.
- Les places à confirmer et celles qu'on a refusées, avec la levée des refus. Une partie donnée à un autre groupe
  redemande l'accord de ses joueurs, sauf s'ils ont accepté ce groupe d'avance, et dit qu'un groupe dont ils ne font pas
  partie la lit, sans nommer ce groupe.
- Les parties d'un membre et de ses groupes, par période, et les statistiques des deux.
- Les parties d'un membre en CSV et en JSON.
- Les ports `PlayerAccess`, `PlayerDirectory`, `GameIndex` et `PlayCatalog`.
- Les événements de `tilttek/play-log`, distribués par le répartiteur d'événements de l'application ; un écouteur qui
  échoue est noté au journal, et les événements suivants partent quand même.
- L'exportation et l'effacement d'un membre par `phil/privacy-bundle`.
- Les textes des pages en anglais et en français.
- `phil/ux-kit-bundle` est exigé, avec ses recettes `alert`, `badge` et `button` déclarées : les pages les appellent par
  `phil_ux_kit()`.
- La recette dit de donner d'abord le catalogue de jeux : le conteneur ne se compile pas sans lui.
