<!-- phil-dev source-sha256=4e609388205dfdfad20f9dcca17264b81b7b50572563aa1e55b044b23465e1eb -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/accessible-dice-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `accessible_dice()` prend `texts`, les mots des listes à traduire dans un jet en direct, et `FaceDescriber::texts()`
  en donne la table.

### Modifié

- Au-delà de 20 dés, l'annonce d'une instruction donne leur nombre et le total, sans nommer chaque dé : `100d6 : 100
  dés. Total 350.` Un jet de la tour dont le détail est coupé dit que ses dés sont trop nombreux pour les énumérer.

### Corrigé

- Les jets qui tombent ensemble sont tous annoncés, dans l'ordre : seul le dernier l'était, et les autres n'étaient ni
  entendus ni montrés. La voix ne coupe plus un résultat pour dire le suivant ; décocher la case la fait taire, comme
  retirer le formulaire de la page.
- Le résultat reste quand le formulaire est retiré de la page puis remis aussitôt : sa zone revenait vide.
- Un modificateur vidé compte pour zéro : le jet était refusé, alors que le champ est facultatif.
- Les nombres entiers qu'un champ numérique accepte, `02`, `2.0` ou `1e1`, sont lus comme tels par le serveur et par
  l'expression affichée : le serveur les refusait, et la page montrait un dé pour `1e1`.
- Un total négatif est annoncé avec le signe moins, U+2212, dans la page comme en PHP ; de même un dé négatif, un nombre
  négatif dans une liste et la valeur d'une face : un lecteur d'écran peut taire un trait d'union, et dire 3 pour −3.
- `accessible_dice()` avec un `locale` écrit tout le formulaire dans cette langue, et le dit dans son `lang` : sa
  légende, ses étiquettes et ses boutons restaient dans la langue de la page, et la voix lisait le résultat avec son
  accent.
- L'expression suit les champs quand le formulaire est remis à zéro : elle gardait l'ancien choix jusqu'au changement
  suivant.
- Sans son script, le formulaire ne montre plus les boutons, l'expression et la case que seul le script fait marcher.
- La case qui lit les résultats à voix haute n'est pas montrée par un navigateur qui ne sait pas parler : la cocher ne
  faisait rien.
- Un jet qui donne un texte le dit dans la langue de la page dès qu'il tombe : la clé de traduction, `gem.ruby`, était
  dite jusqu'au rechargement. Une face que le formulaire ne nomme pas prend le nom que lui donne la tour.
- Les couleurs des faces se voient sous une politique de sécurité du contenu qui refuse les styles en ligne : la couleur
  est un attribut de la forme, désormais un élément `svg`, au lieu d'un attribut `style`.
- Un nom ou un texte qui contient un paramètre, tel que `%roll%`, est dit tel quel dans un jet en direct : il répétait
  le résultat.

## 0.1.10-alpha - 2026-12-29

### Sécurité

- Exige `tilttek/dice-bundle` 0.5.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.9-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha et `tilttek/dice-bundle` 0.4.0-alpha, leurs dernières versions de sécurité ; les
  versions antérieures ne sont plus acceptées.

## 0.1.8-alpha - 2026-12-22

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.
- Exige `tilttek/dice-bundle` 0.3.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.7-alpha - 2026-12-18

### Ajouté

- `RollAnnouncer::line()` et la fonction Twig `accessible_dice_line()` : un jet sur une ligne de texte, pour la page
  comme pour les lecteurs d'écran — les dés, le modificateur et le total, tous deux avec leur signe, un négatif avec le
  signe moins (U+2212) qu'un lecteur d'écran dit « moins » : `1d4-5 : 2, modificateur −5, total −3.` Un total nul
  s'écrit `0`.

### Modifié

