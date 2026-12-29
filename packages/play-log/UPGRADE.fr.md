<!-- phil-dev source-sha256=996ca5db58ee0cbb6200ff2dd64e3f1f02df0ab78f5c6e7dfa2f431d0487713d -->
<!-- phil-dev source-sha256=0 -->
# Mise à niveau

[English](UPGRADE.md)

Ce qui change d'une version mineure de `tilttek/play-log` à la suivante, et ce qu'une application en fait. Le
[journal des modifications](CHANGELOG.fr.md) liste chaque changement.

## De la 0.2 à la 0.3

### Un accord donné d'avance vaut pour un seul groupe

`Contract\PlayerConsent::allows()` reçoit le groupe de la partie, ou null quand elle n'en a pas. Une application qui
l'implémente ajoute l'argument, et répond pour ce groupe seulement : ses membres lisent le nom de qui a accepté. Ici,
`Agreements` est une classe de l'application :

```php
use Tilttek\PlayLog\Contract\PlayerConsent;

final readonly class Friends implements PlayerConsent
{
    public function __construct(private Agreements $agreements)
    {
    }

    public function allows(string $member, string $recordedBy, ?string $group): bool
    {
        return $this->agreements->has($member, $recordedBy, $group);
    }
}
```

Un accord gardé sans son groupe ne dit pas quel groupe le membre a accepté : demandez-le-lui de nouveau, ou gardez
l'accord pour les parties sans groupe. Répondre true quel que soit le groupe nomme le membre à des groupes qu'il n'a
jamais acceptés.

### Une confirmation prend la version montrée au membre

`PlayLog::confirm()` prend un troisième argument, facultatif : la version de la partie que la page montrait. Donnez-la,
pour qu'un membre n'accepte pas un groupe donné à la partie depuis ; `PlayConflict` demande alors de montrer la partie
de nouveau :

```php
$log->confirm($play->id, $member, $play->version);
```

### Une partie donnée à un autre groupe redemande l'accord de ses membres

`PlayLog::correct()` remet en attente les places confirmées quand la partie passe à un groupe, ou à un autre, sauf la
place du membre qui l'a enregistrée et celles que le consentement permet pour le nouveau groupe. L'observateur reçoit
`SeatPending` et `SeatUnlinked` : interrogez alors le membre, comme pour une nouvelle place. Les parties déjà gardées ne
changent pas.
