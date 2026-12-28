<!-- phil-dev source-sha256=65b8df4baec8f62f5c232aba2239f4216630bb0bff2b7d8b103badaa8f2aecb7 -->
# Configuration

```yaml
# config/packages/tilttek_random_character.yaml
tilttek_random_character:
    rules: ['%kernel.project_dir%/config/characters']
    systems: App\Rules\Systems
    tables_locale: fr
    character_taker: App\Characters\SheetTaker
    rate_limiter: limiter.random_character
    pages:
        enabled: true
        layout: base.html.twig
```

| Option | Défaut | Ce qu'elle fait |
|---|---|---|
| `rules` | `config/characters`, quand il existe | Les fichiers et les répertoires des documents, `.yaml`, `.yml` et `.json`. Les répertoires sont lus avec leurs sous-répertoires. |
| `systems` | Le service `Tilttek\RpgSystems\Systems` | Le service des systèmes dont les règles remplissent les attributs. |
| `tables_locale` | `en` | La langue des générateurs qui ne nomment pas la leur, comme dans `tilttek_generator.locale` : la page la pose sur leurs textes. |
| `character_taker` | Aucun | Le service qui [crée une fiche](extension-points.md#créer-une-fiche) d'un personnage. Sans lui, la page n'a pas ce bouton. |
| `rate_limiter` | Aucun | La fabrique d'un [limiteur](pages.md#la-limite). |
| `pages.enabled` | `false` | Si les pages répondent. Tant qu'elle est `false`, leurs routes répondent 404. |
| `pages.layout` | `base.html.twig` | Le gabarit que les pages étendent. |

Les documents s'écrivent dans le format de `tilttek/random-character`, que décrit sa [documentation][format]. Deux
documents ne partagent jamais une clé de règles.

Ils sont lus au réchauffement du cache, et gardés là : déployez, ou videz le cache, après un changement. En débogage, ils
sont relus dès qu'un fichier change. Un document qui ne peut pas être lu arrête le réchauffement et nomme son fichier ;
la [commande](commands.md) liste les problèmes de tous.

[format]: https://github.com/TiltTek/random-character/blob/main/doc/fr/format.md
