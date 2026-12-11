<!-- phil-dev source-sha256=cc8723dcf87738be63ac4e64d202af429812ae1153848f9f38052215923ecd6b -->
# Exceptions

Le bundle lève les exceptions de la bibliothèque (`Tilttek\Activity\Exception\ActivityException`) : `InvalidActivity`
pour un motif de verbe ou une règle erronés dans la configuration, à la compilation du conteneur, ainsi que
`UnknownVerb`, `RefusedActivity`, `IdempotencyConflict`, `UnknownProjection` et `InvalidProjection`, comme le fait la
bibliothèque. Les siennes :

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `UnexpectedValueException` | Une ligne du journal ou un point de reprise ne se lit pas | `A context column holds JSON that is not an object.` |
| `LogicException` | Une entrée n'est ni écrite ni trouvée après son insertion, ce que seule une table brisée peut causer | `The recorded entry of the key "k" is neither written nor found.` |
| `InvalidConfigurationException` | `store` n'est ni `doctrine` ni `memory`, `batch_size` est inférieur à 1, la `source` d'une règle est inconnue, ou il manque à un abonnement son `url`, son `secret` ou ses `verbs` | Le message de Symfony |
| `InvalidArgumentException` | Le nom d'un abonnement n'en est pas un, son adresse n'est pas en `https`, ou un membre hors jeu n'est pas une référence, à la compilation du conteneur ; une configuration importée ne se lit pas | `"Discord" is not a subscription name: 1 to 64 lower-case letters, digits, "_" or "-", starting with a letter.` |
| `LogicException` | Des abonnements sont configurés sans `symfony/webhook` ni `symfony/messenger` | `Webhook subscriptions are sent by the Webhook component through Messenger: composer require symfony/webhook symfony/messenger.` |
