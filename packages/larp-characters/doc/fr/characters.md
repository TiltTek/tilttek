<!-- phil-dev source-sha256=f98cb1917b3e2233fded97ece405900bac80ee29f7939917c92fa2293a4c0c24 -->
# Personnages

Un personnage appartient à un gabarit : un identifiant, un nom, le nom de son joueur — ou null tant qu'il n'est pas
distribué —, et les valeurs de ses champs.

```php
$aldric = $template->character('aldric', 'Aldric the Grey')
    ->with('faction', 'North')
    ->with('skills', ['Sword', 'Herbalism'])               // kept as ['Herbalism', 'Sword']
    ->withPlayer('Marie');

$aldric->value('faction');                                 // 'North'; null for a field without value
$aldric->values();                                         // the values set, in the order of the template
$aldric->without('skills');
```

- `with()` vérifie la valeur selon son champ et la refuse par `InvalidLarpCharacters` ; une clé que le gabarit ne
  déclare pas lance `UnknownField`.
- Chaque `with…()` donne un nouveau personnage : un personnage est immuable.

## Des choix qui en exigent un autre

Quand le gabarit a des [exigences](templates.md), un personnage les respecte toujours : `with()` refuse un choix sans
celui qu'il exige, et `with()` comme `without()` refusent de changer ou de retirer un choix qu'un autre exige.
`withValues()` écrit plusieurs valeurs d'un coup et ne vérifie les exigences qu'ensuite, quel que soit leur ordre :

```php
$mage = $character->withValues(['spells' => ['Fireball'], 'class' => 'Mage']);

$mage->with('class', 'Fighter');                           // InvalidLarpCharacters: Fireball requires Mage or Sorcerer
$mage->without('spells')->with('class', 'Fighter');
```

## Fiches complètes

`missing()` liste les champs requis sans valeur, dans l'ordre du gabarit ; `isComplete()` dit qu'il n'y en a aucun. Un
lot n'imprime que les fiches complètes, à moins qu'on lui dise le contraire.

## Passer à une autre version d'un gabarit

Quand le jeu change sa fiche, les personnages passent à la nouvelle version :

```php
$rebase = $aldric->rebasedOn($newer);

$rebase->character;                                        // the values the new template holds
$rebase->setAside;                                         // list<SetAside>: key, value, reason
$rebase->isLossless();                                     // nothing was set aside
```

Une valeur est mise de côté quand le nouveau gabarit ne déclare plus son champ, ou ne l'accepte plus — une option
retirée, une borne resserrée. Un choix dont l'exigence n'est plus respectée est mis de côté aussi, en entier, et avec
lui ceux qui l'exigeaient. La raison est le message qu'a donné le champ ou l'exigence. `SheetTemplate::rebase()` fait de
même à partir de valeurs simples, et `CharacterCodec::rebase()` à partir de la forme stockée d'une version antérieure.
Un gabarit d'un autre jeu est refusé.
