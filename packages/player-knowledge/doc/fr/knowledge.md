<!-- phil-dev source-sha256=20b60e2cdd1f1e8ac17f80ceb14c12b3c6ed1996471965cbc5a652ce9a27956d -->
# Savoir

## Secrets

Un `Secret` appartient à une campagne. Il a un identifiant, un titre de 1 à 150 caractères — ce que la page d'un
personnage montre une fois qu'il le connaît — et, le cas échéant, une `Origin` : l'endroit où vit son texte, comme un
bloc du wiki de la campagne (`new Origin('wiki-block', 'block-12')`), un secret de la préparation d'une séance ou un
document remis aux joueurs. La bibliothèque garde la référence, jamais le texte : l'application lit le texte à son
origine, et ne le montre qu'à ceux qui savent.

```php
$knowledge->record('duke-ghoul', 'campaign-7', 'The duke is a ghoul', new Origin('wiki-block', 'block-12'));
$knowledge->retitle('duke-ghoul', 'The duke');
$knowledge->remove('duke-ghoul');                 // with every revelation of it
```

Une campagne compte 5 000 secrets au plus. Chaque identifiant — un secret, une campagne, un personnage, un joueur, un
membre, une séance — compte de 1 à 128 lettres, chiffres, `_`, `.`, `:` ou `-`, et commence par une lettre : un
identifiant opaque, jamais un nom ni une adresse.

## Connaisseurs

Un `Knower` est celui qui apprend un secret :

| Knower | Qui |
|---|---|
| `Knower::character('wren')` | Un personnage, dans la fiction. |
| `Knower::player('ana')` | Un joueur, hors personnage. |
| `Knower::allCharacters()` | Tous les personnages de la campagne, y compris ceux qui se joindront plus tard. |
| `Knower::allPlayers()` | Tous les joueurs de la campagne, y compris ceux qui se joindront plus tard. |

Sa clé — `character:wren`, `player:*` — est la façon dont les événements et les magasins le nomment ;
`Knower::fromKey()` la relit.

## Révélations

`reveal()` révèle un secret à 1 à 500 connaisseurs à la fois, et retourne les révélations qu'il a gardées. Chaque
`Revelation` dit quand, le membre qui l'a faite, comment — `Means::Told` par le maître de jeu, `Means::Discovered` en
jeu, `Means::Handout` — et, le cas échéant, la séance.

```php
$knowledge->reveal('duke-ghoul', [Knower::character('wren')], $now, 'member-gm', Means::Discovered, 'session-4');
$knowledge->reveal('duke-ghoul', [Knower::allPlayers()], $now, 'member-gm');      // seen out of character
```

Un connaisseur garde au plus une révélation d'un secret, la première : révélé de nouveau, il garde la première date, et
un connaisseur donné deux fois compte une fois. Un appel où tous les connaisseurs savaient déjà le secret ne garde rien
et ne dit rien.

## Partage

`share()` consigne qu'un personnage a raconté un secret qu'il connaît à d'autres personnages de sa campagne ; chaque
révélation est `Means::Shared` et nomme le personnage qui l'a raconté.

```php
$knowledge->share('duke-ghoul', 'wren', ['ash', 'bo'], $later, 'member-ana', 'session-5');
```

Le personnage doit connaître le secret en personnage — révélé à lui, ou à tous les personnages —: ce que seul son joueur
sait n'est pas à lui de partager, et `KnowledgeRefused` le dit. Un personnage ne partage pas avec lui-même.

`share()` ne renvoie rien, que les personnages aient déjà connu le secret ou non : le joueur qui partage n'apprend pas ce
que savaient les autres. L'observateur apprend les nouvelles révélations, et `whoKnows()` les donne au meneur. La liste
des personnages est bornée à 500 avant qu'on en lise quoi que ce soit.

## Perspectives

Une `Perspective` dit de qui une page lit le savoir :

| Perspective | Compte les révélations faites à |
|---|---|
| `Perspective::gameMaster()` | Tout le monde : le maître de jeu connaît tous les secrets de la campagne. |
| `Perspective::inCharacter('wren')` | Le personnage et tous les personnages : ce sur quoi il peut agir en jeu. |
| `Perspective::atTable('wren', 'ana')` | Le personnage, tous les personnages, le joueur et tous les joueurs. |
| `Perspective::player('ana')` | Le joueur et tous les joueurs : un spectateur, un joueur entre deux personnages. |

`learned()` est la page de ce qu'une perspective a appris dans une campagne : la première révélation de chaque secret
qu'elle connaît, par date, la plus ancienne d'abord. `whoKnows()` est la vue du maître de jeu sur un secret : toutes ses
révélations, par date. `outOfCharacter()` liste ce qu'un joueur sait à la table et que son personnage ignore, dans
l'ordre où cela a d'abord été révélé, pour que la page en avertisse.

## Instantanés

Une page qui montre beaucoup d'entrées — les résumés du journal d'une campagne, des résultats de recherche, des
notifications — lit un seul `KnowledgeSnapshot` de son lecteur, et le consulte pour chaque entrée, sans relire le
magasin :

```php
$snapshot = $knowledge->snapshot('campaign-7', Perspective::inCharacter('bo'));

$snapshot->knows('duke-ghoul');                       // false
$snapshot->knowsAll(['duke-ghoul', 'crypt-key']);     // true only when both are known
$snapshot->since('duke-ghoul');                       // when it was first revealed, or null
$shown = $snapshot->filter($summaries, fn ($summary) => $summary->secrets);
```

Une entrée nomme les secrets qu'elle exige — 64 au plus —, et ne s'affiche que si tous sont connus ; une entrée qui n'en
exige aucun s'affiche toujours. Une entrée cachée l'est en entier, titre compris : un secret révélé à un personnage ne
s'affiche jamais à un autre par le titre d'un résumé, d'un résultat de recherche ou d'une notification. L'instantané du
maître de jeu connaît tous les secrets, et liste ceux de la campagne.

## Retirer et oublier

`retract()` retire la révélation d'un secret à un connaisseur : faite par erreur, ou défaite par le maître de jeu. Les
révélations auxquelles elle a mené par le partage sont gardées : ce qui a été raconté en jeu reste raconté.

`forget()` efface toutes les révélations faites à un personnage ou à un joueur, dans toutes les campagnes : un membre qui
est parti, un personnage effacé. Il dit combien il y en avait. Les révélations faites à tous les personnages ou à tous
les joueurs partent avec chaque secret, et sont effacées avec lui par `remove()`.