- Le paquet s'appelle désormais `tilttek/accessible-dice-bundle`, comme le disent sa classe
  `TilttekAccessibleDiceBundle` et son type `symfony-bundle` : son espace de noms est `Tilttek\AccessibleDiceBundle\`,
  ses ressources `@tilttek/accessible-dice-bundle` et son contrôleur Stimulus `tilttek--accessible-dice-bundle--dice`.
  `tilttek/accessible-dice` ne sort plus ; il n'y a pas d'alias.
- Le formulaire annonce les jets de `tilttek/dice-tower-bundle`, le nouveau nom de `tilttek/dice-tower` : il écoute
  `tilttek--dice-tower-bundle--tower:drop` sur la fenêtre.

### Sécurité

- Exige Symfony UX 3.9 (`symfony/stimulus-bundle`), pour son durcissement des requêtes auxquelles les composants
  répondent ; les versions antérieures ne sont plus acceptées.

## 0.1.6-alpha - 2026-12-01

### Modifié

- La suite navigateur installe son propre Stimulus depuis le fichier de verrou npm de `tests/Browser` et s'exécute avec
  `composer test:browser` dans le monodépôt : elle ne cherche plus les dépendances navigateur du kit PHIL UX, que
  l'archive publiée du kit laisse de côté, et ne saute plus ses quatre tests.

### Sécurité

- Exige `tilttek/dice-bundle` 0.2.4-alpha, qui refuse un `twig/twig` antérieur à 3.31.1, dont le bac à sable vérifie la
  politique en plus d'endroits ; les versions antérieures ne sont plus acceptées.

## 0.1.5-alpha - 2026-11-25

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.4-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `twig/twig` 3.31, `symfony/stimulus-bundle` 3.8,
  `symfony/translation-contracts` 3.8.
- `tilttek/dice` 0.3 requis : 0.2 n'est plus accepté.

## 0.1.3-alpha - 2026-11-20

### Modifié

- `tilttek/dice` 0.2 ou 0.3 et `tilttek/dice-bundle` 0.2 requis : la 0.1 de chacun n'est plus acceptée.

### Corrigé

- Deux formulaires d'une page ne partagent plus leurs identifiants, vers lesquels pointent les libellés, `aria-controls`
  et `aria-describedby` : `accessible_dice()` et `AccessibleDiceExtension::view()` prennent un `id` nul par défaut, et
  chaque formulaire affiché sans identifiant reçoit `tilttek-accessible-dice-` et un suffixe aléatoire. Un `id` donné
  est une lettre, puis jusqu'à 63 lettres, chiffres, `_` ou `-` ; tout autre est refusé avec `InvalidChoice`.
  `ext-sodium` est requis pour le suffixe.

## 0.1.2-alpha - 2026-11-17

### Modifié

- `tilttek/dice` 0.3 accepté, tout comme 0.1 et 0.2.

## 0.1.1-alpha - 2026-11-14

### Modifié

- `tilttek/dice-bundle` 0.2 accepté, tout comme 0.1.
- `tilttek/dice` 0.2 accepté, tout comme 0.1.

## 0.1.0-alpha - 2026-11-12

### Ajouté

- `TilttekAccessibleDiceBundle` et sa configuration : les dés standard offerts, les dés personnalisés offerts, la façon
  d'annoncer un résultat — poliment par défaut —, et le domaine de traduction des libellés des faces ;
  `TilttekDiceBundle` requis, dont le formulaire utilise les dés personnalisés et les limites.
- `AccessibleDice` : les dés offerts comme `DieChoice`, les standard par leurs faces et les personnalisés par leur nom,
  et l'expression d'un choix — un dé parmi ceux-là, de un jusqu'à la limite de dés, et un modificateur de -1000 à 1000
  —, `InvalidChoice` pour tout autre.
- `FaceDescriber` et `FaceDescription` : chaque face d'un dé personnalisé par son libellé, puis sa forme et sa valeur en
  mots ; les libellés de chaque face pour le contrôleur.
- `RollAnnouncer` : un lancer en une phrase, chaque dé par son libellé ou sa valeur, un dé qui n'a pas compté dit comme
  tel, puis son total ou ce qu'il a donné, le nom de la personne qui lance d'abord quand il est donné ; `Words`, par le
  traducteur ou en anglais ; `Politeness`.
- Twig : `accessible_dice()`, `accessible_dice_announcement()` et `accessible_dice_faces()` ; le formulaire, ses dés
  comme grands choix, les faces des dés personnalisés décrites, le nombre et le modificateur avec des boutons de chaque
  côté, l'expression qu'ils forment, une option pour entendre les résultats, et une région active ; traductions en
  anglais et en français.
- Le contrôleur Stimulus : l'expression montrée à mesure que le choix change, le nombre de dés ajusté pas à pas, le
  résultat annoncé dans la région active, chaque lancer d'une tour de dés sur la même page annoncé, la lecture à voix
  haute seulement sur demande, et le lancer animé seulement sans demande de mouvement réduit ; sa feuille de style, avec
  des cibles d'au moins 48 pixels et les formes des faces.
- Une suite navigateur avec Panther, exécutée à part.
- La documentation : installation, configuration, le formulaire, accessibilité, points d'extension, tests et référence.
- Les fichiers de la communauté : guide de contribution, code de conduite, politique de sécurité et licence MIT.
