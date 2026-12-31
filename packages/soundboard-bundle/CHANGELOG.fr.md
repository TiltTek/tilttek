<!-- phil-dev source-sha256=f34af2c0e3d5d2a2455f56c2cff65e70a73784eec5d2a3ba6299701044624dfb -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/soundboard-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.2-alpha.

### Modifié

- Accepte `phil/ddd-bundle` 0.7, la version mineure qu'ouvre sa branche principale, ainsi que 0.5 et 0.6.

### Corrigé

- La documentation et le commentaire de la recette Flex installent les recettes du kit une à la fois, et la documentation
  dit que `symfony/http-client` est nécessaire : la commande en nommait plusieurs, ce que `ux:install` refuse.

## 0.1.1-alpha - 2026-12-29

### Modifié

- Exige `tilttek/soundboard` 0.2. Le lecteur ne lit pas encore ses parties de boucle, ses fondus enchaînés et ses
  intensités : une ambiance et une liste de lecture jouent comme avant.
- Accepte `phil/ddd-bundle` 0.6, la version mineure qu'ouvre sa branche principale, ainsi que 0.5.

## 0.1.0-alpha - 2026-12-26

### Ajouté

- `TilttekSoundboardBundle` et sa configuration : les planches des tables, ou le dépôt de l'application qui les garde,
  le `TableAccess` qui assoit le spectateur courant, le chemin de base ou le `SourceUrls` des fichiers audio, le hub
  Mercure et ses sujets, le gabarit des pages et le sous-dossier du kit UX ; un son hors de ses bornes fait échouer la
  compilation du conteneur.
- `Domain\Soundboard`, sur le vocabulaire de `phil/ddd-bundle` : la planche, jusqu'à 50 ambiances et 50 listes de
  lecture par clé ; seul le meneur lance et arrête les ambiances et la musique, un joueur joue les sons courts que la
  planche lui permet (`RemoteRefused`, `UnknownSound`, `InvalidValue`).
- `Application\SoundboardRemote`, `RemoteOrder` et `PlayerCue` : les pressions de la télécommande, lues dans son
  formulaire, et le signal que pousse chacune ; l'auditeur est toujours celui que nomme `TableAccess`, un son caché
  parvient aux joueurs sans son nom ni son émoji, une piste cachée sans son nom, et une liste mélangée est tirée une
  fois pour tous.
- `Infrastructure\Mercure\MercureCuePublisher` et `SoundboardSubscriptions` : le sujet privé de chaque table et le
  témoin d'autorisation de ses auditeurs ; un hub injoignable est journalisé. Quand le témoin ne peut pas être créé, pour
  un hub d'un autre domaine que la page ou sans fabrique de jetons, la page s'affiche sans le son en direct et la raison
  est journalisée comme une erreur.
- La route `GET /soundboard/{table}/subscription`, à laquelle le lecteur demande un nouveau témoin d'autorisation avant
  chaque connexion : une partie peut durer plus longtemps que le témoin, et un auditeur retiré de la table n'en reçoit
  pas.
- Les routes `GET /soundboard/{table}`, `GET` et `POST /soundboard/{table}/remote`, jamais mises en cache ; la
  télécommande fonctionne sans JavaScript, avec un jeton CSRF sans état, et répond en JSON à son contrôleur Stimulus.
- `soundboard_player()`, `soundboard_remote()` et `soundboard_kit()`, dessinés avec les recettes Card et Button du kit
  PHIL UX, en anglais et en français, leurs textes lus par `symfony/translation` et `symfony/yaml`, tous deux exigés :
  les boutons prennent les variantes `primary`, `secondary`, `outline` et `danger` de son Button ; une région d'état
  annonce chaque signal, les volumes sont des curseurs étiquetés.
- Les contrôleurs Stimulus `player` et `remote`, testés par Node.js et servis par AssetMapper : l'ambiance et la musique
  continuent chacune de son côté, une piste illisible laisse la place à la suivante, un son bloqué est annoncé, un
  volume tient pendant un fondu, et une connexion perdue est rouverte sans rejouer ce qui a été manqué.
- La recette Flex, la cible de fuzz du formulaire de la télécommande, la documentation dans `doc/`, un fichier par
  sujet, indexée par le README, `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
