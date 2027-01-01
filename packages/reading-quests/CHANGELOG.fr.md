<!-- phil-dev source-sha256=9e14e222d29407ad1a2247b796728dfed39ab5ff6f734ffb5a4f2a3b923ac31e -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/reading-quests` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Modifié

- Exige `tilttek/quests` 0.6, la version mineure qu'ouvre sa branche principale, et aucune plus ancienne.
- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.2.0-alpha - 2026-12-26

`ReadingUpdate` prend le `ReadingTotal` de la lecture comme deuxième argument, et la clé d'idempotence de `book.read`
nomme l'unité et le total. Une application qui appelle elle-même `ReadingRecorder` garde `ReadingUpdate::$total` avec la
progression et le repasse.

### Ajouté

- `ReadingTotal`, ce que compte le livre entier pour une lecture, donné par `ReadingMeasure::of()` et
  `ReadingUpdate::$total` ; `ReadingRecorder::record()` et `ReadingActivities::between()` le reprennent.

### Corrigé

- Un nombre de pages abaissé, un document raccourci ou une vitesse de lecture relevée pendant la lecture d'un livre
  pouvait faire atteindre à un pas suivant une quantité déjà au journal avec un autre gain : le journal le refusait à
  chaque essai, et le lecteur ne pouvait jamais finir. Sans ce refus, le total mélangeait deux mesures. Une lecture est
  comptée jusqu'à sa fin sur le total avec lequel elle a commencé.

## 0.1.2-alpha - 2026-12-18

### Sécurité

- `ReadingRecorder::record()` et la documentation de l'enregistrement demandent à l'application d'écrire le journal et
  la progression dans une même transaction : une progression refusée à sa version laisse sinon le crédit de son pas dans
  le journal (audit T-59).
- Exige `tilttek/quests` 0.5.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-16

### Modifié

- Exige `tilttek/quests` 0.4, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

### Sécurité

- Exige `tilttek/quests` 0.5.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-12-02

### Ajouté

- `Book` : un document tel que les quêtes le voient, par l'identifiant de son `Document`, avec un nombre de pages
  facultatif de 1 à 100 000 et jusqu'à 15 faits — booléens, entiers ou chaînes d'au plus 100 octets — copiés dans ses
  activités ; le fait `unit` est réservé.
- `BookShelfInterface` et `InMemoryBookShelf` : jusqu'à 100 000 livres trouvés par identifiant, chacun une seule fois,
  construits à partir d'objets ou de valeurs simples qui refusent une clé inconnue.
- `ReadingUnit` et `ReadingMeasure` : des pages, ou des minutes à raison de 1 à 100 000 caractères par minute arrondies
  vers le haut ; la quantité atteinte suit le pourcentage le plus avancé arrondi vers le bas, et une lecture complète
  compte le livre entier.
- `ReadingVerbs` : `book.started`, `book.read` et `book.finished`, et le motif `book.*`.
- `ReadingActivities` : un pas de lecture transformé en ses activités dans l'ordre — commencé, les pages ou les minutes
  gagnées avec leur unité, terminé —, le lecteur comme membre et `book:<identifier>` comme objet, avec pour clé une
  empreinte du lecteur, du livre et du numéro de lecture, de 1 à 1 000, si bien que le même pas compte une fois et
  qu'une relecture compte de nouveau ; rien ne se compte depuis le temps à l'écran ni depuis un retour en arrière.
- `ReadingRecorder` et `ReadingUpdate` : une position enregistrée sur la progression et ses activités dans le journal
  en un seul appel, le journal écrit en premier, avec les entrées et la quantité nouvellement comptée.
- `ReadingSteps` : les étapes de `tilttek/quests` qui ouvrent un livre, terminent des livres ou lisent une quantité
  d'une unité, parmi les livres dont les faits correspondent.
- `ReadingGoal`, `ReadingGoals` et `GoalProgress` : l'objectif d'un lecteur pour une année civile dans le fuseau
  horaire du site, des livres terminés ou une quantité lue, sa cible modifiable sans perte ; ce qui est fait, ce qui
  reste, le pourcentage et un rythme régulier à travers l'année pour le lecteur seul.
- Les exceptions `InvalidReadingQuest` et `UnknownBook`, sous `ReadingQuestsExceptionInterface`.
- Une cible de fuzzing de l'étagère lue à partir de valeurs simples, et un banc d'essai d'une position de lecture.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
