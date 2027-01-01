<!-- phil-dev source-sha256=f6f10a06a8d226c3ad7b379e6c6d479b3ca3e560dfa0f30c4cf9477fa2f77563 -->
# Exceptions

Le bundle lève les exceptions de la bibliothèque — voir `doc/exceptions.md` de `tilttek/badges` — ainsi que :

| Exception | Quand |
|---|---|
| `Symfony\Component\Config\Definition\Exception\InvalidConfigurationException` | Une valeur de configuration hors de ses bornes, un badge dont un réglage demande un service absent, ou Open Badges activé sans que `PhilOpenBadgesBundle` soit enregistré ou sans l'URL de la réalisation |
| `Tilttek\Badges\Exception\InvalidBadge` | À la compilation du conteneur, un badge ou un fuseau horaire de la configuration qui n'est pas cohérent |
| `Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken` | MySQL ou MariaDB doit garder un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé sous la même clé ; une projection le journalise et continue |
| `UnexpectedValueException` | Une ligne dont une colonne ne contient pas le type qu'écrivent les stockages |
