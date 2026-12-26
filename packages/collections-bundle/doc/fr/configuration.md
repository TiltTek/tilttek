<!-- phil-dev source-sha256=7b5bea83eb8f0af55f18af8130c0c3d38aee88d11e044194d06d6e25c8fb739c -->
# Configuration

```yaml
tilttek_collections:
    store: doctrine              # or memory, for tests
    connection: default          # the Doctrine DBAL connection
    timezone: UTC                # the timezone of the calendar of the item of the day
    locale: '%kernel.default_locale%' # the locale the dice a member rolls are named in
    catalog: configuration       # or doctrine: the catalog in tilttek_collections_definition
    rarities: { common: 70, rare: { weight: 25 }, legendary: 5 }
    items:
        pirate: { name: { en: Pirate, fr: Pirate }, rarity: rare, sets: [crew], image: /img/pirate.webp, description: Sails the seas. }
        ember-d6: { name: Ember d6, rarity: common, sets: [ember], die: { sides: 6, color: '#c0392b', material: resin } }
        medal: { name: Medal, rarity: rare, tradable: false }
    sets:
        crew: { name: The crew, kind: plain, rewards: [{ kind: points, code: xp, amount: 50 }], foil_rewards: [{ kind: badge, code: shiny-crew }], levels: [[{ kind: points, code: xp, amount: 10 }], []], version: 1 }
        ember: { name: Ember dice, kind: base }
    packs:
        booster: { name: Booster, size: 5, sets: [crew], weights: { common: 80, rare: 20 }, foil_chance: 100 }
    daily:
        enabled: false           # whether the activity gives the item of the day
        verbs: []                # the verb patterns of the activity that counts as coming by
        salt: '%env(COLLECTIONS_DAILY_SALT)%' # a secret of 32 bytes or more; derived from kernel.secret when left out
        sets: []                 # the sets the free days draw from; every item when none is named
        dates: { '10-31': pumpkin, '2026-12-25': star }
        computed: [{ rule: easter, item: egg }, { rule: 'fourth thursday of november', item: turkey, days: 4 }]
        projection: collections.daily
    loot:
        enabled: false           # whether the activity drops items
        rules: [{ verb: 'quest.completed', chance: 2500, sets: [crew], weights: { common: 3, rare: 1 } }] # chance in ten-thousandths
        daily_cap: 3             # the most items the activity drops per member and day, 1 to 100
        salt: '%env(COLLECTIONS_LOOT_SALT)%' # a secret of 32 bytes or more; derived from kernel.secret when left out
        projection: collections.loot
    translation_domain: tilttek_collections
    privacy:
        member_kind: member      # the kind of the member a data subject of phil/privacy-bundle stands for
```

Les clés de `rarities`, `items`, `sets`, `packs` et `daily.dates` sont gardées telles qu'écrites, tirets compris. Les
définitions sont celles que lit `CatalogReader`, telles que les décrit la page du catalogue de `tilttek/collections`.

**Ce qui échoue à la compilation du conteneur :** une définition ou une référence erronée dans le catalogue, un fuseau
horaire qui n'en est pas un, une date fixe qui n'en est pas une, une date calculée que `phil/almanac` ne sait pas lire
— ou toute date calculée sans `phil/almanac` —, un catalogue configuré ici avec `catalog: doctrine`, un objet du
jour activé sans verbes, un butin activé sans règles, et une règle de butin dont le verbe, les ensembles ou les poids
sont refusés.

Le `salt` est un secret : qui le connaît, avec le catalogue, calcule l'objet de chaque jour à venir. Donnez-lui au moins
32 octets aléatoires tirés d'une variable d'environnement ou d'un secret, ou omettez-le : le sel est alors dérivé de
`kernel.secret` par HKDF, pour ce seul usage, et un `APP_SECRET` vide est refusé dès que le sel est nécessaire. Un
`salt` de moins de 32 octets est refusé : à la compilation du conteneur s'il est écrit dans la configuration, au premier
tirage s'il vient d'une variable d'environnement, dont la valeur n'est pas connue avant. Changez le `salt`, et les jours
libres du calendrier tirent d'autres objets ; les jours déjà générés gardent les leurs.

Le `salt` du butin est lui aussi un secret : qui le connaît calcule quelle activité fait tomber quoi. Publiez son
SHA-256, `ActivityLoot::commitment()`, avant de vous en servir, et révélez-le quand vous le changez, pour que les
membres puissent vérifier leurs objets tombés : donnez-lui un `salt` propre à chaque saison, car un sel dérivé ne change
qu'avec `APP_SECRET`. Ses règles, son plafond et son tirage sont ceux de la page du butin de `tilttek/collections`. Avec
le butin activé, `ActivityLoot` et `LootProjection` sont des services, la projection étiquetée pour
`tilttek/activity-bundle`. Les ensembles refaits à niveaux demandent `tilttek/sets-bundle` : enregistrez
`Tilttek\Collections\Level\SetLevels` avec `Collections` et son `Sets`, et appelez `define()` une fois le catalogue
changé.

**Ne révélez jamais le sel que dérivait une version antérieure :** omis, le `salt` du butin était, jusqu'à la
0.3.0-alpha, `tilttek_collections.loot:` suivi de `kernel.secret` en clair. Si vous l'avez révélé, changez `APP_SECRET`
maintenant : qui l'a lu peut forger ce que Symfony signe avec ce secret, comme des adresses signées et des témoins « se
souvenir de moi ». Si vous n'avez publié que son engagement, changez aussi `APP_SECRET` s'il est court ou facile à
deviner, car il peut être cherché hors ligne.

Les services ne gardent aucun état entre les requêtes : ils sont sûrs dans un *worker*. Les stockages en mémoire, pour
les tests, se vident quand le noyau se réinitialise.
