<!-- phil-dev source-sha256=8ec5a6106078664970452d86e62b09ac8b388a83bcab13612e44fa1f4bbc88c9 -->
# Configuration

```yaml
tilttek_reading_quests:
    store: doctrine            # or memory, for tests
    connection: default
    measure:
        unit: pages            # or minutes
        characters_per_minute: 1000
    completion_percent: 100
    timezone: UTC
    shelf:
        source: config         # or doctrine, or service
        service: null
        books: {}
    privacy:
        member_kind: member
```

| Clé | Défaut | Contenu |
|---|---|---|
| `store` | `doctrine` | Où les lectures et les objectifs sont gardés : `doctrine`, ou `memory` pour les tests. |
| `connection` | `default` | La connexion Doctrine DBAL des lectures, des objectifs et des livres. |
| `measure.unit` | `pages` | `pages`, les pages imprimées de chaque livre, ou `minutes`, la longueur du texte à la vitesse de lecture. |
| `measure.characters_per_minute` | `1000` | La vitesse de lecture d'une mesure en minutes, de 1 à 100 000. |
| `completion_percent` | `100` | Le pourcentage le plus loin atteint à partir duquel un livre compte comme terminé, de 1 à 100. |
| `timezone` | `UTC` | Le fuseau horaire dans lequel court l'année civile d'un objectif, un nom que PHP connaît. |
| `shelf.source` | `config` | Où les livres se trouvent : `config`, `doctrine` ou `service`. |
| `shelf.service` | null | L'étagère de l'application quand la source est `service`. |
| `shelf.books` | `{}` | Les livres quand la source est `config`. |
| `privacy.member_kind` | `member` | Le genre du lecteur que représente une personne concernée de `phil/privacy-bundle`. |

## La mesure

Avec `pages`, chaque livre compté a besoin de son nombre de pages : une position dans un livre qui n'en a pas lève
`InvalidReadingQuest`. Avec `minutes`, la quantité d'un livre est la longueur de son document divisée par la vitesse de
lecture, arrondie vers le haut. Les deux suivent le pourcentage le plus loin atteint, jamais le temps qu'une page reste
à l'écran. Un objectif de quantité est compté dans cette unité.

## Le pourcentage d'achèvement

Sous 100, un livre compte comme terminé dès que le lecteur dépasse ce pourcentage : pour les livres de règles dont
l'index ou les annexes sont rarement atteints. Il est donné à `Progress::record()` pour chaque position.

## L'étagère

- `config` lit `shelf.books`, indexé par l'identifiant de chaque document, comme `InMemoryBookShelf::fromArray()` les
  lit : `pages`, null ou de 1 à 100 000, et jusqu'à 15 `facts`, des booléens, des entiers ou des chaînes d'au plus
  100 octets, `unit` étant réservé. Un identifiant garde ses tirets.

  ```yaml
  shelf:
      books:
          core-rules: { pages: 320, facts: { system: dnd5e, local_author: true } }
          short-story: { facts: { genre: horror } }
  ```

- `doctrine` garde les livres dans `tilttek_reading_book` ; l'application les ajoute, les remplace et les retire par
  `DbalBookShelf` ([Les lectures en base de données](database.md#létagère-en-base-de-données)). Il exige
  `store: doctrine`.
- `service` nomme le catalogue de l'application, une implémentation de `Tilttek\ReadingQuests\BookShelfInterface`.

`shelf.books` est refusé avec une autre source, pour qu'une liste qui serait ignorée ne reste pas dans la configuration.

## Ce que le conteneur refuse

Le conteneur ne compile pas, et en dit la raison, pour un livre hors de ses bornes, une vitesse hors de 1 à 100 000, un
fuseau horaire que PHP ne connaît pas, une source `service` sans son service, une étagère `doctrine` avec
`store: memory`, ou un genre de membre qui n'est pas de 1 à 64 lettres minuscules, chiffres, `_`, `.` ou `-`, et qui ne
commence pas par une lettre.
