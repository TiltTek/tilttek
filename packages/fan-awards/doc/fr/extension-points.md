<!-- phil-dev source-sha256=6c24a6194a797e678592f0ee133ec197d01a1e6f4ae38611f70f3bc0a1bb4576 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Point | Ce que l'application fournit | Valeur par défaut |
|---|---|---|
| `Contract\AwardStore` | Où l'on garde les éditions, les candidats, les bulletins et les décomptes | `Store\InMemoryAwardStore` dans les tests |
| `Contract\NomineeEligibility` | Si un candidat peut se présenter dans une catégorie, et pourquoi non | `Eligibility\AnyNominee` |
| `Contract\VoterEligibility` | Si un membre peut voter dans une édition | `Eligibility\AnyVoter` |
| `Phil\Poll\CountingMethods` | Les méthodes de dépouillement, dont une méthode classée qui lui est propre | `CountingMethods::defaults()` |
| `Psr\Clock\ClockInterface` | Le moment où chaque phase commence | — |

## Écrire un magasin

Un `AwardStore` garde :

- les éditions par clé — `edition()` et `saveEdition()`, qui remplace l'édition de même clé ;
- les candidats de chaque catégorie et de chaque phase, dans l'ordre où on les a ajoutés — `candidates()` et
  `addCandidate()` ; `replaceCandidate()` écrit un candidat par-dessus celui de même clé dans chaque phase, à sa place,
  `withdrawn` gardé avec lui ;
- un bulletin par votant, par catégorie et par phase — `ballot()` et `saveBallot()`, qui remplace le précédent — et
  chaque bulletin d'une catégorie et d'une phase, ceux des votants effacés compris, lu une fois par le dépouillement
  avec `ballots()`, qui peut les lire en flux depuis une table ;
- le décompte de chaque phase — `saveCount()`, qui remplace le décompte de la même phase, et `counts()`, dans
  l'ordre des phases ;
- `forget($voter)`, qui détache le votant de ses bulletins et garde les bulletins.

Les votants sont désignés par leurs références écrites `kind:identifier` ; un bulletin est la liste des clés de ses
candidats, dans l'ordre du votant.

### Un seul travail à la fois

`exclusively($edition, $work)` exécute un vote, une proposition ou la fermeture d'une phase pendant qu'aucun autre
travail de la même édition ne s'exécute. En base de données, c'est une transaction dont la première requête verrouille
la ligne de l'édition, avant que le travail ne lise quoi que ce soit ; elle est validée quand le travail se termine,
annulée quand il lève une exception, et transmet ce qu'il a retourné ou levé :

```php
public function exclusively(string $edition, Closure $work): mixed
{
    return $this->connection->transactional(function () use ($edition, $work): mixed {
        $this->connection->fetchOne('SELECT 1 FROM award_edition WHERE edition_key = ? FOR UPDATE', [$edition]);

        return $work();
    });
}
```

SQLite n'a pas de `FOR UPDATE` : ouvrez la transaction avec `BEGIN IMMEDIATE`, qui verrouille tout le fichier. Dans les
autres bases de données, deux éditions ne s'attendent pas. L'admissibilité est demandée pendant le travail : elle lit
les données de l'application, et n'appelle aucun service distant pendant que l'édition est verrouillée.

## Admissibilité

`NomineeEligibility::refusal()` retourne null pour un candidat admissible, ou la raison pour laquelle il ne l'est pas,
qui parvient au votant. `VoterEligibility::mayVote()` répond à partir des propres données du serveur. Ni l'une ni
l'autre ne garde d'état d'un appel à l'autre. Ni l'une ni l'autre ne peut lier un vote à un paiement ou à un achat.
