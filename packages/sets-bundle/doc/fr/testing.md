<!-- phil-dev source-sha256=e9e1355108e8a56cdab6bdb1111557b091b690433f9503b0d6fb1f2feabb540b -->
# Tests

La suite unitaire, sous `tests/Unit`, construit le conteneur du bundle sans noyau : les services par défaut et ceux
d'une configuration, les stockages en mémoire, le recul, une intégration laissée de côté quand son composant manque, le
planificateur désactivé, les bornes refusées ; la commande, avec sa limite, son détenteur, un gestionnaire qui échoue et
un détenteur illisible ; le message, son *handler* et le planificateur, avec son intervalle et sa limite ; les options
que le bundle ajoute en tête de `scheduler.schedules.tilttek_sets`, et les options de l'application qui passent
par-dessus.

La suite fonctionnelle, sous `tests/Functional`, démarre une application avec FrameworkBundle, Messenger et le
Scheduler : une complétion enregistrée et annoncée, la commande trouvée par la console, le transport du planificateur et
le message traité par son *handler*, et le planificateur muni d'un état par `scheduler.schedules`.

Dans une application, `InMemoryDefinitionStore` et `InMemoryCompletionStore`, les stockages par défaut quand aucun n'est
nommé, tiennent les tests loin d'une base de données.
