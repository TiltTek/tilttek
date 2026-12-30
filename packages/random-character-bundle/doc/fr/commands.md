<!-- phil-dev source-sha256=da46f3795dfeb4caa3ccbacd39db32a94d8022babef1822c8ac415b0f0670017 -->
# Commandes

```bash
php bin/console tilttek:random-character:check
```

Elle lit chaque document des règles dans son fichier, pas dans le cache, et liste par fichier :

- un document qui ne peut pas être lu, avec l'emplacement de sa première erreur ;
- des règles dont la clé est déjà dans un autre document ;
- un système inconnu, un attribut qu'il n'a pas, des valeurs fixes ou achetées hors de leurs bornes, un total minimum que
  les bornes ne permettent pas ;
- un champ qui tire d'un générateur inexistant ;
- plus de 1 000 règles de création en tout, que l'application refuserait de lire.

Elle sort avec 1 quand elle trouve un problème : lancez-la dans l'intégration continue, et avant un déploiement. Un
générateur nommé par un autre champ, `names.{lineage}`, n'est connu qu'au tirage d'un personnage : la commande ne le
vérifie pas.

`tilttek:generator:validate`, de `tilttek/generator-bundle`, vérifie les listes et les générateurs eux-mêmes.
