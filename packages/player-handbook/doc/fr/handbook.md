<!-- phil-dev source-sha256=51fdc3bc9e5a71b974e21c83bcc8051765d2ac38982a32f0297c49bcfb3a5dfb -->
# Le manuel

## Les sections

Une `Section` est une pièce du manuel, d'une `SectionKind` :

| Sorte | D'où l'application la prend |
|---|---|
| `HouseRules` | Une règle maison de la table, telle que tilttek/table-rules la garde. |
| `Setting` | Une page de l'univers révélée aux joueurs, telle que tilttek/campaign-wiki la garde. |
| `CharacterOptions` | Ce qu'un joueur peut choisir en créant un personnage. |
| `SafetyTools` | Un outil de sécurité retenu par la table, tel que tilttek/table-safety le garde. |

La bibliothèque ne dépend d'aucun de ces paquets : l'application les lit et construit les sections. Une section a une
clé, la même d'une édition à l'autre pour qu'une section révisée se distingue d'une nouvelle ; un titre sur une ligne,
jusqu'à 200 octets ; et un texte d'au plus 20 000 octets, gardé tel quel, ses fins de ligne changées en sauts de ligne.
Rendre le texte, en Markdown ou autrement, revient à l'application.

Ni le titre ni le texte ne prennent de caractère de contrôle, sauts de ligne et tabulations du texte mis à part, ni
d'enchâssement, de forçage ou d'isolement bidirectionnel (U+202A à U+202E, U+2066 à U+2069) : ils réordonnent ce
qu'un joueur lit sans se montrer.

```php
new Section('rest', SectionKind::HouseRules, 'Resting', "A long rest takes a week in town.\nShort rests are free.", Audience::everyone());
```

## Les publics

Une `Audience` dit qui, parmi les joueurs, lit une section :

- `Audience::gameMaster()` : aucun d'eux. C'est le public d'une section qui n'en nomme aucun, pour qu'une page mise
  dans le manuel ne soit jamais montrée aux joueurs par erreur.
- `Audience::everyone()` : chaque joueur de la campagne.
- `Audience::players(['ana', 'bob'])` : les joueurs nommés, de 1 à 100, chacun une fois.

Le meneur lit chaque section par `edition()` ; la bibliothèque ne sait pas qui est le meneur, et l'application vérifie
qui peut publier et qui peut lire l'édition complète.

## Les attributions

Une section dont le texte vient d'une autre œuvre — un document de référence d'un système, un supplément sous licence
ouverte — porte une `Attribution` : l'œuvre et ses auteurs comme la licence demande de les créditer, jusqu'à 500
octets, et le nom ou l'identifiant SPDX de la licence, jusqu'à 100 octets. `PlayerView::attributions()` liste celles
des sections qu'un joueur lit, chacune une fois, pour la page des crédits de son manuel.

```php
new Section('elf', SectionKind::CharacterOptions, 'Elves', $text, Audience::everyone(), new Attribution('System Reference Document 5.1, Wizards of the Coast', 'CC-BY-4.0'));
```

## Les éditions

`publish()` garde une `Edition` : la campagne, son numéro, ses sections dans l'ordre de lecture (de 1 à 200, chaque
clé une fois), qui l'a publiée, quand, et une note d'au plus 2 000 octets à l'usage du meneur, jamais montrée aux
joueurs.

```php
$edition = $handbook->publish('campaign-1', $sections, 'gm', $clock->now(), 'After session 12');
```

La première édition porte le numéro 1, chaque suivante le numéro après la dernière. Une édition est refusée quand ses
sections sont les mêmes que celles de l'édition en vigueur, dans le même ordre et lues par les mêmes joueurs
(`HandbookConflict`), ou quand elle est datée d'avant elle (`InvalidHandbook`). Les éditions publiées ne changent
jamais ; un manuel en garde 10 000.

`edition($campaign)` donne la dernière édition, `edition($campaign, $number)` une plus ancienne, sections cachées
comprises : ne la montrez jamais à un joueur.

## Ce qu'un joueur lit

`readFor($campaign, $player)` donne une `PlayerView` de la dernière édition, ou de celle numérotée : seulement les
sections dont le public comprend le joueur, dans l'ordre de lecture, avec le numéro et la date de l'édition. C'est ce
que l'application rend en page, ou passe à phil/paged-media pour un PDF. Lire ne marque pas l'édition lue :
l'application appelle `markRead($campaign, $player, $number)` une fois que le joueur l'a vue. Marquer de nouveau lue
une édition plus ancienne laisse la dernière lecture telle quelle.

## Un lien vers une section

`sectionFor($campaign, $player, $key)` donne une seule section de la dernière édition, ou de celle du numéro donné, pour
un lien qui mène un joueur droit à une règle. L'application met la campagne et la clé de la section dans l'adresse,
jamais le joueur : elle le prend de la session de la personne qui suit le lien.

```php
$section = $handbook->sectionFor('campaign-1', $player, 'rest');
```

Le public de la section est vérifié chaque fois que le lien est suivi : un lien gardé, ou passé à un autre joueur, ne
montre rien qu'il ne puisse lire. Une section cachée au joueur et une section qui n'existe pas reçoivent la même
`Exception\HandbookNotFound` ; l'application répond aux deux par la même page, pour qu'un lien ne dise jamais qu'une
section cachée existe.

## Ce qui a changé

`changesFor($campaign, $player)` compare ce que le joueur lit dans la dernière édition qu'il a lue avec ce qu'il lit
dans la plus récente, et donne des `Changes` : l'édition de départ (`$since`, null pour un joueur qui n'en a lu
aucune), la plus récente (`$edition`) et une liste de `Change` :

| `ChangeKind` | La section |
|---|---|
| `Added` | est nouvelle, ou nouvellement montrée au joueur |
| `Revised` | a une nouvelle sorte, un nouveau titre, texte ou attribution |
| `Removed` | a disparu, ou n'est plus montrée au joueur |

Les sections ajoutées et révisées viennent dans l'ordre de lecture, puis les retirées ; un changement nomme la clé de
la section et son titre, le dernier que le joueur a lu pour une section retirée. Une section seulement déplacée, ou
dont le public a changé sans changer ce que le joueur lit, n'est pas un changement. Une section cachée au joueur dans
les deux éditions n'apparaît jamais, même quand elle a changé. `changesFor($campaign, $player, $since)` compare à
partir d'une autre édition.

## Oublier un joueur

`forget($campaign, $player)` oublie la dernière édition que le joueur a lue, quand il quitte la campagne ou demande
l'effacement de ses données. Les éditions ne nomment des joueurs que dans les publics écrits par le meneur, et dans qui
les a publiées.
