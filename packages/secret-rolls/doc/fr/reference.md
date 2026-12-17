<!-- phil-dev source-sha256=c056a33f41ac920e9d0fbe049cf7d3522368cd52a88c74e48ad0b33b2bafc1b6 -->
# Référence

| Type | Rôle |
|---|---|
| `SecretRolls` | Lance hors de vue dans un mode, révèle, clôt une scène, dit ce qu'une personne voit, donne le journal et les jets scellés |
| `HiddenRoll` | Un jet scellé : son ouverture, qui l'a lancé, quand et dans quel mode ; écrit et relu en valeurs simples |
| `RollMode` | Qui voit un jet avant sa révélation : public, meneur, aveugle ou pour soi ; lu d'une commande de clavardage |
| `RollOpening` | Tout ce qu'un jet est : identifiant, scène, position, expression, arrondi, germe, résultat et contexte |
| `RollCommitment` | Le SHA-256 d'une ouverture, comparé en temps constant |
| `RollVerifier` | Vérifie une ouverture avec son engagement et la relance à partir de son germe |
| `Journal\SceneJournal` | Le journal public d'une scène : son état, ses jets retenus, sa vérification et son export JSON |
| `Journal\JournalEntry` | Une entrée du journal, chaînée à la précédente par son empreinte |
| `Journal\JournalHead` | Où en est un journal sans ses entrées : sa longueur, sa dernière empreinte, s'il est clos |
| `Journal\EntryKind` | `Committed`, `Revealed` ou `Closed` |
| `Contract\SecretRollStore` | Où les journaux et les jets scellés sont gardés |
| `Contract\JournalPublisher` | Informé de chaque entrée ajoutée |
| `Store\InMemorySecretRollStore` | Le dépôt de stockage en mémoire, pour les tests et les scripts |
| `Store\NoPublisher` | Le publicateur qui ne pousse rien |
| `Exception\SecretRollsException` | L'interface de chaque exception de la bibliothèque |
| `Exception\InvalidSecretRoll` | Une valeur ou un document que la bibliothèque refuse |
| `Exception\SecretRollRefused` | Une étape que le journal d'une scène n'autorise pas |
| `Exception\JournalConflict` | Deux écrivains ont ajouté à un journal en même temps |

`Encoding` et `Instant` sont internes : les vérifications, le JSON canonique et la seule façon dont la bibliothèque
écrit une heure.
