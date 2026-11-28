<!-- phil-dev source-sha256=ddb7e7f192b15feb27270896f5f1602fc36a912fbae9046b0afbaa041eea3776 -->
# tilttek/homebrew-hub

**Des règles maison partagées d'une table à l'autre : publiées en versions numérotées sous une licence, remixées avec
mention de leur origine, appuyées, et adoptées par une table qui voit ce que chaque nouvelle version change.**

tilttek/homebrew-hub permet à un maître de jeu de partager les règles maison de sa table — les règles écrites avec
`tilttek/table-rules` — pour que d'autres tables les trouvent, les adoptent et s'en inspirent.

- **Versions.** Un auteur publie une création maison : un titre, un résumé, des étiquettes, des règles maison, des
  variantes de règles d'un système de jeu et une note sur ce qui a changé. Chaque publication est une version numérotée,
  jamais modifiée par la suite ; publier de nouveau la dernière version est refusé.
- **Licences.** L'auteur choisit la licence de chaque version : une licence Creative Commons 4.0, le domaine public ou
  tous droits réservés. La licence dit si d'autres peuvent la remixer, et sous quelle licence.
- **Remix avec mention de l'origine.** Un remix part d'une version d'une autre création maison et garde la mention de
  celle-ci et de chaque création dont elle vient, telles qu'elles étaient à sa création. Une licence qui interdit les
  œuvres dérivées refuse le remix, une licence avec partage dans les mêmes conditions demande la même licence, une
  licence non commerciale demande une licence non commerciale ; un auteur remixe librement ses propres créations.
- **Appuis.** Un membre appuie une création maison, une seule fois, et retire son appui ; il n'y a pas de note sur cinq,
  et un auteur n'appuie jamais sa propre création.
- **Adoption par une table.** Une table adopte une version dans ses règles, à côté des siennes et de celles d'autres
  créations maison, et la garde jusqu'à ce qu'elle en adopte une autre : une nouvelle version ne change jamais une table
  d'elle-même. La table voit quand une version plus récente est sortie et ce qu'elle change, règle par règle et ligne
  par ligne, puis l'adopte ou non ; abandonner la création retire ses règles. Chaque adoption demande à tous les joueurs
  d'accepter de nouveau les règles de la table.
- **Recherche.** Par système de jeu, étiquette ou auteur, les plus appuyées ou les plus récentes d'abord, une page à la
  fois. Un auteur retire une création maison : elle n'est plus trouvée, adoptée ni remixée, et les tables qui la suivent
  gardent leur version.
- **Paquets de contenu.** Un brouillon s'écrit dans un document JSON et se relit, pour déplacer une création maison d'un
  hub à un autre ; le lecteur refuse tout document hors du format et de ses bornes.

Les services lisent l'heure d'une horloge PSR-20 et de rien d'autre. Les faits du hub — une version publiée, une
création remixée, appuyée, retirée, adoptée ou abandonnée — vont à un observateur, chacun une fois, par identifiants
seulement.

C'est une simple bibliothèque PHP : deux services, un codec, des objets-valeurs, des ports et des dépôts gardés en
mémoire pour les tests.

## État

| Partie | État |
|---|---|
| `Draft`, `Release`, `Homebrew`, `Origin`, `Licence`, `Subscription` : les créations maison, leurs versions, leurs mentions d'origine et leurs abonnements, bornés et vérifiés | Implémenté et testé |
| `HomebrewHub` : publier, remixer, appuyer, retirer un appui, retirer une création, chercher et comparer des versions | Implémenté et testé |
| `Adoption` : adopter une version dans les règles d'une table, abandonner une création, et les abonnements de la table avec ce qui a changé | Implémenté et testé |
| `Codec\DraftJson` : un brouillon en document JSON, écrit et relu | Implémenté et testé |
| `Store\InMemoryHomebrewStore`, `Store\InMemorySubscriptionStore`, `Store\NoTransactions` : les dépôts des tests | Implémenté et testé |
| Un bundle Symfony : les dépôts Doctrine, les messages Messenger et un affichage Stimulus des changements d'une version | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation et le câblage. |
| [Créations maison et adoption](doc/fr/homebrews.md) | Les brouillons, les versions, les licences, les remix, les appuis, le retrait, la recherche, l'adoption, les abonnements et les paquets de contenu. |
| [Points d'extension](doc/fr/extension-points.md) | Les dépôts, les transactions, l'observateur et ses événements, l'horloge, et qui peut faire quoi. |
| [Exceptions](doc/fr/exceptions.md) | `HomebrewException` et ses exceptions. |
| [Tests](doc/fr/testing.md) | Les tests de la bibliothèque, sa cible de fuzzing et ses bancs d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type de la bibliothèque, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\HomebrewHub\Adoption;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\HomebrewHub;
use Tilttek\HomebrewHub\Licence;
use Tilttek\TableRules\Rule;

$hub = new HomebrewHub($homebrews, $clock, $observer);       // your HomebrewStore, a PSR-20 clock, an observer

$hub->publish('gritty-healing', 'author-7', new Draft(
    'Gritty healing',
    [new Rule('rest', 'Rest', 'A long rest takes a week in a safe place.', 'healing')],
    Licence::AttributionShareAlike,
    variants: ['slow-healing'],
    system: 'srd-5',
    tags: ['grim'],
));
$hub->endorse('gritty-healing', 'member-3');

$adoption = new Adoption($homebrews, $subscriptions, $tableRules, $clock, $transactions);
$adoption->adopt('campaign-7', 'gm-1', 'gritty-healing');    // its rules join the table's, as gritty-healing.rest

foreach ($adoption->subscriptions('campaign-7') as $subscription) {
    $subscription->toArray();                                // up to date, or what the latest release changes
}
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `psr/clock` et `tilttek/table-rules`, qui garde les règles des tables.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
