<!-- phil-dev source-sha256=c1094cc5cb7834fce9fea0e9c0f103d1e1d71c265d921b6a7123c7c5b7eac1da -->
# Configuration

```yaml
# config/packages/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    entity_manager: default
    contest_access: App\Contest\Access
    contestant_directory: App\Contest\Members
    badge_reader: App\Contest\Badges
    music_library: App\Contest\Music
    vote_secret: '%kernel.secret%'
    layout: base.html.twig
```

| Option | Défaut | Ce qu'elle fait |
|---|---|---|
| `entity_manager` | `default` | Le gestionnaire d'entités dont la connexion tient les tables. |
| `contest_access` | aucun | Qui regarde et ce qu'il organise. Sans lui, tout le monde est un visiteur. |
| `contestant_directory` | aucun | Les noms, les compagnons et les juges. Sans lui, les inscriptions sont en solo et il n'y a pas de juge. |
| `badge_reader` | aucun | Les badges du vote du public. Sans lui, pas de vote du public. |
| `music_library` | aucun | Où va la musique. Sans lui, le formulaire n'en demande pas. |
| `vote_secret` | `%kernel.secret%` | Ce qui sert à hacher les badges. Ne le changez pas pendant un vote : les badges pourraient revoter. S'il est vide et que `badge_reader` est réglé, les pages d'un concours répondent une erreur. |
| `layout` | `base.html.twig` | Le gabarit que les pages étendent, avec les blocs `title` et `body`. |
