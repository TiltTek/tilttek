<!-- phil-dev source-sha256=2085b56cd712065ede727b3c9b6b8f4e8f6dc8fe685b44c69728fdb425668f93 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/in-character-mail` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Campaign` : une campagne, son meneur, le jour que son histoire a atteint, et combien de jours de campagne une lettre
  met à arriver.
- `Correspondent` : un membre qui écrit en tant que le personnage qu'il joue, lié à sa fiche.
- `Letter`, `LetterStatus` et `Interception` : une lettre telle que le meneur la lit, postée, interceptée ou perdue,
  avec son sceau, son chiffre, ses lecteurs et sa révision.
- `LetterView` : une lettre telle qu'un membre la lit.
- `InCharacterMail` : créer des campagnes et faire avancer leurs jours ; inscrire et retirer des correspondants ;
  envoyer des lettres signées par un personnage, à des correspondants et aux personnages du meneur, en réponse ou
  chiffrées, seulement une fois l'auteur averti que le meneur lit toutes les lettres ; lire les boîtes de réception,
  les boîtes d'envoi et les lettres comme chaque membre le peut ; ouvrir et résoudre des lettres ; intercepter,
  relâcher, retarder, hâter et perdre des lettres en chemin, sans que leur auteur le sache.
- `Contract\GameCipherInterface`, les chiffres de jeu que donne l'application.
- `Contract\MailStoreInterface`, qui enregistre une campagne ou une lettre seulement par-dessus la révision lue, et
  `Store\InMemoryMailStore`.
- `Exception\MailExceptionInterface`, `Exception\InvalidMail`, `Exception\MailConflict`, `Exception\NotAllowed`,
  `Exception\CampaignNotFound` et `Exception\LetterNotFound`.
- Une cible de fuzz, `mail`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
