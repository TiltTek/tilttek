<!-- phil-dev source-sha256=46c2badb07646455195ab2a6e99b7f2cfd7784819a9af7fccf7ccf34275bba74 -->
# Attribuer à partir de l'activité

Le bundle enregistre `Tilttek\Badges\BadgeProjection` avec l'étiquette `tilttek_activity.projection` :
`tilttek/activity-bundle` lui remet chaque entrée du journal, en direct quand ses projections en direct sont activées,
ou par ses commandes.

```php
$journal->record(Activity::of('comment:981', 'member:44', 'news.commented', $now, 'comment:981'));
// the projection brings it to the badges whose criteria read news.commented, and awards those reached
```

## Événements

Quand l'activité fait gagner un badge, le répartiteur d'événements reçoit `BadgeAwarded`. Quand une annulation retire
un badge révocable, il reçoit `BadgeRevoked`. Les deux portent l'`Award` et le `Badge`.

Un événement est réparti au moins une fois : quand un écouteur échoue, l'attribution garde son avis dû, et l'événement
est réparti de nouveau quand l'entrée est remise à la projection — la requête répétée, ou le rattrapage suivant —, avant
la prochaine activité du membre, ou par `BadgeProjection::deliver($member)`. Un écouteur doit donc être idempotent : il
reconnaît une attribution à son membre et à `Award::occurrence()`. Un badge perdu puis regagné garde son numéro, et a
une autre occurrence.

```php
#[AsEventListener]
final readonly class CongratulateMember
{
    public function __invoke(BadgeAwarded $event): void
    {
        // notify $event->award->member of $event->badge
    }
}
```

`BadgeAwarded` est aussi réparti pour un badge reçu [par son code QR](scan-codes.md).

## À la main

L'équipe attribue n'importe quel badge avec `Badges::award()`, ou avec [la commande](commands.md) : quels que soient son
critère et les dates de son code. La raison est gardée comme cause de l'attribution, que montre l'export du membre. Qui
peut le faire est à vérifier par l'application :

```php
#[IsGranted('ROLE_ADMIN')]
public function award(ResourceReference $member, string $badge, string $reason): void
{
    $this->badges->award($member, $badge, $reason); // after the form and its CSRF token are checked
}
```

Un badge qui n'est pas répétable et qui est déjà détenu n'est pas attribué de nouveau. `Badges::revoke()` retire une
attribution faite à la main. Une attribution faite à la main ne répartit rien : l'application qui la fait est au courant.

## Reconstructions

Quand le critère d'un badge change, reconstruisez la projection avec la commande de `tilttek/activity-bundle` sur la
période qui a changé : les contributions et les attributions qui en découlent sont oubliées et le journal est rejoué.
Les attributions gagnées de nouveau ne répartissent aucun événement ; les attributions faites à la main sont gardées.

Les avis attendent la fin de la relecture : seules les attributions nouvelles sont annoncées. Une reconstruction arrêtée
puis reprise par un autre processus peut en annoncer de nouveau.

## Mesures

Un critère `measure` lit une valeur que garde l'application — un solde de points — par le service
`Tilttek\Badges\Measures`, que définit l'application. Sans lui, un catalogue qui contient une mesure échoue à la
construction de l'évaluateur.
