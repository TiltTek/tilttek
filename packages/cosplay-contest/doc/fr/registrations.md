<!-- phil-dev source-sha256=07c4b520370f425c25faea36ad861f65a5a6872dbd419c552afc7885f0246bab -->
# Inscriptions

## Le concours et ses divisions

```php
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;

$contest = new Contest(
    'spring',
    'Spring masquerade',
    [
        new Division('beginner', 'Beginner', capacity: 20),
        new Division('master', 'Master', maxStageSeconds: 180),
        new Division('group', 'Group', maxStageSeconds: 240),
    ],
    opens: new DateTimeImmutable('2027-03-01 09:00', $zone),
    closes: new DateTimeImmutable('2027-05-01 00:00', $zone),
    entriesPerPerson: 1,
    changeoverSeconds: 30,
);
```

- Un concours a 1 à 20 divisions, chacune une fois, dans l'ordre où elles passent sur scène.
- Une division prend 1 à 1 000 inscriptions avant de mettre les suivantes en attente, ou n'a pas de limite ; elle
  donne à une inscription 10 à 900 secondes sur scène, 120 par défaut.
- Les inscriptions sont ouvertes de `opens`, compris, à `closes`, exclu ; les deux sont gardés en UTC.
- Une personne fait partie de 1 à 10 inscriptions ; la scène change entre deux inscriptions en 0 à 600 secondes.
- `Division::byExperience()` donne les divisions de bien des concours — débutant, intermédiaire et maître — sans
  limites. Chaque concours vérifie ses propres règles et déclare ses propres divisions quand elles diffèrent.

## Une inscription

```php
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;

$entry = Entry::of('e-17', 'beginner', ['u-201'], 'Aloy', 'Horizon Zero Dawn')
    ->withStageSeconds(90)
    ->withMusic('upload-88')
    ->withPhotos(PhotoConsent::Public);
```

- Une inscription a 1 à 20 porteurs, chacun une fois : un pour un costume solo, plus pour un groupe. Ce sont les
  identifiants stables de l'application ; noms, images et fichiers restent dans l'application.
- Le personnage et l'œuvre sont chacun une ligne de 1 à 200 caractères.
- Une inscription commence avec 60 secondes sur scène, sans musique et sans photo permise. Sa division fixe le plus
  qu'elle peut demander.
- La musique est la référence de l'application au fichier déposé d'avance, ou null.
- Les identifiants sont de 1 à 64 lettres ASCII, chiffres, `.`, `_` ou `-`, à partir d'une lettre ou d'un chiffre.

## Les photos

`PhotoConsent` dit ce qu'une inscription permet des photos prises d'elle : `None`, `Contest` — montrées au jury et à
l'écran de la salle — ou `Public`. `withMinor($guardianConsent)` marque une inscription qui compte un mineur parmi
ses porteurs.

| Permis | Mineur | Accord du tuteur | `photosShown()` | `photosPublished()` |
|---|---|---|---|---|
| `None` | tous | tous | non | non |
| `Contest` | non | — | oui | non |
| `Public` | non | — | oui | oui |
| `Contest` ou `Public` | oui | non | non | non |
| `Contest` | oui | oui | oui | non |
| `Public` | oui | oui | oui | oui |

## S'inscrire

```php
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;

$registrations = Registrations::of($contest)
    ->register($entry, $now)
    ->register($other, $now);

$registrations->statusOf('e-17');          // Status::Registered or Status::Waitlisted
$registrations->registered('beginner');    // the registered entries, in the order they came
$registrations->waitlist('beginner');      // the entries waiting, first come first
$registrations->entriesOf('u-201');        // the entries a person is part of

$registrations = $registrations->withdraw('e-17');
```

- Les inscriptions sont immuables : `register()` et `withdraw()` en donnent de nouvelles.
- `register()` refuse par `RegistrationRefused` hors de la fenêtre, pour une inscription déjà là, ou pour un porteur
  déjà dans autant d'inscriptions que le concours le permet ; par `UnknownEntry` pour une division inconnue ; par
  `InvalidCosplayContest` pour une inscription qui demande plus de secondes que sa division n'en donne, ou au-delà de
  5 000 inscriptions.
- Une inscription est inscrite tant que sa division a de la place, et mise en attente une fois qu'elle est pleine.
- `withdraw()` d'une inscrite inscrit la première inscription qui attend dans sa division ; une inscription retirée
  libère ses porteurs.
- `Registrations::restore()` reconstruit les inscriptions telles qu'une forme stockée les garde, sans la fenêtre ; il
  refuse une division qui compte plus d'inscrites que sa capacité, et nomme la place de l'inscription refusée, comme
  `entries[3]`.
