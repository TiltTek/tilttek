<!-- phil-dev source-sha256=5fc37adae1431441f931731e272db9c96b7bb940e467518745c1d12b0a340731 -->
# Exceptions

Le bundle lève les exceptions de la bibliothèque — voir `doc/exceptions.md` de `tilttek/badges` — ainsi que :

| Exception | Quand |
|---|---|
| `Symfony\Component\Config\Definition\Exception\InvalidConfigurationException` | Une valeur de configuration hors de ses bornes, un badge dont un réglage demande un service absent, ou Open Badges activé sans que `PhilOpenBadgesBundle` soit enregistré ou sans l'URL de la réalisation, ou les codes QR activés sans leur clé, leur route de connexion ou un service qu'ils demandent |
| `Tilttek\Badges\Exception\InvalidBadge` | À la compilation du conteneur, un badge ou un fuseau horaire de la configuration qui n'est pas cohérent ; à l'exécution, une clé des codes QR de moins de 32 octets |
| `Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken` | MySQL ou MariaDB doit garder un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé sous la même clé ; une projection le journalise et continue |
| `UnexpectedValueException` | Une ligne dont une colonne ne contient pas le type qu'écrivent les stockages |
