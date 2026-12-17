<!-- phil-dev source-sha256=ae49bd713498bd682968c052b804950d01df3e8851601932f38d752d7a6033b0 -->
# Brouillons et personnages d'essai

L'expérience d'un personnage ne se dépense jamais : ce qu'il achète avec elle — compétences, sorts, traits — est une
construction qui en coûte une part. Avant que le meneur applique une nouvelle construction, le joueur l'essaie dans un
brouillon, sans toucher au personnage ; plusieurs brouillons sont des choix possibles sur la même expérience, chacun
enregistré à sa version suivante ; un personnage d'essai essaie les règles à partir de rien, avec un budget à lui, et
n'est jamais appliqué.

```php
use Tilttek\Progression\Build\Build;
use Tilttek\Progression\Build\Catalog;
use Tilttek\Progression\Build\Drafts;
use Tilttek\Progression\Build\Purchase;

$catalog = Catalog::of(
    'larp',
    false,                                         // the game does not refund
    new Purchase('herbs', 2),
    new Purchase('sword', 3, maxRanks: 3),
    new Purchase('healing', 5, 2, ['herbs']),
);

$experience = $progression->standing($aldric, 'larp')->lifetime;

$drafts = Drafts::of($catalog, $aldric)
    ->save('fighter', 'Fighter', Build::of(['sword' => 2, 'herbs' => 1]), $now)
    ->save('healer', 'Healer', Build::of(['herbs' => 1, 'healing' => 2]), $now)
    ->save('trial', 'Try a duelist', Build::of(['sword' => 3]), $now, trialBudget: 15);

$drafts->problems('healer', $experience);          // list<Problem>: none when it holds together
$drafts = $drafts->apply('fighter', $experience, $gameMaster, $now);
$drafts->applied;                                  // the character's build now
$drafts->unspent($experience);                     // the experience it leaves free
```

## Le catalogue

Un `Purchase` a un nom, un coût par rang de 0 à 1 000 000, 1 à 100 rangs, et jusqu'à 20 achats qu'il exige, chacun une
fois. Un `Catalog` tient 1 à 500 achats d'une piste, chacun nommé une fois ; un achat n'exige que des achats déclarés
avant lui, pour qu'aucune exigence ne boucle. Un jeu qui rembourse laisse un brouillon retirer des rangs que la
construction appliquée tient.

## Brouillons

`save()` garde un brouillon par son nom, en version 1, puis à la version suivante chaque fois que le même nom est
enregistré de nouveau ; un personnage a 10 brouillons au plus, et un libellé tient sur une ligne de 1 à 200 caractères.
`discard()` en retire un ; `draft()`, `drafts()` et `has()` les lisent.

`problems()` vérifie un brouillon contre le catalogue et l'expérience, et nomme chaque `Problem` avec son `Flaw` :

| Défaut | Quand |
|---|---|
| `Unknown` | Le catalogue n'a pas cet achat. |
| `TooManyRanks` | Plus de rangs que l'achat n'en a. |
| `Unmet` | Un achat sans un de ceux qu'il exige. |
| `Refund` | Moins de rangs que la construction appliquée n'en tient, dans un jeu qui ne rembourse pas. |
| `OverBudget` | La construction coûte plus que l'expérience, ou que le budget d'un personnage d'essai. |

## Appliquer un brouillon

`apply()` revient au meneur : le brouillon doit tenir ensemble, sinon `DraftRefused` porte ses problèmes ; un
personnage d'essai n'est jamais appliqué. La construction devient celle du personnage, l'`Application` garde quel
brouillon, à quelle version, par qui et quand, et le brouillon disparaît ; les autres brouillons restent, à vérifier
contre la nouvelle construction.

## Personnages d'essai

Un brouillon enregistré avec un `trialBudget`, de 0 à 1 000 000 000, dépense ce budget plutôt que l'expérience, part
de rien plutôt que de la construction appliquée, et n'est jamais appliqué : il laisse un joueur ou un auteur essayer
les règles du jeu.

## Les garder

`DraftsCodec` écrit les brouillons en valeurs simples pour une colonne JSON, et les relit avec le catalogue et le sujet
que donne le jeu, pour qu'une forme stockée ne change jamais ce que coûte un achat. Des rangs sans application, un
brouillon deux fois ou une version sous 1 sont refusés.
