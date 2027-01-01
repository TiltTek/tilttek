<!-- phil-dev source-sha256=cb2fef36e1de4f54480b3677266d20011ed9f3fabced15d203204521accb02b0 -->
# Demandes et nominations

Certains badges ne s'obtiennent pas par une activité que le journal voit : *j'ai mené ma première partie*, une
figurine peinte, un costume, un membre qui accueille tout le monde. Un membre demande un tel badge, ou un pair le
nomine, et une personne décide. Les deux passent par une seule file d'examen, `Claims` ; un compte de votes n'approuve
jamais rien.

## Les déclarer

Un badge dit comment on le réclame, dans le catalogue :

```php
$catalog = Catalog::fromArray([
    'first-game' => ['requestable' => true, 'criterion' => ['manual' => true]],
    'great-host' => ['nominable' => true, 'criterion' => ['manual' => true]],
]);
```

La file refuse un badge qui n'est ni demandable ni nominable. Comme pour toute attribution à la main, un brouillon lui est
inconnu hors de l'équipe, et un badge archivé refusé.

## La file

```php
use Tilttek\Badges\Claims;

$claims = new Claims($badges, $claimStore, $clock, openPerNominator: 3, openPerBadge: 20);

$request = $claims->request($member, 'first-game', 'I ran The Hollow Crown last Saturday.', 'media:8812');
$nomination = $claims->nominate($friend, $member, 'great-host', 'She welcomed four new players this month.');

$claims->pending();                        // les plus anciennes d'abord, tous les badges
$claims->pending('great-host', 50, $id);   // un badge, la page après une demande

$award = $claims->approve($request->id, $reviewer, 'Welcome, game master.');
$claims->refuse($nomination->id, $reviewer, 'Not yet: come back after the next season.');
```

Quand la demande donnée comme `after` n'existe plus, la première page revient.

Une approbation décerne le badge à la main, avec la cause `claim:<id>` : il se retire comme toute attribution à la
main. Un refus dit toujours pourquoi. Une demande se décide une fois ; quand deux personnes décident en même temps, le
magasin garde la première et la seconde reçoit une `InvalidBadge`.

La décision et le badge sont gardés ensemble : quand la dernière place est partie entre-temps, ou que le processus s'est
arrêté, la demande est encore en attente. Un magasin en base exécute `decideWith()` dans une seule transaction, sur la
connexion où les badges sont écrits :

```sql
UPDATE badge_claim SET status = 'approved', reviewer = :reviewer, decided_at = :at, answer = :answer
WHERE id = :id AND status = 'pending';
```

Aucune ligne changée : il renvoie null. Une ligne : il appelle la fonction reçue, puis valide.

La preuve d'une demande est une référence que l'application garde — un fichier conservé et analysé par son paquet de
médias —, de 1 à 255 octets ; la file ne la lit jamais.

## Les règles

- Un membre attend une seule décision à la fois sur un badge, et ne réclame pas un badge qu'il détient, sauf s'il est
  répétable.
- Personne ne se nomine soi-même : on demande.
- Personne ne décide d'une demande qu'il a faite, ni d'une demande qui le concerne. Vérifier que la personne a le droit
  de décider revient à l'application.
- Une fois la nomination d'un membre pour un badge refusée, personne ne le nomine de nouveau pour ce badge. Une demande
  refusée peut se refaire.
- Un membre a au plus `openPerNominator` nominations en attente (3 par défaut), un badge au plus `openPerBadge` (20).
- Quand le badge est réservé à ses premiers membres et qu'ils le détiennent, l'approbation lève `LimitReached` et la
  demande reste en attente.

Un refus de la file lève `ClaimRefused`, avec un message qui dit quelle règle.

## Effacement

`Claims::erase()` oublie les demandes que le membre a faites ou reçues : appelez-la avec `Badges::erase()`.
Une demande que le membre a examinée reste à son candidat : le relecteur devient `erased:member`, et la réponse est
gardée.

`ClaimStore::ofMember()` énumère les demandes où le membre est candidat, auteur de la nomination ou relecteur, pour un
export. Lisez-la avant l'effacement pour supprimer les fichiers que nomment leurs preuves.

`Store\InMemoryClaimStore` garde les demandes en mémoire ; une base de données implémente `Contract\ClaimStore`, dont
`tests/Unit/Store/ClaimStoreTestCase.php` dit le contrat en tests. Dans la
transaction qui supprime les demandes du membre, elle remplace le relecteur :

```sql
UPDATE badge_claim SET reviewer = 'erased:member' WHERE reviewer = :member;
```
