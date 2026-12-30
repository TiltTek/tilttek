<!-- phil-dev source-sha256=5463f9af92cd68fc6f2557758c866e15d96dbead667bdb41b50bbe0669bec2c1 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Lister les participants d'une partie | Implémentez `Contract\Roster` à partir de vos inscriptions. |
| Donner d'autres attributs aux règles | Passez votre `CredentialAttributes` à `CheckinBundle\LarpCredentialAttributes` en `$others` ; la clé `larp` est celle de la bibliothèque. |
| Garder les règles | Gardez la forme qu'écrit `EntryRulebook::toArray()`, et relisez-la avec `fromArray()`. |
| Écrire une règle que la bibliothèque n'offre pas | Donnez au bundle votre propre `AdmissionRules`, qui lit `attributes['larp']`, et retombez sur `RulebookAdmissionRules`. |
| Expliquer un refus dans la langue du jeu | Traduisez la valeur de chaque `EntryRefusal`. |
| Donner l'expérience à tilttek/progression | Implémentez `Progression\ExperienceSubjects` à partir de vos inscriptions. |
| Garder l'expérience ailleurs | Écrivez l'`ExperienceAward` là où vous gardez l'expérience, une fois par partie. |
