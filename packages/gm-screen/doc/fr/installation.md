<!-- phil-dev source-sha256=ff0aa79e68afe3f69fd3c8c2b71e5bf2ad76da2f9be92950fe6f40ddd6524cfb -->
# Installation

```sh
composer require tilttek/gm-screen
```

Le paquet exige PHP 8.5 ou une version plus récente, avec `ext-mbstring`, qui compte les caractères des textes. Il
requiert `tilttek/reference-tables` et `tilttek/conditions`, dont ses adaptateurs lisent les catalogues.

Une application donne à `GmScreens` :

- un `Contract\ScreenStore` qui conserve les écrans dans sa base de données ;
- un `Contract\TableIndex` : `Adapter\ReferenceTablesIndex` sur le `TableCatalogue` que l'application construit une
  fois, ou un index à elle ;
- un `Contract\ConditionIndex` : `Adapter\ConditionsIndex` sur le `ConditionCatalogue` de son système, ou un index à
  elle ;
- un `Contract\ScreenObserver`, pour envoyer ses messages, ou rien.

Le service ne garde aucun état entre les appels, et les adaptateurs ne font que lire des catalogues qui sont de simples
données : une seule instance sert donc chaque requête d'un *worker* de longue durée. `Store\InMemoryScreenStore` garde
les écrans en mémoire, pour les tests.
