<!-- phil-dev source-sha256=7b53ebe51427407ac987522ca9e27d481b5ce1bdfff9952b14590a9e8b297e84 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Jouer selon les règles de voyage de votre système | Construisez vos propres `TravelRules`, avec votre identifiant, une version, vos allures et vos dangers. |
| Changer vos règles | Publiez-les sous une nouvelle version, et gardez l'ancienne pour rejouer les voyages qu'elle a planifiés. |
| Ajouter des terrains et des transports | Nommez vos terrains avec vos propres slugs, et construisez un `Transport` avec un coût pour chaque terrain qu'il franchit. |
| Nommer et décrire les dangers | Traduisez et décrivez chaque danger par son identifiant dans l'application. |
| Donner une mémoire aux dangers | Donnez aux règles une `HazardTable`, dont les cases nomment les dangers et mènent d'une étape à la suivante. |
| Enregistrer un voyage | Gardez l'identifiant et la version des règles, la graine, les tronçons, l'identifiant du transport, l'allure, les voyageurs, le départ, la fatigue de départ et la case de départ ; planifiez-le de nouveau pour le relire. |
| Avancer un calendrier | Passez `Journey::days()`, ou les minutes fictives, au calendrier de la campagne. |
| Planifier la suite d'un voyage | `Planner::continueFrom()` après la dernière étape jouée, avec la nouvelle allure ou le nouveau transport. |

Le tirage de chaque étape — `Xoshiro256**` amorcé par le SHA-256 de l'identifiant des règles, de leur version, de la
graine et du numéro de l'étape, joints par des octets nuls, avec le mouvement d'une table de dangers après le jet de
chance — et le découpage des étapes en entiers font partie du
comportement : un changement de l'un ou de l'autre changerait les étapes d'un voyage enregistré, et serait dit dans le
CHANGELOG.
