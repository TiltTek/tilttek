<!-- phil-dev source-sha256=703b0f7bf4700f632117fc3535677c2c5c24fa16ac9e48b9350faf4b083b9127 -->
# Exceptions

Les exceptions propres au bundle sont celles de l'accès à l'API et des états et de leurs clés ; les autres sont celles de
`tilttek/generator`, que les commandes écrivent et auxquelles l'API répond.

| Exception | Quand | Réponse de l'API |
|---|---|---|
| `Application\Exception\AccessDenied` | Un jeton absent ou inconnu (`tokenMissing`), ou un générateur qui n'est pas ouvert au client | 401, ou 403 |
| `Application\Exception\InvalidDrawRequest` | Un nombre, une unicité, un germe ou un état illisible | 400 |
| `Application\Exception\InvalidStateKey` | Une clé de `MemoryTables` ou de `--key` vide ou de plus de 200 caractères | — |
| `Application\Exception\StateNotKept` | Un état que son stockage n'a pas pu garder ou oublier, comme un *pool* de cache qui n'écrit pas ; le message nomme le générateur, jamais la clé | — |
| `Tilttek\Generator\Exception\UnknownGenerator` | Un générateur qui n'existe pas | 404 |
| Toute autre `Tilttek\Generator\Exception\GeneratorException` | Un tirage qui échoue | 422 |

Un catalogue invalide (`InvalidDefinition` ou `InvalidCatalog`) échoue là où le générateur est construit pour la
première fois : le premier gabarit qui appelle `tilttek_draw`, la première requête à l'API, ou la commande, qui énumère
ses problèmes. `tilttek:generator:validate` les trouve avant.
