<!-- phil-dev source-sha256=32e1452caf3e41802bd05574870b60d58ddb4c53de2f13ce1f412584dad43860 -->
# Fins

## Terminer un personnage

`CharacterEndings::end()` met fin à l'histoire d'un personnage dans une campagne que sa fiche a rejointe :

```php
$endings->end('ending-1', 'sheet-1', 'campaign-7', Fate::Died, $at, cause: 'Fell at the bridge of Kel', session: 'session-12');
```

| Valeur | Ce qu'elle contient |
|---|---|
| L'identifiant | L'identifiant propre de la fin, donné par l'application. |
| La fiche | L'identifiant d'une fiche de `tilttek/character-sheet` ; son propriétaire devient celui de la fin. |
| La campagne | Une campagne que la fiche a rejointe. |
| `Fate` | `Retired`, `Died` ou `Lost` — disparu, capturé, son sort inconnu. |
| La date | Le moment où l'histoire s'est terminée, tel que l'application le date. |
| La cause | Ce qui l'a terminée, de 1 à 500 caractères, sauts de ligne permis ; ou rien. |
| La session | L'identifiant de la session où elle s'est terminée ; ou rien. |

Un personnage ne se termine qu'une fois à la fois : tant qu'une de ses fins est ouverte, dans n'importe quelle
campagne, une autre est refusée avec `EndingRefused`. Une fiche se termine 50 fois au plus au cours de sa vie, et une
campagne garde 5 000 fins au plus, ouvertes ou non. Chaque identifiant compte de 1 à 128 lettres, chiffres, `_`, `.`,
`:` ou `-`, commence par une lettre, et n'est jamais une adresse.

La bibliothèque ne change pas la fiche : `current()` donne la fin ouverte d'une fiche, ou null tant que son histoire
continue, et l'application refuse les changements qu'elle ne ferait pas à un personnage hors du jeu.

## La fiche figée

À la fin, la fiche est figée telle qu'elle est, calculée par les règles de son système, dans un `FrozenSheet` :

- son nom, son système et son niveau ;
- la valeur de chaque attribut ;
- toutes les valeurs que ses règles dérivent, dont les maxima de ses réserves ;
- les charges restantes de chaque réserve — les points de vie avec lesquels il est tombé ;
- son équipement, chaque objet avec son nom et sa quantité ;
- les champs que la campagne a gardés sur elle — une faction, un nombre de périodes de repos.

La fiche figée ne change plus jamais : une fiche renommée, montée de niveau ou effacée par la suite la laisse telle
qu'elle était. Elle respecte les bornes de `tilttek/character-sheet`.

`FrozenSheet::toArray()` l'écrit en valeurs simples — chaînes, entiers et booléens dans des tableaux associatifs — pour
qu'un magasin les garde sous forme de JSON ; `FrozenSheet::fromArray()` les relit et vérifie chaque clé, chaque type et
chaque borne : un document changé hors de la bibliothèque est donc refusé avec `InvalidEnding` plutôt qu'affiché.

## La cause et l'épitaphe

`setCause()` définit ou efface ce qui a terminé le personnage. `writeEpitaph()` définit ou efface son épitaphe, de 1 à
1 000 caractères avec sauts de ligne : les mots que son propriétaire écrit pour le mémorial. Les deux sont des textes
écrits par des personnes, sans caractères de contrôle autres que les sauts de ligne, ni espaces autour d'eux.

## Qui lit une fin

Une fin a une `Visibility` :

| Visibilité | Qui la lit |
|---|---|
| `Private` | Son propriétaire et le maître de jeu de la campagne. La valeur par défaut. |
| `Campaign` | Les membres de la campagne. |
| `Public` | N'importe qui, y compris les personnes extérieures à la campagne. |

`share()` la change. Un `Viewer` dit qui lit : `Viewer::gameMaster()` lit toutes les fins de la campagne,
`Viewer::member($id)` lit celles partagées avec la campagne ou le public et les siennes, `Viewer::outsider()` lit les
fins publiques. Savoir si un membre est le maître de jeu ou appartient à la campagne revient à l'application.

## Le mémorial

`memorial()` donne une page du mémorial d'une campagne : ses fins ouvertes que le lecteur lit, selon la date où elles se
sont terminées, la plus récente d'abord, celles de la même date dans l'ordre où elles ont été gardées. Une page contient
de 1 à 200 fins, 50 par défaut, à partir d'un décalage de 0 ou plus. `countMemorial()` dit combien de fins le lecteur
lit en tout.

## Le retour

`bringBack()` ramène un personnage — ressuscité, sorti de sa retraite, retrouvé — à une date qui n'est pas avant sa fin :

- sa fin quitte le mémorial, et reste dans `history()`, toutes les fins de la fiche selon la date où elles sont
  venues ;
- le personnage continue à partir de sa fiche, qui ne s'est jamais arrêtée ;
- il peut se terminer de nouveau plus tard, avec une nouvelle fin et une nouvelle fiche figée.

Un personnage déjà revenu est refusé avec `EndingRefused`.

## Les changements et les faits

Chaque changement lit la fin, la vérifie, la garde à la version suivante et le signale une fois à l'observateur. Un
changement qui ne change rien — la même cause, la même épitaphe, la même visibilité — ne garde rien et ne signale rien.
Rien ne récompense une fin : la bibliothèque ne donne aucun point, insigne ni récompense pour la mort d'un personnage.

## L'oubli

`remove()` efface une fin avec sa fiche figée, sa cause et son épitaphe. `forgetSheet()` efface toutes les fins d'une
fiche, une fois la fiche elle-même effacée — sur l'événement `SheetDeleted` de `tilttek/character-sheet` —, et
`forgetOwner()` toutes les fins des fiches qu'un membre garde, une fois le membre effacé. Chacune dit combien de fins
elle a effacées, et chaque fin effacée est signalée à l'observateur.
