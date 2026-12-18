<!-- phil-dev source-sha256=9319a559ed9813cfcf8750b17f9f2c7e576a5fb2bc2baa1c15183faa101c849e -->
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
retirée, une borne resserrée. La raison est le message qu'a donné le champ. `SheetTemplate::rebase()` fait de même à
partir de valeurs simples, et `CharacterCodec::rebase()` à partir de la forme stockée d'une version antérieure. Un
gabarit d'un autre jeu est refusé.
