<!-- phil-dev source-sha256=56f8c0feafd7b2deca7930f2ade8b99dc3f7729718dd8dff8243a386c498f235 -->
# Référence

| Type | Rôle |
|---|---|
| `Badge` | Une reconnaissance : code, textes, image, critère, répétable, caché, révocable, palier, ensemble, archivé, brouillon |
| `Tier` | La série et le rang d'un badge |
| `BadgeSet` | Un ensemble de badges complétés ensemble : code, version, additionnel, paliers et récompenses de `tilttek/sets` |
| `Catalog` | Les badges et les ensembles de l'application, leurs feuilles par chemin, leurs séries, les verbes qu'ils lisent, les définitions des ensembles |
| `Progress` | L'avancement d'un membre vers un badge |
| `Standing` | Un badge, la progression d'un membre et le nombre de fois où il le détient |
| `Contribution` | Ce qu'une activité a apporté à un critère d'un badge |
| `Award` | Un badge que détient un membre, avec son numéro, son moment, sa cause et s'il a été attribué à la main |
| `Profile` | Ce que montre un membre : badges, vitrine, titre |
| `Showcase` | Ce que tout le monde peut voir des badges d'un membre |
| `Erasure` | Ce que l'effacement d'un membre a supprimé |
| `Evaluator` | Lit la progression d'un membre à partir des contributions et des mesures |
| `BadgeProjection` | La projection de `tilttek/activity` qui attribue et retire les badges |
| `Badges` | Ce qu'appelle l'application : attributions, progression, profil, vitrine, partage, consentements, effacement |
| `BadgeSets` | Les ensembles de badges définis dans `tilttek/sets`, la progression d'un membre, la complétion du catalogue |
| `SetRecorder` | L'observateur qui consigne l'ensemble de chaque badge que la projection attribue |
| `Census`, `Rarity`, `RarityScale` | La rareté de chaque badge parmi les membres actifs, et la vérification avant qu'un badge quitte le catalogue |
| `Contract\Team` | Qui essaie les badges en brouillon |
| `Contract\Holders` | Combien de membres sont actifs, et combien détiennent un badge |
| `AwardObserver` | Averti quand un badge est gagné ou retiré |
| `Measures` | Les valeurs que l'application mesure pour ses membres |
| `ShareChannel` | L'endroit où un membre partage un succès |
| `Criterion\Criterion`, `Criterion\Leaf`, `Criterion\Reading` | Un critère, un critère qui lit l'activité, ce qu'a apporté l'activité d'un membre |
| `Criterion\Scope` | Les verbes, le contexte et la période que lit une feuille |
| `Criterion\Count`, `Total`, `Streak`, `Measure`, `Manual`, `AtLeast` | Les sortes de critères |
| `Criterion\CriterionReader` | Un critère à partir de valeurs simples |
| `Store\ProgressStore`, `AwardStore`, `ProfileStore`, `GrantStore` | L'endroit où la bibliothèque garde son état |
| `Store\InMemory*Store`, `Store\InMemoryHolders` | Les stockages et les comptes en mémoire |
| `Exception\BadgesException` et ses exceptions | Voir [Exceptions](exceptions.md) |
