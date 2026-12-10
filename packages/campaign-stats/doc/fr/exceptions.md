<!-- phil-dev source-sha256=0323d4492473c8baa430ae02b1f39e5994b6c5125fdd31beeb3684a0cff1147c -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\CampaignStatsExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Lancée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidCampaignStats` | Un identifiant n'a pas 1 à 128 caractères ASCII imprimables sans espace ; un libellé est vide, fait d'espaces seulement, dépasse 200 caractères, tient sur plus d'une ligne ou n'est pas en UTF-8 ; une séance dure 0 ou plus de 1 440 minutes, accueille plus de 100 joueurs ou un joueur deux fois ; un dé a moins de 2 ou plus de 1 000 faces, ou un résultat hors de ses faces ; une période finit avant de commencer ; la borne des éléments lus sort de 1 à 10 000. Étend `InvalidArgumentException`. | `The minutes of a session is 1 to 1440, not 0.` |
| `Exception\PrivateLuck` | `luckOf()` reçoit la demande de la chance d'un joueur par quelqu'un d'autre. Étend `DomainException`. | `The luck of the player "ana" is visible to that player alone.` |
