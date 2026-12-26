<!-- phil-dev source-sha256=feca6f8dda19dcce86a0d5a3ac677049dc51eaf91d4bccaf65153b28396240ef -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/secret-rolls` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

### Ajouté

- `SecretRolls::decoy()` lance un leurre, pour qu'un engagement au journal ne dise plus à la table qu'un jet qui compte
  a eu lieu : son entrée a la forme et la taille de toute autre, et son ouverture, scellée sous le même engagement, dit
  que c'est un leurre une fois révélée (`RollOpening::$decoy`). Les ouvertures et les engagements des autres jets ne
  changent pas. Une version antérieure refuse un journal qui révèle un leurre.

## Non publié

La prochaine version est la 0.3.1-alpha.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.
- `RollVerifier::verify()` écrivait deux fois en JSON le résultat publié avant de savoir si c'était celui du jet : un
  résultat énorme prenait encore autant de mémoire, et `verifyPublished()` lançait une `JsonException` pour un résultat
  qui n'est pas en UTF-8. Le jet est maintenant refait d'abord, dans les limites des dés, et le résultat comparé tel
  quel.
- `SceneJournal::problems()` ne recopie plus la liste des problèmes à chaque jet révélé.

## 0.3.0-alpha - 2026-12-18

### Ajouté

- Les modes de jet, `RollMode`, comme Foundry VTT les nomme : public, meneur (`/gmroll`), aveugle (`/blindroll`) et
  pour soi (`/selfroll`) ; `RollMode::fromCommand()` lit une commande de clavardage, formes courtes comprises, et
  `RollMode::command()` l'écrit. `SecretRolls::roll()` prend le mode en dernier, celui du meneur par défaut : un jet
  public est révélé aussitôt, les autres sont engagés de la même façon et révélés de la même façon. Un jet pour soi
  nomme son lanceur.
- `SecretRolls::view()` : ce qu'une personne voit d'un jet, son ouverture une fois révélée, ou avant quand son mode la
  lui montre. Un jet aveugle n'est montré à personne, meneur compris, avant sa révélation.
- L'entrée d'engagement du journal publie le mode avec l'engagement, et son hachage le couvre : le mode ne peut plus
  être changé après coup. `HiddenRoll` garde son mode et l'écrit dans `toArray()`.

### Modifié

- Une entrée écrite avant les modes garde son hachage et se lit sans mode ; un jet caché gardé avant eux se lit comme
  celui du meneur.

## 0.2.4-alpha - 2026-12-08

### Ajouté

- `SecretRolls` prend une horloge PSR-20, en dernier : le moment d'un jet qui n'en reçoit pas, d'une révélation et
  d'une clôture. L'horloge globale de Symfony, `Clock::get()`, par défaut, et non plus l'heure du système. `psr/clock`
  et `symfony/clock` sont requis.

## 0.2.3-alpha - 2026-11-24

### Modifié

- `tilttek/dice` 0.3 requis : 0.2 n'est plus accepté.

## 0.2.2-alpha - 2026-11-20

### Modifié

- `tilttek/dice` 0.2 ou 0.3 requis : 0.1 n'est plus accepté.

## 0.2.1-alpha - 2026-11-17

### Modifié

- `tilttek/dice` 0.3 accepté, tout comme 0.1 et 0.2.

## 0.2.0-alpha - 2026-11-14

### Ajouté

- `JournalHead` : où en est le journal d'une scène sans ses entrées — sa longueur, l'empreinte de sa dernière entrée,
  s'il est fermé —, et la tête une fois une entrée ajoutée.

### Modifié

- `SecretRollStore` reçoit `head()`, que le stockage tient à jour à mesure qu'il ajoute ; un stockage de l'application
  l'implémente.
- `SecretRolls::roll()` et `close()` lisent la tête du journal au lieu du journal entier, pour qu'un lancer ne coûte
  plus davantage à mesure que la scène grandit ; le journal, sa chaîne d'empreintes et ses engagements ne changent pas.
- `tilttek/dice` 0.2 accepté, tout comme 0.1.

## 0.1.0-alpha - 2026-11-13

### Ajouté

- `SecretRolls` : des lancers cachés scène par scène, lancés avec `tilttek/dice` à partir d'un germe de 32 octets tiré
  d'une source sûre, l'identifiant du lancer — dérivé de sa scène et de sa position — servant de germe du client ;
  l'ouverture scellée dans le stockage et son engagement ajouté au journal public de la scène ; des révélations dans
  l'ordre donné, chaque lancer une seule fois, rien d'ajouté quand un lancer est refusé ; la fermeture d'une scène avec
  une révélation partielle, vide ou totale, les lancers non révélés restant retenus et révélables plus tard ; une scène
  pleine à 4 999 entrées.
- `HiddenRoll`, `RollOpening` et `RollCommitment` : le lancer scellé avec la personne qui lance et son heure, son
  ouverture — expression sous forme canonique, arrondi, germe, résultat et contexte —, et le SHA-256 du JSON canonique
  de l'ouverture, comparé en temps constant ; ouvertures et lancers cachés écrits et relus en valeurs simples, un champ
  inconnu refusé.
- `RollVerifier` : une ouverture vérifiée contre l'engagement publié, son expression lue dans les limites des dés et
  sous forme canonique, et relancée à partir de son germe jusqu'au résultat révélé ; `verifyPublished()` pour les
  données telles que publiées.
- `Journal\SceneJournal`, `Journal\JournalEntry` et `Journal\EntryKind` : le journal public d'une scène, chaque entrée
  enchaînée à la précédente par son SHA-256 ; son état, ses ouvertures révélées et ses lancers retenus ; `problems()`,
  chaque défaut d'un journal en une phrase ; l'exportation JSON qu'un joueur télécharge et vérifie seul, relue dans les
  limites de 32 Mio et de 64 niveaux.
- `Contract\SecretRollStore` et `Contract\JournalPublisher`, avec `Store\InMemorySecretRollStore` et
  `Store\NoPublisher` : les journaux et les lancers scellés gardés par l'application, une entrée mal placée refusée
  comme écriture concurrente, chaque entrée poussée vers la table.
- `Exception\SecretRollsException`, avec `InvalidSecretRoll`, `SecretRollRefused` et `JournalConflict`.
- Des cibles de fuzzing pour la vérification d'une ouverture et pour un journal publié, et des bancs d'essai d'un
  lancer, d'une vérification et de la vérification d'une scène de 500 lancers.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
