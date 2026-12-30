<!-- phil-dev source-sha256=a243d4cb6142a30fc2d8399084b560eccc89c7a3579d8ae3cd465d362bdd6832 -->
# Pages

| Route | Adresse | Ce qu'elle fait |
|---|---|---|
| `tilttek_random_character_index` | `GET /` | Le choix des règles, par système, et le bouton. |
| `tilttek_random_character_roll` | `POST /` | Tire un personnage selon les règles du champ `rules`, puis va à son adresse. |
| `tilttek_random_character_show` | `GET /{rules}?seed=…` | Le personnage d'une graine ; sans graine, le bouton avec ces règles choisies. |
| `tilttek_random_character_take` | `POST /{rules}/sheet` | [Crée une fiche](extension-points.md#créer-une-fiche) du personnage. |

Après le tirage, le titre du personnage reçoit le focus : son nom, ou le libellé de ses règles quand il n'en a pas.
Viennent ensuite ses attributs, par leur nom complet et leur abréviation, les points restants quand ils ont été achetés,
ses champs, et les sources de son système et de ses tables. Un texte qui n'est pas dans la langue de la page dit la
sienne.

## L'adresse d'un personnage

Le bouton tire une graine au hasard, et l'adresse la contient : quiconque l'ouvre voit le même personnage. Changez les
règles ou une table, et la même adresse peut en donner un autre : gardez sur une fiche un personnage qui compte.

Une graine est un texte de 1 à 256 caractères : une application peut donc écrire une adresse avec sa propre graine, comme
le numéro d'une table. La page n'en demande aucune, et c'est voulu : une graine tapée par une personne, un nom par
exemple, resterait dans les journaux du serveur et dans l'historique du navigateur.

Les pages demandent aux moteurs de recherche de ne pas les lister, et aucun cache ne les garde.

## Le bouton sur une autre page

```twig
<twig:TilttekRandomCharacter:Roll />
<twig:TilttekRandomCharacter:Roll rules="lanterns.wanderer" />
<twig:TilttekRandomCharacter:Roll selected="lanterns.wanderer" />
```

Le premier donne le choix, le deuxième tire selon un seul jeu de règles, le troisième le choisit d'avance. Le composant
ne dessine rien tant que les pages sont éteintes, ou quand ces règles n'existent pas.

## Les libellés

La page rend lisibles les clés de vos documents : `far_from` devient « Far from ». Pour les écrire vous-même, dans chaque
langue, ajoutez-les aux textes du bundle :

```yaml
# translations/tilttek_random_character+intl-icu.en.yaml
rules.lanterns.wanderer: A wanderer of the river
fields.home: Where they come from
values.far_from: Far from
```

```yaml
# translations/tilttek_random_character+intl-icu.fr.yaml
rules.lanterns.wanderer: Un vagabond de la rivière
fields.home: D'où il vient
values.far_from: Loin de
```

`rules.` est suivi de la clé des règles, `fields.` de celle d'un champ, et `values.` d'un nom dans un résultat structuré.

## La limite

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        random_character: { policy: sliding_window, limit: 60, interval: '1 minute' }
```

Nommez-la dans `rate_limiter: limiter.random_character`. Elle compte par adresse chaque page qui tire, celles qu'on
partage comprises : le bouton compte pour deux, le tirage et la page où il mène. Au-delà de la limite, la page répond 429
et dit quand revenir.

## Ce qui est refusé

| Réponse | Quand |
|---|---|
| 400 | La graine est vide, dépasse 256 caractères ou n'est pas en UTF-8. |
| 403 | Une fiche est demandée avec un formulaire expiré, ou par une personne qui ne peut pas en créer. |
| 404 | Les règles sont inconnues, les pages sont éteintes, ou une fiche est demandée et l'application n'en crée aucune. |
| 422 | Les règles n'ont donné aucun personnage : le journal dit pourquoi. Ou l'application a refusé la fiche, et la page dit pourquoi. |
| 429 | Trop de personnages ont été tirés de la même adresse. |

Le tirage ne porte pas de jeton CSRF, car il ne change rien. La création d'une fiche en porte un.
