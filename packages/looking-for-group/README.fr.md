<!-- phil-dev source-sha256=5833f4267619dbfa7d289beea522740e7020c5c2f893590d291e08c672ece32c -->
# tilttek/looking-for-group

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/looking-for-group/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/looking-for-group)

**Les valeurs de la recherche de groupe : annonces de tables et de joueurs par système, langue et lieu ou en ligne, avec places, outils de sécurité et disponibilités hebdomadaires comparées d'un fuseau à l'autre.**

tilttek/looking-for-group est une bibliothèque PHP des valeurs dont est faite la recherche de joueurs, ou d'une table :
la table d'un meneur avec des places libres, des joueurs qui en cherchent une, les systèmes, langues, lieu, outils de
sécurité et semaine que chacun nomme, et les critères de `phil/listings` qu'ils deviennent.
`tilttek/looking-for-group-bundle` les annonce et les cherche comme jumelage de `phil/matchmaking-bundle` dans une
application Symfony, et les garde dans Doctrine DBAL.

- **Par système.** Une annonce nomme les systèmes de `tilttek/rpg-systems` qu'elle joue, chacun une clé de 1 à 64
  caractères.
- **Places.** Une table a de 1 à 20 places libres et un groupe de 1 à 20 joueurs ; en critères, un groupe ne rencontre
  que les tables où il tient, et une table que les groupes qui y tiennent.
- **Langues, débutants et outils de sécurité.** Une annonce nomme ses langues, dit si elle s'adresse aux débutants et
  nomme les outils de sécurité de `tilttek/table-safety` qu'utilise sa table.
- **Fuseaux horaires et disponibilités comparés.** Une annonce et une recherche peuvent donner les plages de leur
  semaine, chacune dans son fuseau ; deux semaines sont comparées en UTC sur les décalages de la semaine demandée, une
  minute couverte deux fois comptée une fois.
- **Outils de sécurité recommandés ou exigés.** `SafetyToolPolicy` dit si une table nomme un outil de sécurité :
  facultatif, recommandé — le formulaire en suggère un, l'annonce passe — ou exigé.
- **Gabarits de table.** Un meneur annonce de nouveau la même table à partir d'un gabarit, dont un gabarit
  d'initiation prêt.
- **Campagnes et candidatures.** Une annonce est une partie unique ou une campagne, et une candidature porte un
  message de 1 à 1 000 caractères.
- **Forum Discord.** Une annonce devient le corps d'un webhook Discord pour un salon de forum, avec ses étiquettes, son
  seul secteur et aucune mention.
- **Magasins.** Les détails de chaque annonce et le message de chaque candidature sont gardés derrière deux contrats ;
  la bibliothèque fournit des magasins en mémoire, et le bundle des magasins dans Doctrine DBAL.

Elle ne garde aucun état entre deux appels et convient à un processus de longue durée.

## État

| Partie | État |
|---|---|
| `Availability` et `WeeklySlot` : des semaines dans leurs fuseaux, comparées en UTC sur les décalages de la semaine demandée | Implémenté et testé |
| `TableDetails`, `Seats`, `PostKind` et leurs critères | Implémenté et testé |
| `Contract\TableDetailsStore`, lu un à un ou plusieurs à la fois, `Contract\ApplicationMessages`, et des magasins en mémoire | Implémenté et testé |
| `SafetyToolPolicy` : un outil de sécurité facultatif, recommandé ou exigé par le site | Implémenté et testé |
| `TableTemplate`, avec un gabarit d'initiation prêt | Implémenté et testé |
| `GameFormat` et `ApplicationMessage` : parties uniques, campagnes et message d'une candidature | Implémenté et testé |
| `Discord\ForumAnnouncement` et `Discord\ForumTags` : une annonce publiée dans un forum Discord | Implémenté et testé |
| Une cible de fuzz sur ce qui part vers Discord | Implémenté et testé |
| Annoncer, chercher, les premiers pas et l'annuaire de campagnes par `phil/matchmaking-bundle`, et les magasins Doctrine DBAL | Dans `tilttek/looking-for-group-bundle` |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Annonces et semaines](doc/fr/posts-and-weeks.md) | Les détails d'une annonce, les places, les semaines et les fuseaux. |
| [Discord](doc/fr/discord.md) | Annoncer dans un salon de forum Discord. |
| [Exceptions](doc/fr/exceptions.md) | Ce que lance la bibliothèque, et quand. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Tests](doc/fr/testing.md) | Les tests du paquet et sa cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```php
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\TableSafety\SafetyTool;

$details = new TableDetails(
    PostKind::Table,
    systems: ['srd-5.2'],
    languages: ['fr'],
    seats: Seats::of(3),
    safetyTools: [SafetyTool::XCard],
    availability: Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:00')]),
);
$criteria = $details->criteria(); // the criteria of phil/listings a search filters on
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `ext-mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
