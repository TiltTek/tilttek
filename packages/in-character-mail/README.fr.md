<!-- phil-dev source-sha256=819fbe4243fdd7fa16c3ad06777e0f1a1bf5b801c482c947d04abb020e872209 -->
# tilttek/in-character-mail

**Des lettres écrites en personnage entre les séances, lues par le meneur.**

tilttek/in-character-mail est une bibliothèque PHP. Entre deux séances d'une campagne, les personnages s'écrivent entre
eux et aux personnages du meneur ; une lettre met des jours de campagne à arriver, peut être arrêtée en chemin, et le
meneur les lit toutes.

- **Des lettres signées par le personnage** : un correspondant écrit en tant que le personnage qu'il joue, lié à sa
  fiche, à d'autres correspondants et aux personnages du meneur, par leur nom. Le meneur écrit en tant que n'importe
  quel personnage qu'il fait parler. Une lettre répond à une autre que son auteur a reçue.
- **Des jours de campagne pour arriver** : la campagne compte ses propres jours, et une lettre écrite un jour arrive
  les jours que la campagne fixe plus tard — trois par défaut. Le meneur fait avancer l'histoire, jamais reculer, et
  les lettres dues arrivent.
- **Le meneur lit tout, et le dit** : une lettre est refusée si son auteur n'a pas vu, avant l'envoi, que le meneur lit
  toutes les lettres. Le meneur voit chaque lettre telle qu'elle est vraiment.
- **Les lettres qui attendent une réponse** : le meneur liste les lettres à ses personnages auxquelles il n'a pas encore
  répondu, et en classe une « lue, sans réponse ».
- **Interceptée, retardée ou perdue** : le meneur peut arrêter une lettre en chemin, par la main d'un autre personnage
  qui la lit alors, la relâcher plus tard, la retarder ou la hâter, ou la perdre. Son auteur garde le jour où elle
  était attendue et n'apprend jamais ce qu'elle est devenue.
- **Des sceaux** : une lettre scellée ouverte en chemin arrive le sceau brisé, et son destinataire le voit.
- **Des lettres chiffrées** : une lettre écrite dans un chiffre de jeu rejoint son destinataire sous sa forme chiffrée,
  jusqu'à ce qu'il la résolve ; les chiffres viennent de l'application, par `Contract\GameCipherInterface`.
- **Borné et vérifié** : 50 correspondants et 10 000 lettres par campagne, 20 destinataires par lettre ; un magasin qui
  enregistre une campagne ou une lettre par-dessus la révision lue ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `Campaign`, `Correspondent`, `Letter`, `Interception`, `LetterView` : les valeurs | Implémenté et testé |
| `InCharacterMail` : correspondants, envoi, boîtes de réception et d'envoi, lettres en attente de réponse, ouverture, chiffres, interception, retards et pertes | Implémenté et testé, passé au fuzz |
| `Contract\GameCipherInterface` : les chiffres de jeu que donne l'application | Implémenté et testé |
| `Store\InMemoryMailStore` : le magasin des tests | Implémenté et testé |
| Le bundle : un magasin Doctrine, les lettres à l'écran, la notification d'une lettre arrivée | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis et installation. |
| [Le courrier en personnage](doc/fr/mail.md) | Campagnes et correspondants, envoi, les jours de livraison, qui lit quoi, sceaux, chiffres, interception. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/in-character-mail
```

```php
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\InCharacterMail;

$mail = new InCharacterMail($store);

$mail->createCampaign(new Campaign('long-winter', 'member-ana', 'The long winter', today: 120));
$mail->enrol(new Correspondent('long-winter', 'member-ben', 'sheet-brienne', 'Brienne'), 'member-ana');
$mail->enrol(new Correspondent('long-winter', 'member-cy', 'sheet-corin', 'Corin'), 'member-ana');

// The form told Ben, before he sent it, that the game master reads every letter.
$mail->send('letter-1', 'long-winter', 'member-ben', 'The pass', 'The pass is closed.', $now, true, ['member-cy']);

$mail->advanceTo('long-winter', 123, 'member-ana');
$inbox = $mail->inbox('long-winter', 'member-cy');
```

## Prérequis

PHP 8.5 ou plus récent, avec mbstring.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et le
[code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans une issue publique.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
