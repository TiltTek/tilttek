<!-- phil-dev source-sha256=931a47206acc1800c25b01207c0ffdc4e9f520278445181f6574e339e2dd2c78 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/sets-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.1-alpha.

### Modifié

- Exige `tilttek/sets` 0.4, la version mineure qui sort avec lui, et aucune plus ancienne.

### Corrigé

- `tilttek:sets:deliver` écrit « 1 completion », et ne répète plus la référence du détenteur.

### Sécurité

- `tilttek:sets:deliver` nomme la classe de l'exception levée par un gestionnaire, et non plus son message, qui peut
  contenir des données personnelles ; `-v` le montre.

## 0.1.0-alpha - 2026-11-27

La première version est 0.1.0-alpha, pas encore publiée.

### Ajouté

- `TilttekSetsBundle` et sa configuration : les services des stockages des définitions et des complétions, en mémoire
  quand aucun n'est nommé ; l'horloge ; le délai d'attente progressif d'un détenteur dont la remise a échoué — premier
  délai, plus long délai, échecs signalés — ; et la planification — intervalle, limite —, qui peut être désactivée.
- Le service `Sets`, public, sur le répartiteur d'événements de l'application et le délai d'attente progressif
  configuré.
- La commande `tilttek:sets:deliver` : les complétions non remises des détenteurs qui attendent depuis le plus
  longtemps, au plus `--limit`, ou toutes celles du détenteur que nomme `--holder` ; elle échoue, en disant combien ont
  été remises, quand un gestionnaire a levé une exception. Enregistrée quand `symfony/console` est installé.
- Le message `DeliverPendingCompletions`, qui ne porte qu'une limite, et son *handler*. Enregistrés quand
  `symfony/messenger` est installé.
- La planification `tilttek_sets`, qui envoie ce message toutes les cinq minutes par défaut. Enregistrée quand
  `symfony/scheduler` est installé. Le bundle ajoute en tête `stateful: true` et `process_only_last_missed_run: true` à
  `scheduler.schedules.tilttek_sets` de Symfony 8.2, pour qu'un *worker* qui redémarre reprenne où le précédent s'est
  arrêté, envoie en une seule les exécutions manquées entre-temps et tourne sous le verrou `scheduler_tilttek_sets` de
  `lock.factory` quand ce service existe ; la configuration `scheduler.schedules.tilttek_sets` de l'application passe
  par-dessus ces options.
