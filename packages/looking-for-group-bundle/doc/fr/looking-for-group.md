<!-- phil-dev source-sha256=0a5dd21e74d79bf948ac99d1ca0c661988934cd0de7a4e5a98e5a3de981e5c53 -->
# Chercher une table

`Application\LookingForGroup` annonce et cherche par `Matchmaking` de `phil/matchmaking-bundle` ; `Domain\TableSearch`,
`Domain\TableMatch` et `Domain\OnboardingAnswers` sont ce qu'il prend et rend. Les valeurs d'une annonce et d'une
semaine — `TableDetails`, `Seats`, `Availability` — sont celles de `tilttek/looking-for-group`, dont
[Annonces et semaines](https://github.com/TiltTek/looking-for-group/blob/main/doc/fr/posts-and-weeks.md) donne les bornes.

## Annoncer

Une annonce est une annonce de `phil/listings`, rédigée par `LookingForGroup::post()` avec son titre, son lieu et son
âge minimal, et des `TableDetails` qui disent le jeu :

```php
use Phil\Listings\ListingId;
use Phil\Listings\Location;
use Phil\Listings\Title;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\TableSafety\SafetyTool;

$lookingForGroup->post(ListingId::of('T-1'), $gameMaster, Title::of('Curse of the dragon'), new TableDetails(
    PostKind::Table,
    systems: ['srd-5.2'],
    languages: ['fr', 'en'],
    seats: Seats::of(3),
    forBeginners: true,
    safetyTools: [SafetyTool::XCard, SafetyTool::LinesAndVeils],
    availability: $week,
), Location::area('Montréal', '123 rue Saint-Denis'));
```

Les valeurs sur lesquelles une recherche filtre deviennent les critères de l'annonce, et les détails sont enregistrés
dans le magasin sous l'identifiant de l'annonce. `LookingForGroup::edit()` change les deux ensemble et garde le mode
d'acceptation à moins qu'on lui en donne un. Soumettre, prolonger, fermer, répondre, accepter et le balayage sont des
étapes de `Matchmaking`, appelées directement sur lui ; les outils de sécurité que demande un site, les gabarits, la
demande inversée et les candidatures sont dans [Tables et campagnes](tables-and-campaigns.md).

## Chercher

`LookingForGroup::search()` prend une `TableSearch` : le type cherché et le lieu, puis, chacun facultatif, les
systèmes et les langues dont une annonce joue au moins un, les places, les annonces pour débutants seulement, les
outils de sécurité dont une table utilise au moins un, une disponibilité, le chevauchement minimal — une heure par
défaut, de 1 à 10 080 minutes —, la limite, 20 par défaut, de 1 à 100, un format et une clé de gabarit. Le bundle
vérifie la participation de qui cherche, les blocages, l'âge minimal et l'expiration comme pour toute recherche de
partenaires, et ne montre jamais à qui cherche ses propres annonces. Une langue régionale rencontre sa langue de base :
une recherche en `fr` trouve une annonce en `fr-ca`, et l'inverse.

Elle rend des `TableMatches`, qui parcourent et comptent les annonces trouvées, avec `isEmpty()` et `$partial`. Chaque
`TableMatch` contient l'annonce telle que qui cherche peut la voir — sans auteur ni lieu exact —, ses détails
et les minutes de la semaine que qui cherche et l'annonce partagent quand les deux ont donné une disponibilité. Une
annonce du type sans détails dans le magasin n'est pas une annonce de table, et est écartée.

## Classer par semaines

Quand qui cherche donne une disponibilité, une annonce qui en donne une aussi n'est gardée que si elles partagent le
chevauchement minimal ; les annonces viennent par minutes partagées, la plus récente d'abord à égalité, et les annonces
sans disponibilité en dernier. Le bundle lit au plus 100 résultats avant que les semaines soient comparées, pour qu'une
recherche reste bornée, et leurs détails à tous en une seule lecture du magasin. Sans disponibilité, les annonces
viennent de la plus récente à la plus ancienne.

Quand elle avait 100 résultats à comparer, des annonces plus anciennes peuvent convenir sans être trouvées : `$partial`
est vrai, et la page le dit, surtout quand rien n'est trouvé, et propose une recherche plus précise.
Il est vrai aussi quand des annonces sans détails, celles d'un membre effacé, ont pris des places parmi celles lues.
`phil/matchmaking-bundle` lui-même lit les 1 000 annonces les plus récentes du lieu, une borne qu'il ne signale pas.
