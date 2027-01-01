<!-- phil-dev source-sha256=91a239a206380ccd09bbaf4e4360590ee70e26388c198238f402cde796e00ac2 -->
# Le formulaire

```twig
{{ accessible_dice(path('table_roll', {table: table.id}), token: {name: '_token', value: csrf_token('roll')}, result: result, name: app.user.displayName) }}
```

`accessible_dice(action, field, token, result, name, politeness, id, locale, texts)` dessine le formulaire :

| Argument | Valeur par défaut | Ce qu'il règle |
|---|---|---|
| `action` | | L'endroit où le formulaire est envoyé, par `POST` |
| `field` | `dice` | Le nom sous lequel le choix est envoyé |
| `token` | `null` | Un champ caché que l'application vérifie, tel que son jeton CSRF : `{name, value}` |
| `result` | `null` | Le jet dont le formulaire a été répondu, un `PoolResult`, annoncé au chargement de la page |
| `name` | `null` | Le nom du lanceur, dit avant ce jet |
| `politeness` | la configuration | `polite` ou `assertive` |
| `id` | `null` | Ce par quoi commencent les identifiants du formulaire : une lettre, puis jusqu'à 63 lettres, chiffres, `_` ou `-` ; avec null, `tilttek-accessible-dice-` et un suffixe aléatoire, pour que chaque formulaire dessiné ait le sien |
| `locale` | celle de la requête | La langue de tout le formulaire, écrite dans son `lang` ; elle demande son fichier de traduction, sinon les mots sont ceux de la langue de repli |
| `texts` | `[]` | Les mots des listes à traduire dans un jet en direct |

## Le choix envoyé

Le formulaire envoie le choix, pas une expression : `dice[die]` — `d6`, ou le nom d'un dé personnalisé —,
`dice[count]` et `dice[modifier]`. Le serveur construit l'expression à partir de lui, de sorte que le formulaire lance
de la même façon avec ou sans son script, et que rien d'autre ne peut être lancé par lui :

```php
use Tilttek\AccessibleDiceBundle\Application\AccessibleDice;
use Tilttek\AccessibleDiceBundle\Application\Exception\InvalidChoice;
use Tilttek\DiceBundle\Application\DiceRolls;

public function roll(Request $request, AccessibleDice $dice, DiceRolls $rolls): Response
{
    try {
        $result = $rolls->roll($dice->expression($request->request->all('dice')));
    } catch (InvalidChoice) {
        throw new BadRequestHttpException();
    }

    return $this->render('roll.html.twig', ['result' => $result]);
}
```

`expression()` accepte un dé que la configuration offre, un nombre de 1 jusqu'à la limite de dés et un modificateur de
-1000 à 1000, en nombres entiers ou en leur texte, et lève `InvalidChoice` pour tout le reste. Un modificateur vide vaut
zéro. Un texte se lit comme un champ numérique l'écrit : `02`, `2.0` et `1e1` sont des nombres entiers, `1.5` non. Avec
une tour de dés, lancez plutôt dans la tour de la table : `$tower->roll($table, $dice->expression(...), $member)`.

## Annoncer le résultat

La phrase nomme chaque dé — la face d'un dé personnalisé par son libellé —, dit un dé qui n'a pas compté, puis le total
ou ce que le jet a donné : `Aelis rolled. 2d6+1: 4, 3. Total 8.` Le formulaire annonce le `result` qu'on lui donne ;
`accessible_dice_announcement(result, name)` donne la même phrase ailleurs, et `RollAnnouncer` en PHP.
Un nombre négatif prend le signe moins, U+2212, comme sur une ligne.

Au-delà de 20 dés, une instruction donne leur nombre au lieu de chacun : `100d6 : 100 dés. Total 350.` Des faces sans
valeur ne font pas de total : ce qu'elles ont donné est toujours dit, une fois. Un jet en direct dont la tour a coupé le
détail dit son total, puis que ses dés sont trop nombreux pour les énumérer.

## Le jet sur une ligne

`accessible_dice_line(result, locale = null)`, ou `RollAnnouncer::line()` en PHP, écrit un jet sur une ligne de texte
qui se lit de la même façon sur la page et par un lecteur d'écran : les dés, le modificateur qui s'y ajoute et le
total, tous deux avec leur signe.

```text
2d6+3: 4, 5, modifier +3, total 12.
1d4-4: 4, modifier −4, total 0.
1d4-5: 2, modifier −5, total −3.
```

Un nombre négatif prend le signe moins, U+2212, que les lecteurs d'écran disent « moins », là où un trait d'union peut
être lu comme un tiret ou pas du tout ; un total nul s'écrit `0`, sans signe. Le modificateur est la somme des
constantes ajoutées à l'expression ou retirées en tête, `2d6+1-3` donnant `−2` ; un produit ou une division n'est pas
un modificateur, et une expression sans constante n'en a pas. Une instruction qui ne donne pas de total — un texte, une
liste, des faces personnalisées sans valeur — garde la phrase de l'annonce.

## Les faces d'un dé personnalisé

```twig
{% for face in accessible_dice_faces('coin') %}
    <p>{{ face.description }}</p> {# Heads: a circle, worth 1 #}
{% endfor %}
```

## Avec une tour de dés

Le contrôleur écoute `tilttek--dice-tower-bundle--tower:drop` sur la fenêtre : chaque jet d'une tour de dés sur la même
page est annoncé dans la région dynamique du formulaire, ses faces nommées par les libellés du formulaire, son lanceur
par le nom que la page de la tour donne. Dessinez la tour avec `announce: false`, afin que chaque jet soit annoncé une
seule fois :

```twig
{{ dice_tower(table, names, announce: false) }}
{{ accessible_dice(path('table_roll', {table: table.id})) }}
```

Les libellés des faces sont traduits dans un jet en direct sans qu'on les nomme. Les mots d'une liste, `2L[coin,gem]`,
ne sont pas connus d'avance : nommez-les, `texts: ['coin', 'gem']`. Un mot non nommé reste tel quel jusqu'au
rechargement de la page.
