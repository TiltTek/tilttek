<!-- phil-dev source-sha256=8ab1007a63cb6124467d608397932472c17c1d2cca2018e9fcc33407042bccf3 -->
# Exceptions

Le bundle lève les exceptions de la bibliothèque — voir `doc/exceptions.md` de `tilttek/badges` — ainsi que :

| Exception | Quand |
|---|---|
| `Symfony\Component\Config\Definition\Exception\InvalidConfigurationException` | Une valeur de configuration hors de ses bornes, ou Open Badges activé sans que `PhilOpenBadgesBundle` soit enregistré ou sans l'URL de la réalisation |
| `Tilttek\Badges\Exception\InvalidBadge` | À la compilation du conteneur, un badge ou un fuseau horaire de la configuration qui n'est pas cohérent |
| `Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken` | MySQL ou MariaDB doit garder un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé sous la même clé ; une projection le journalise et continue |
| `UnexpectedValueException` | Une ligne dont une colonne ne contient pas le type qu'écrivent les stockages |
