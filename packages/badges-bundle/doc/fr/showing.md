<!-- phil-dev source-sha256=e0eec288fead09478709c349af3b81151dd58268c2cd5681c4851262aaa476f8 -->
# Afficher les badges

## Dans un contrôleur

```php
use Tilttek\Badges\Badges;

final readonly class ProfileBadges
{
    public function __construct(private Badges $badges) {}

    public function feature(ResourceReference $member, array $codes): void
    {
        $this->badges->feature($member, $codes); // the member's choice, in their order
    }
}
```

`Badges` offre les attributions, la progression et la vue d'ensemble, les attributions manuelles, `show()`, `hide()`,
`feature()`, `entitle()`, `showcase()`, `share()`, et les consentements des autres applications — `grant()`,
`withdraw()`, `clients()`, `readFor()`. Un badge gagné reste privé tant que le membre ne le montre pas.

## Dans Twig

| Fonction | Renvoie |
|---|---|
| `tilttek_badges_showcase('member:44')` | Ce que tout le monde peut voir : le titre, la vitrine, les badges montrés |
| `tilttek_badges_overview('member:44')` | L'état du membre pour chaque badge — pour sa propre page seulement |
| `tilttek_badges_domain()` | Le domaine de traduction des textes des badges |

```twig
{{ include('@TilttekBadges/showcase.html.twig', {showcase: tilttek_badges_showcase('member:' ~ member.id), label: 'Badges'|trans}) }}
{{ include('@TilttekBadges/overview.html.twig', {standings: tilttek_badges_overview('member:' ~ app.user.id)}) }}
```

Les gabarits traduisent les noms et les descriptions dans le domaine configuré. Ils donnent aux images un texte de
remplacement vide à côté du nom, et affichent la progression comme un élément `<progress>` qui porte le nom de son
badge, avec son texte, *7 / 10*. Un badge obtenu le dit en mots. Les mots propres aux gabarits sont dans le domaine
`tilttek_badges`, en anglais et en français. Ils portent des classes et aucun style : l'application écrit sa propre CSS,
ou ses propres gabarits.
