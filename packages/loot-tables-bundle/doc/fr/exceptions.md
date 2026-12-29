<!-- phil-dev source-sha256=65ec1dee41bbbc3f462a74d8b12a84067d664a55f4141a1c0fdc11e4fb5b570a -->
# Exceptions

| Exception | Levée quand |
|---|---|
| `Domain\Exception\LootDrawRefused` (`DomainException`) | On demande de tirer une unité jamais engagée alors qu'un engagement est exigé ; un tirage est révélé ou saisi deux fois, ou révélé à partir d'un autre germe ou d'une boîte changée depuis que son engagement a été montré (un nouvel engagement est alors offert) ; un tirage attend la réponse de l'acheteur à un nouvel engagement, ou un tirage refusé est tiré ; une réponse est donnée sans nouvel engagement qui l'attende, ou un nouvel engagement réutilise un germe du tirage ; un tirage a changé depuis sa lecture, comme quand deux réponses sont données en même temps ; l'unité d'un refus n'a plus de commande, de ligne ou de paiement terminé auquel il reste sa part ; une option de texte n'a pas de liste dont un dé peut tirer ; des dés physiques sont saisis pour une ligne ou une option qui n'est pas une boîte qui reste à tirer, ou sans un code par unité |
| `LogicException` | `LootReengagements::refuse()` sans les remboursements et les paiements du noyau du commerce, qu'il enregistre avec DoctrineBundle |
| `Tilttek\LootTables\Exception\InvalidLoot` | La configuration déclare une table ou une boîte que la bibliothèque refuse, à la compilation du conteneur |
| `Tilttek\LootTables\Exception\InvalidCode` | Un code de boutique saisi à une caisse ne se lit pas comme les dés de sa boîte |
| `Tilttek\LootTables\Exception\UnknownLoot` | Un tirage nomme une boîte que le catalogue ne contient plus |

Une `LootDrawRefused` levée pendant que la commande est passée (une option de texte sans liste dont tirer) sort de la
transition `place` du workflow : la commande ne doit pas être enregistrée comme passée.

Le noyau du commerce refuse avec son propre `DrawRefused` une commande non payée, ou une option dont aucun service ne
prend en charge le tireur.
