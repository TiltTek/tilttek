<!-- phil-dev source-sha256=a87bc039a35ad75c66b61064c61ba15324dbfc7155289fda63943e1125471182 -->
# Archives et brouillons

Un badge passe par trois états : un brouillon que l'équipe essaie, un badge publié, et un badge archivé qui n'est plus
attribué. `Badge::isPublished()` n'est vrai que pour le deuxième ; un badge n'est jamais à la fois brouillon et archivé.

## Archiver plutôt que supprimer

```php
new Badge('season-1-champion', 'badges.champion', $criterion, archived: true);
// ou, à partir de valeurs simples : 'season-1-champion' => ['archived' => true, ...]
```

Un badge archivé :

- n'est plus attribué, ni par l'activité ni à la main — `Badges::award()` lève `InvalidBadge` ;
- reste à ceux qui le détiennent, qui peuvent encore le montrer, le mettre dans leur vitrine et le porter comme titre ;
- est omis de la vue d'ensemble des membres qui ne le détiennent pas ;
- n'est plus exigé par son ensemble, à partir de la version suivante de l'ensemble ;
- garde sa rareté.

Une annulation de l'activité retire encore un badge archivé révocable dont la cible n'est plus atteinte, et n'en
attribue aucun.

Retirer un badge du catalogue l'enlève à ceux qui le détiennent. `Census::assertRemovable()` vérifie le catalogue qui
remplace le catalogue actuel, et le refuse tant qu'un badge qu'il omet est détenu : archiver ce badge plutôt.

```php
$census->assertRemovable($nextCatalog); // InvalidBadge: The badge "x" is held by 3 members: archive it rather than remove it.
```

## Brouillons, pour l'équipe

```php
new Badge('winter-quest', 'badges.winter', $criterion, draft: true);
```

Un badge en brouillon existe pour les membres de l'équipe seulement. L'application dit qui ils sont par
`Contract\Team`, donné à `BadgeProjection` et à `Badges` :

```php
final class Staff implements \Tilttek\Badges\Contract\Team
{
    public function includes(ResourceReference $member): bool
    {
        return $this->roles->has($member, 'ROLE_BADGE_TESTER');
    }
}
```

Un brouillon est obtenu par l'activité, et attribué à la main, à un membre de l'équipe seulement ; il est dans sa vue
d'ensemble et sa progression lui est lisible. Pour tout autre membre, `Badges::progress()` et `award()` répondent comme
pour un badge que le catalogue ne contient pas. Un brouillon n'est montré dans aucune vitrine, exigé par aucun ensemble
et n'a pas de rareté. Sans équipe, personne n'obtient un brouillon.

Publier un brouillon, c'est retirer `draft` : l'activité enregistrée avant par des membres hors de l'équipe n'est pas
comptée, jusqu'à ce qu'une reconstruction de la projection la rejoue.
