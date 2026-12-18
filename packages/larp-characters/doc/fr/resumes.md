<!-- phil-dev source-sha256=de02997993dec3d68cbb5aab290c661bce7d752e2debb2c34555339828a957ab -->
# CV de GNiste

Un joueur garde le CV des jeux qu'il a joués, organisés ou où il a tenu un personnage non joueur. Personne d'autre ne
le lit tant qu'il n'y consent pas : aux équipes des jeux qu'il nomme, comme celui auquel il s'inscrit, ou à tout le
monde, comme sur un profil public par phil/profiles-bundle.

```php
$resume = PlayHistory::of('marie')
    ->withRecord(new PlayRecord('Passes', 2024, PlayRole::Player, 'Aldric'))
    ->withRecord(new PlayRecord('Embers', 2025, PlayRole::NonPlayer, 'The ferryman', hidden: true))
    ->sharedWithTeamsOf($now, 'mountains');

$resume->readBy(Reader::person('marie'));        // every record
$resume->readBy(Reader::teamOf('mountains'));    // the records not hidden
$resume->readBy(Reader::anybody());              // none
$resume->private();                              // the consent taken back
```

- Une entrée tient le titre du jeu, l'année, de 1950 à 2200, le rôle — `PlayRole::Player`, `NonPlayer` ou
  `Organiser` —, peut-être le personnage, et si elle est cachée. Un CV tient 500 entrées au plus, l'année la plus
  récente d'abord.
- `Sharing::Nobody` est la valeur par défaut. `sharedWithTeamsOf()` nomme 1 à 50 jeux dont les équipes lisent le CV, à
  la place de ceux nommés avant ; `sharedWithEveryone()` l'ouvre à tous. Les deux gardent le moment du consentement ;
  `private()` le retire sur-le-champ.
- Le titulaire lit chaque entrée ; les autres n'en lisent aucune sans consentement, et jamais une entrée cachée.

Le site dit qui lit, depuis sa propre session ; le CV décide de ce qu'il voit. `PlayHistoryCodec` le garde avec son
consentement, comme le montrent [les formes stockées](storage.md).
