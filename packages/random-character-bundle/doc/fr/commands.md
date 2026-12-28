<!-- phil-dev source-sha256=19d9972616f8680e368e4ce0e0525ebaba4bbafc2da233b28d3e8d1bce79ab0d -->
# Commandes

```bash
php bin/console tilttek:random-character:check
```

Elle lit chaque document des règles dans son fichier, pas dans le cache, et liste par fichier :

- un document qui ne peut pas être lu, avec l'emplacement de sa première erreur ;
- des règles dont la clé est déjà dans un autre document ;
- un système inconnu, un attribut qu'il n'a pas, des valeurs fixes ou achetées hors de leurs bornes, un total minimum que
  les bornes ne permettent pas ;
- un champ qui tire d'un générateur inexistant.

Elle sort avec 1 quand elle trouve un problème : lancez-la dans l'intégration continue, et avant un déploiement. Un
générateur nommé par un autre champ, `names.{lineage}`, n'est connu qu'au tirage d'un personnage : la commande ne le
vérifie pas.

`tilttek:generator:validate`, de `tilttek/generator-bundle`, vérifie les listes et les générateurs eux-mêmes.
