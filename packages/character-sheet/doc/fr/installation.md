<!-- phil-dev source-sha256=42d635b0d1300af7d76b6f19b8d4089234be8739bc91a0169e700fff6e3899a4 -->
# Installation

```sh
composer require tilttek/character-sheet
```

Le paquet exige PHP 8.5 ou une version plus récente et `tilttek/rpg-systems`, dont les systèmes de jeu donnent aux
feuilles leurs attributs et leurs bornes.

Une application donne à `CharacterSheets` :

- un `Contract\SheetStore` qui garde les feuilles dans sa base de données ;
- un `Contract\RuleBook` qui donne les `SheetRules` de chaque système qu'elle connaît, tel `Rules\StaticRuleBook`,
  construit une fois à partir des systèmes que lit `tilttek/rpg-systems` ;
- un `Contract\SheetObserver`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels : une seule instance sert donc toutes les requêtes d'un *worker* de
longue durée. Les règles tiennent le système et ses formules analysées : construisez-les une fois, au réchauffement,
plutôt qu'à chaque requête.

`Store\InMemorySheetStore` garde les feuilles en mémoire, pour les tests.
