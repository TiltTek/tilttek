<!-- phil-dev source-sha256=6ee28272c6e960c1a29e33d25497a5fbe07653a2c62e5cf83a6a453b49d3204d -->
# Écrans et panneaux

## Un écran

Un `Screen` appartient à une campagne et à un maître de jeu, par leurs identifiants, et contient un titre d'une ligne et
jusqu'à 48 panneaux. Une campagne peut avoir plusieurs écrans — un pour le combat, un pour la ville —, chacun avec son
propre identifiant. L'écran est une valeur : chaque changement en renvoie un nouveau, vérifié d'un bloc.

| Borne | Valeur |
|---|---|
| Panneaux que contient un écran | 48 (`Screen::MAX_PANELS`) |
| Titre d'un écran ou d'un panneau | une ligne de 1 à 120 caractères (`Screen::MAX_TITLE`, `Panel::MAX_TITLE`) |
| Texte de règles ou d'une note | 20 000 caractères (`Panel::MAX_BODY`) |
| Tables ou états que nomme un panneau | 1 à 64 (`Panel::MAX_REFERENCES`) |
| Identifiant d'un écran, d'une campagne ou d'un membre | 1 à 128 lettres, chiffres, `_`, `.`, `:` ou `-`, commençant par une lettre |
| Clé d'un panneau | 1 à 64 des mêmes caractères, commençant par une lettre |
| Clé d'une table ou identifiant d'un état | 1 à 128 des mêmes caractères, commençant par une lettre ou un chiffre |

Les textes sont de l'UTF-8 valide, sans espaces aux extrémités, et comptés en caractères. Un titre ne contient aucun
caractère de contrôle ; un texte garde ses sauts de ligne et ses tabulations, ses fins de ligne écrites `\n`. Ni l'un ni
l'autre ne contient les caractères qui inversent le sens d'un texte.

## Panneaux

Un `Panel` se trouve par sa clé dans son écran, et montre un `PanelKind` :

| Sorte | Construit avec | Contient |
|---|---|---|
| `Rules` | `Panel::rules()` | Les règles de la table, écrites par le maître de jeu : un texte, jamais vide. |
| `Note` | `Panel::note()` | Une note libre : un texte, vide ou non. |
| `Tables` | `Panel::tables()` | Des tables de référence, par leurs clés dans l'index des tables, dans l'ordre montré. |
| `Conditions` | `Panel::conditions()` | Des états, par leurs identifiants dans l'index des états, dans l'ordre montré. |

Un panneau de tables ou d'états ne contient aucun texte ; un panneau de règles ou de note ne nomme aucune entrée. Un
panneau nomme une entrée une seule fois. Le panneau ne garde que les clés : l'application lit la table ou l'état dans son
catalogue quand elle montre le panneau, dans la langue du lecteur.

## Placements et ordre montré

Un panneau sans `Placement` garde la place qu'il a reçue parmi les panneaux. Un panneau qui en a un se place juste avant
ou juste après le panneau qu'il nomme, par sa clé :

```php
Panel::tables('combat', 'Combat', ['reaction'], Placement::before('cover'));
Panel::note('villain', 'The villain', placement: Placement::after('combat'));
```

`Screen::$panels` garde les panneaux dans l'ordre où ils ont été donnés ; `Screen::ordered()` les donne dans l'ordre
montré :

- les panneaux sans placement, dans l'ordre donné ;
- avant chaque panneau, les panneaux placés avant lui, dans l'ordre donné ; après lui, les panneaux placés après lui,
  dans l'ordre donné ;
- chaque panneau placé avec, à son tour, les panneaux placés à côté de lui.

Ainsi `a`, puis `b` avant `a`, puis `c` avant `a` montre `b`, `c`, `a` ; et un panneau placé après un panneau
lui-même placé le suit où qu'il aille. Un placement ne nomme jamais le panneau lui-même, ni un panneau que l'écran n'a
pas, et les placements ne bouclent jamais : `InvalidScreen` nomme le panneau fautif. Un panneau à côté duquel d'autres
sont placés n'est retiré qu'une fois ceux-ci placés ailleurs. L'ordre est calculé en temps linéaire quand l'écran est
construit.

## Le service

`GmScreens` est la seule façon de changer un écran conservé. Tout changement sauf `create()` est demandé par un membre,
et seul le maître de jeu de l'écran le fait :

| Méthode | Ce qu'elle fait | Annonce |
|---|---|---|
| `create()` | Conserve un nouvel écran à la version 0. | `ScreenCreated` |
| `change()` | Remplace le titre et les panneaux d'un bloc, sur la version lue. La campagne et le maître de jeu restent. | `ScreenChanged` |
| `addPanel()` | Ajoute un panneau dont la clé n'est pas dans l'écran, après les autres ou là où son placement le met. | `PanelAdded` |
| `changePanel()` | Remplace un panneau sur place, en gardant son placement. | `PanelChanged` |
| `movePanel()` | Place un panneau avant ou après un autre, ou le remet parmi les panneaux sans placement. | `PanelMoved` |
| `removePanel()` | Retire un panneau. | `PanelRemoved` |
| `handOver()` | Cède l'écran à un autre maître de jeu. | `ScreenHandedOver` |
| `delete()` | Supprime l'écran. | `ScreenDeleted` |
| `screen()`, `screens()` | Lisent un écran, ou les écrans d'une campagne par identifiant, jusqu'à 1 000. | |
| `view()` | Montre l'écran à son maître de jeu. | |

Un changement qui laisse l'écran tel qu'il était — un panneau changé en lui-même, déplacé là où il est, un écran cédé à
son propre maître de jeu — ne conserve rien et n'annonce rien. Chaque changement lit l'écran, le change, le conserve à la
version suivante, puis avertit l'observateur une fois. Quand un écran a changé depuis qu'il a été lu, le magasin lève
`ScreenConflict` et rien n'est conservé.

## Tables et états

Une table ou un état est vérifié auprès de son index la première fois qu'un panneau le nomme : à `create()`, chaque
entrée ; à `change()`, `addPanel()` et `changePanel()`, seulement les entrées que l'écran ne nommait pas avant, dans un
panneau de la même sorte. Une entrée que l'index n'a pas lève `UnknownReference`, qui porte le panneau, la sorte et
l'entrée, et rien n'est conservé. Une table retirée de son catalogue après qu'un écran l'a nommée ne bloque pas les
changements ultérieurs de l'écran.

## La vue

`view()` donne un `View\ScreenView` : les panneaux dans l'ordre montré, chacun un `View\PanelView` avec `missing`, les
entrées que son index n'a plus, dans l'ordre où le panneau les nomme. `isComplete()` dit si rien ne manque, pour un
panneau ou pour l'écran. `toArray()` donne des tableaux simples pour une page ou une réponse JSON :

```php
[
    'screen' => 'screen-1',
    'campaign' => 'campaign-1',
    'title' => 'The sunken keep',
    'version' => 2,
    'panels' => [
        ['key' => 'combat', 'kind' => 'tables', 'title' => 'Combat', 'body' => '', 'references' => ['reaction', 'morale'], 'missing' => ['morale']],
        ['key' => 'cover', 'kind' => 'rules', 'title' => 'Cover', 'body' => "Half cover: +2 to AC.", 'references' => [], 'missing' => []],
    ],
]
```

La vue contient les textes du maître de jeu : elle sert à la page du maître de jeu seulement, jamais à un message.
