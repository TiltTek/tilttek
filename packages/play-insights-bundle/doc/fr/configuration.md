<!-- phil-dev source-sha256=dc277b2b7f9fdd5f1f6b623f2e147fcaedbc07417d0cb4934d71a5f2cf74ac3e -->
# Configuration

La configuration du bundle se trouve sous `tilttek_play_insights` :

```yaml
# config/packages/tilttek_play_insights.yaml
tilttek_play_insights:
    enabled: true
    store: doctrine
    connection: default
    time_zone: America/Toronto
```

| Option | Défaut | Ce qu'elle fait |
|---|---|---|
| `enabled` | `true` | Inscrit les services du bundle ; `false` n'en inscrit aucun. |
| `store` | `doctrine` | Où les comptes sont gardés : `doctrine`, ou `memory` pour les tests, où ils durent autant que le processus. |
| `connection` | `default` | La connexion Doctrine DBAL des comptes, et celle dont le schéma reçoit leur table. |
| `time_zone` | `UTC` | Le fuseau des jours par lesquels les comptes sont gardés ; un nom de la base IANA, refusé sinon. |

Un compte appartient au jour de son moment dans `time_zone` : un badge débloqué à 3 h UTC est compté la veille dans
`America/Toronto`. Choisissez le fuseau où les rapports se lisent — celui de `phil/reporting-bundle` — pour que les
jours d'une période soient ceux du lecteur.
