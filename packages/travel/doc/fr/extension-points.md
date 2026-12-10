<!-- phil-dev source-sha256=15657af26204a69e8805a87fe901b656d7c02b4381647130f873ef7a514319e1 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Jouer selon les règles de voyage de votre système | Construisez vos propres `TravelRules`, avec votre identifiant, une version, vos allures et vos dangers. |
| Changer vos règles | Publiez-les sous une nouvelle version, et gardez l'ancienne pour rejouer les voyages qu'elle a planifiés. |
| Ajouter des terrains et des transports | Nommez vos terrains avec vos propres slugs, et construisez un `Transport` avec un coût pour chaque terrain qu'il franchit. |
| Nommer et décrire les dangers | Traduisez et décrivez chaque danger par son identifiant dans l'application. |
| Enregistrer un voyage | Gardez l'identifiant et la version des règles, la graine, les tronçons, l'identifiant du transport, l'allure, les voyageurs, le départ et la fatigue de départ ; planifiez-le de nouveau pour le relire. |
| Avancer un calendrier | Passez `Journey::days()`, ou les minutes fictives, au calendrier de la campagne. |
| Planifier la suite d'un voyage | `Planner::continueFrom()` après la dernière étape jouée, avec la nouvelle allure ou le nouveau transport. |

Le tirage de chaque étape — `Xoshiro256**` amorcé par le SHA-256 de l'identifiant des règles, de leur version, de la
graine et du numéro de l'étape, joints par des octets nuls — et le découpage des étapes en entiers font partie du
comportement : un changement de l'un ou de l'autre changerait les étapes d'un voyage enregistré, et serait dit dans le
CHANGELOG.
