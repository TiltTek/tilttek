<!-- phil-dev source-sha256=45a3203e569bd17afd697c3fb659253762d1a6d20b626054e02704167c480c61 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/in-character-mail` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

Un magasin de l'application garde `Letter::$leftUnanswered`.

### Ajouté

- `InCharacterMail::awaitingAnswer()` : les lettres qui ont rejoint un personnage du meneur et auxquelles personne n'a
  encore répondu, dans l'ordre de leur arrivée.
- `InCharacterMail::leaveUnanswered()`, `Letter::leftWithoutAnswer()` et `Letter::$leftUnanswered` : le meneur classe
  une lettre « lue, sans réponse ». Son auteur n'en est pas averti, et le meneur peut encore y répondre.

## Non publié

La prochaine version est la 0.2.1-alpha.

### Sécurité

- `withdraw()` retire un correspondant inscrit de nouveau dont une lettre, en chemin, retenue ou perdue, portait déjà le
  retrait précédent : le retrait était refusé et le membre restait dans la campagne, pour toujours si la lettre était
  perdue.

## 0.2.0-alpha - 2026-12-16

Un magasin de l'application garde `Letter::$withdrawnRecipients`.

### Sécurité

- `withdraw()` retire le correspondant des lettres encore en chemin vers lui, retenues comprises : une telle lettre ne
  le rejoint plus quand son jour arrive, même s'il est inscrit de nouveau. `Letter::$withdrawnRecipients`, `reaches()`
  et `withdrawnFrom()` ; la boîte de réception, `view()`, `open()`, `solve()` et les réponses partagent le contrôle
  (audit T-17).
- Un refus ne dit plus à un membre qu'une lettre existe : `view()`, `open()` et `solve()` lèvent
  `Exception\LetterNotFound` pour une lettre que le membre ne lit pas, comme pour une lettre qui n'existe pas ; `send()`
  refuse une réponse à l'une comme à l'autre par la même `Exception\NotAllowed` ; `intercept()`, `release()`,
  `reschedule()` et `lose()` répondent à un autre membre que le meneur de la campagne de la lettre par
  `Exception\LetterNotFound`, sans nommer la campagne. `letter()` reste la recherche de l'application (audit T-75).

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
