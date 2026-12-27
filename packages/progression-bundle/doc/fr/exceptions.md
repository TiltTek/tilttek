<!-- phil-dev source-sha256=73bc0037d63d660dceaa4ce243831746bf72b7a637a1137e533cc67d4889b251 -->
# Exceptions

| Exception | Levée quand |
|---|---|
| `Symfony\Component\Config\Definition\Exception\InvalidConfigurationException` | Une option est du mauvais genre ou hors limites |
| `Tilttek\Progression\Exception\InvalidProgression` | Une piste, une courbe, un jalon, une série ou un fuseau horaire est incohérent, à la compilation du conteneur |
| `Tilttek\Progression\Exception\UnknownTrack`, `UnknownStreak` | Un gabarit ou un service demande une piste ou une série qui n'existe pas |
| `Tilttek\ProgressionBundle\Infrastructure\Exception\IdentifierTaken` | MySQL ou MariaDB doit garder un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé sous la même clé ; une projection le journalise et continue |
| `UnexpectedValueException` | Une ligne d'une table contient une valeur d'un autre type que sa colonne : une base modifiée à la main |
