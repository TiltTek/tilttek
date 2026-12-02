<!-- phil-dev source-sha256=a4b2b6788df9d722d36e512865a36fc78e2a71d7aff9a8e4ebef51927a105a32 -->
# Exceptions

Toutes les exceptions de la bibliothèque implémentent `Exception\JournalExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidJournal` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, un titre, un texte, un nom, deux blocs de même identifiant, 200 blocs ou 200 mentions, une entrée de personnage ou de partie sans son sujet, une entrée publiée sans son heure, une version négative, un texte qui n'est pas en UTF-8, une liste de membres vide, trop longue ou qui contient une personne deux fois, un patron de lien sans son `%s`. |
| `Exception\JournalRefused` | `DomainException` | Un appel bien formé mais non permis : une entrée publiée sans blocs ou avec un bloc encore proposé, un bloc proposé écrit dans une entrée publiée, un bloc à accepter que l'entrée ne contient pas, un secret qui n'est pas de la campagne, un journal de 10 000 entrées, une séance de plus de 200 événements, un brouillon assemblé sans source d'événements. |
| `Exception\EntryNotFound` | `RuntimeException` | Aucune entrée n'a cet identifiant ; ou, pour un lecteur, l'entrée appartient à un autre journal, le lecteur n'est pas dans son public, ou c'est un brouillon que le lecteur n'a ni écrit ni dirigé. |
| `Exception\JournalConflict` | `RuntimeException` | L'entrée a changé depuis la version sur laquelle le changement a été fait : rien n'est conservé, et le changement est refait sur l'entrée relue. |

Les messages nomment des identifiants, jamais le texte d'un bloc ni un titre. Une `EntryNotFound` levée pour un lecteur
se lit de la même façon, que l'entrée soit absente ou gardée à l'abri de ce lecteur.
